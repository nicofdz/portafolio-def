<?php
// admin/upload_helper.php
require_once __DIR__ . '/../config/helpers.php';

/**
 * Procesa la subida de un archivo validando tamaño, extensión y tipo MIME real.
 * Si es imagen estática (jpg, png, webp, gif) y GD soporta WebP, la redimensiona (máx. 1200px)
 * y la convierte a WebP calidad 75.
 * Intenta subir a Supabase Storage y, si falla o no está configurado, usa /uploads/ local.
 *
 * @param array  $file         Elemento de $_FILES
 * @param array  $allowedTypes Extensiones permitidas (ej: ['jpg', 'png', 'pdf'])
 * @param string $subfolder    Subcarpeta opcional (ej: 'avatars', 'projects')
 * @param int    $maxSizeBytes Tamaño máximo permitido en bytes (por defecto 10 MB)
 * @return array ['success' => bool, 'url' => string, 'message' => string]
 */
function uploadFile(array $file, array $allowedTypes = [], string $subfolder = '', int $maxSizeBytes = 10485760): array {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Error al recibir el archivo o archivo no subido.'];
    }

    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'message' => 'Archivo subido inválido.'];
    }

    $fileSize = (int)($file['size'] ?? 0);
    if ($fileSize <= 0 || $fileSize > $maxSizeBytes) {
        $maxMb = round($maxSizeBytes / 1048576, 1);
        return ['success' => false, 'message' => "El archivo supera el tamaño máximo permitido ({$maxMb} MB) o está vacío."];
    }

    $filename = basename((string)($file['name'] ?? ''));
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!empty($allowedTypes) && !in_array($ext, $allowedTypes, true)) {
        return ['success' => false, 'message' => 'Extensión .' . $ext . ' no permitida. Permitidos: ' . implode(', ', $allowedTypes)];
    }

    // Validación de MIME real en servidor (sin confiar en $_FILES['type'])
    $mimeWhitelist = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
        'gif'  => ['image/gif'],
        'pdf'  => ['application/pdf'],
    ];

    $detectedMime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $detectedMime = (string)finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }
    }

    if ($detectedMime === '') {
        return ['success' => false, 'message' => 'No se pudo verificar el tipo real del archivo.'];
    }

    if (!isset($mimeWhitelist[$ext]) || !in_array($detectedMime, $mimeWhitelist[$ext], true)) {
        return ['success' => false, 'message' => 'El contenido del archivo no coincide con la extensión .' . $ext . '.'];
    }

    $tempPath     = $file['tmp_name'];
    $mimeType     = $detectedMime;
    $isImage      = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    $wasOptimized = false;

    // Sanitizar subcarpeta para evitar path traversal
    $cleanSubfolder = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($subfolder, '/'));

    // --- OPTIMIZACIÓN Y CONVERSIÓN A WEBP (Si es imagen y GD está disponible) ---
    if ($isImage && function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
        $imgData = file_get_contents($file['tmp_name']);
        $srcImage = ($imgData !== false) ? @imagecreatefromstring($imgData) : false;

        if ($srcImage !== false) {
            $width  = imagesx($srcImage);
            $height = imagesy($srcImage);

            // Asegurar paleta truecolor antes de exportar a WebP (evita fallos con PNG indexados)
            if (!imageistruecolor($srcImage)) {
                imagepalettetotruecolor($srcImage);
            }
            imagealphablending($srcImage, true);
            imagesavealpha($srcImage, true);

            $maxWidth = 1200;
            if ($width > $maxWidth) {
                $newWidth  = $maxWidth;
                $newHeight = max(1, (int)floor($height * ($maxWidth / $width)));

                $dstImage = imagecreatetruecolor($newWidth, $newHeight);
                imagealphablending($dstImage, false);
                imagesavealpha($dstImage, true);

                imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                imagedestroy($srcImage);
                $srcImage = $dstImage;
            }

            $baseTemp = tempnam(sys_get_temp_dir(), 'opt_');
            if ($baseTemp !== false) {
                $optimizedTempFile = $baseTemp . '.webp';
                @unlink($baseTemp);
                if (imagewebp($srcImage, $optimizedTempFile, 75)) {
                    $tempPath     = $optimizedTempFile;
                    $ext          = 'webp';
                    $mimeType     = 'image/webp';
                    $wasOptimized = true;
                }
            }
            imagedestroy($srcImage);
        }
    }

    // Nombre único seguro
    $uniqueName   = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $pathInBucket = ($cleanSubfolder !== '' ? $cleanSubfolder . '/' : '') . $uniqueName;

    $supabaseUrl   = rtrim(getEnvValue('SUPABASE_URL'), '/');
    $supabaseKey   = getEnvValue('SUPABASE_KEY');
    $bucketName    = 'portfolio_images';
    $uploadSuccess = false;
    $returnedUrl   = '';

    if ($supabaseUrl !== '' && $supabaseKey !== '' && function_exists('curl_init')) {
        $uploadUrl = $supabaseUrl . '/storage/v1/object/' . $bucketName . '/' . $pathInBucket;
        $fileData  = file_get_contents($tempPath);

        if ($fileData !== false) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $uploadUrl);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $fileData);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $supabaseKey,
                'apikey: ' . $supabaseKey,
                'Content-Type: ' . $mimeType,
            ]);

            $response = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 || $httpCode === 201) {
                $uploadSuccess = true;
                $returnedUrl   = $pathInBucket;
            } else {
                error_log("Fallo subida Supabase (Código: {$httpCode}): " . (string)$response);
            }
        }
    }

    // --- FALLBACK: SUBIDA AL SERVIDOR LOCAL ---
    if (!$uploadSuccess) {
        $uploadDir = __DIR__ . '/../uploads/' . ($cleanSubfolder !== '' ? $cleanSubfolder . '/' : '');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $targetFilePath = $uploadDir . $uniqueName;
        $moveRes = $wasOptimized
            ? @rename($tempPath, $targetFilePath)
            : @move_uploaded_file($file['tmp_name'], $targetFilePath);

        if ($moveRes) {
            $isHttps = (
                (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
                (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            );
            $protocol = $isHttps ? 'https' : 'http';
            $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';

            $scriptName      = $_SERVER['SCRIPT_NAME'] ?? '';
            $adminPos        = strpos($scriptName, '/admin/');
            $projectBasePath = ($adminPos !== false) ? substr($scriptName, 0, $adminPos) : '';
            $urlPath         = $projectBasePath . '/uploads/' . ($cleanSubfolder !== '' ? $cleanSubfolder . '/' : '') . $uniqueName;

            $uploadSuccess = true;
            $returnedUrl   = $protocol . '://' . $host . $urlPath;
        }
    }

    if ($wasOptimized && file_exists($tempPath)) {
        @unlink($tempPath);
    }

    if ($uploadSuccess) {
        return ['success' => true, 'url' => $returnedUrl];
    }

    return ['success' => false, 'message' => 'Error al guardar el archivo en Supabase o en el servidor local.'];
}

/**
 * Intenta eliminar un archivo previamente subido en Supabase Storage o en /uploads/ local.
 * No interrumpe el flujo si el archivo ya no existe.
 */
function deleteStoredFile(?string $storedPath): bool {
    if (empty($storedPath) || !is_string($storedPath)) {
        return false;
    }

    $storedPath  = trim($storedPath);
    $supabaseUrl = rtrim(getEnvValue('SUPABASE_URL'), '/');
    $supabaseKey = getEnvValue('SUPABASE_KEY');
    $bucketName  = 'portfolio_images';

    // 1. Caso archivo local dentro de /uploads/
    $uploadsMarker = '/uploads/';
    $uploadsPos = strpos($storedPath, $uploadsMarker);
    if ($uploadsPos !== false) {
        $relative   = substr($storedPath, $uploadsPos + strlen($uploadsMarker));
        $uploadsRoot = realpath(__DIR__ . '/../uploads');
        $candidate   = realpath(__DIR__ . '/../uploads/' . ltrim($relative, '/'));
        if ($uploadsRoot !== false && $candidate !== false && strpos($candidate, $uploadsRoot) === 0 && is_file($candidate)) {
            return @unlink($candidate);
        }
        return false;
    }

    // 2. Caso objeto en Supabase Storage (ruta relativa del bucket o URL pública del bucket)
    $objectPath = '';
    if (strpos($storedPath, 'http://') !== 0 && strpos($storedPath, 'https://') !== 0) {
        $objectPath = ltrim($storedPath, '/');
    } elseif ($supabaseUrl !== '') {
        $publicPrefix = $supabaseUrl . '/storage/v1/object/public/' . $bucketName . '/';
        if (strpos($storedPath, $publicPrefix) === 0) {
            $objectPath = ltrim(substr($storedPath, strlen($publicPrefix)), '/');
        }
    }

    if ($objectPath !== '' && $supabaseUrl !== '' && $supabaseKey !== '' && function_exists('curl_init')) {
        $deleteUrl = $supabaseUrl . '/storage/v1/object/' . $bucketName . '/' . $objectPath;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $deleteUrl);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $supabaseKey,
            'apikey: ' . $supabaseKey,
        ]);
        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            return true;
        }
        error_log("No se pudo eliminar archivo en Supabase ({$httpCode}): " . (string)$response);
    }

    return false;
}
