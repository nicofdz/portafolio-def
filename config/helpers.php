<?php
// config/helpers.php

if (!function_exists('getEnvValue')) {
    /**
     * Obtiene una variable de entorno desde .env (cacheado en memoria), getenv() o $_ENV.
     */
    function getEnvValue(string $key, string $default = ''): string {
        static $envCache = null;

        if ($envCache === null) {
            $envCache = [];
            $envPath = __DIR__ . '/../.env';
            if (is_file($envPath) && is_readable($envPath)) {
                $parsed = @parse_ini_file($envPath, false, INI_SCANNER_RAW);
                if (is_array($parsed)) {
                    foreach ($parsed as $k => $v) {
                        $envCache[$k] = trim((string)$v, " \t\n\r\0\x0B\"'");
                    }
                }
            }
        }

        if (isset($envCache[$key]) && $envCache[$key] !== '') {
            return $envCache[$key];
        }

        $sysVal = getenv($key);
        if ($sysVal !== false && $sysVal !== '') {
            return (string)$sysVal;
        }

        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string)$_ENV[$key];
        }

        return $default;
    }
}

if (!function_exists('initSecureSession')) {
    /**
     * Inicia una sesión PHP con parámetros de cookie seguros.
     */
    function initSecureSession(): void {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }

        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
            (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) ||
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        );

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}

if (!function_exists('csrfToken')) {
    /**
     * Genera o devuelve el token CSRF de la sesión actual.
     */
    function csrfToken(): string {
        initSecureSession();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrfField')) {
    /**
     * Devuelve un input hidden con el token CSRF actual.
     */
    function csrfField(): string {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('verifyCsrfToken')) {
    /**
     * Valida el token CSRF recibido en tiempo constante.
     */
    function verifyCsrfToken(?string $token): bool {
        initSecureSession();
        if (empty($token) || empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }
}

if (!function_exists('parsePgArray')) {
    /**
     * Convierte un array de PostgreSQL ({a,b}), JSON array o array PHP a un array PHP limpio.
     */
    function parsePgArray($value): array {
        if (empty($value)) {
            return [];
        }

        if (is_array($value)) {
            $items = $value;
        } else {
            $decoded = json_decode((string)$value, true);
            if (is_array($decoded)) {
                $items = $decoded;
            } else {
                $raw = trim((string)$value, '{}');
                if ($raw === '') {
                    return [];
                }
                $items = str_getcsv($raw, ',', '"', '\\');
            }
        }

        return array_values(array_filter(array_map(function ($item) {
            return trim((string)$item, "\" \t\n\r\0\x0B");
        }, $items), function ($item) {
            return $item !== '';
        }));
    }
}

if (!function_exists('pgArrayToCsv')) {
    /**
     * Convierte un array de PostgreSQL a texto separado por comas para inputs de formulario.
     */
    function pgArrayToCsv($postgresArray): string {
        return implode(', ', parsePgArray($postgresArray));
    }
}

if (!function_exists('arrayToPgArray')) {
    /**
     * Convierte un array PHP de strings al formato literal de array de PostgreSQL.
     */
    function arrayToPgArray(array $items): string {
        $clean = array_values(array_filter(array_map(function ($val) {
            return trim((string)$val);
        }, $items), function ($val) {
            return $val !== '';
        }));

        $escaped = array_map(function ($val) {
            $val = str_replace(['\\', '"'], ['\\\\', '\\"'], $val);
            return '"' . $val . '"';
        }, $clean);

        return '{' . implode(',', $escaped) . '}';
    }
}

if (!function_exists('csvToPgArray')) {
    /**
     * Convierte texto separado por comas al formato literal de array de PostgreSQL.
     */
    function csvToPgArray(string $csvString): string {
        $arr = explode(',', $csvString);
        return arrayToPgArray($arr);
    }
}

if (!function_exists('sanitizeExternalUrl')) {
    /**
     * Permite únicamente URLs con esquema http:// o https://. Evita javascript: o data:.
     */
    function sanitizeExternalUrl(?string $url): string {
        $url = trim((string)$url);
        if ($url === '') {
            return '';
        }
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return '';
        }
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return '';
        }
        return $url;
    }
}

if (!function_exists('isValidUuid')) {
    /**
     * Verifica si un string corresponde a un UUID válido.
     */
    function isValidUuid(?string $value): bool {
        if (!is_string($value) || $value === '') {
            return false;
        }
        return (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value);
    }
}

if (!function_exists('getAdminBasePath')) {
    /**
     * Calcula la ruta base del panel de administración (ej: /Portafolio/admin/ o /admin/).
     */
    function getAdminBasePath(): string {
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $pos = strpos($scriptName, '/admin/');
        if ($pos === false) {
            return '/admin/';
        }
        return substr($scriptName, 0, $pos + 7);
    }
}
