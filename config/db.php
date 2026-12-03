<?php
// config/db.php
require_once __DIR__ . '/helpers.php';

$host        = getEnvValue('DB_HOST');
$port        = getEnvValue('DB_PORT', '5432');
$dbname      = getEnvValue('DB_NAME');
$user        = getEnvValue('DB_USER');
$password    = getEnvValue('DB_PASSWORD');
$supabaseUrl = rtrim(getEnvValue('SUPABASE_URL'), '/');

if ($host === '' || $dbname === '' || $user === '' || $password === '') {
    error_log('Configuración incompleta: faltan credenciales de base de datos en las variables de entorno.');
    http_response_code(500);
    die('Error de configuración del servidor. Revisa las variables de entorno.');
}

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log('Error de conexión PDO: ' . $e->getMessage());
    http_response_code(503);
    die('No se pudo establecer conexión con la base de datos en este momento.');
}

$bucketName = 'portfolio_images';

function getStorageUrl($path): string {
    global $supabaseUrl, $bucketName;
    if (empty($path) || !is_string($path)) {
        return '';
    }
    $path = trim($path);
    // Si ya es una URL completa, validarla y retornarla tal cual
    if (strpos($path, 'https://') === 0 || strpos($path, 'http://') === 0) {
        return sanitizeExternalUrl($path);
    }
    // Si es una ruta relativa a uploads locales
    if (strpos($path, '/') === 0) {
        return $path;
    }
    if ($supabaseUrl === '') {
        return '';
    }
    return $supabaseUrl . '/storage/v1/object/public/' . $bucketName . '/' . ltrim($path, '/');
}
