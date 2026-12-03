<?php
// admin/login.php
require_once __DIR__ . '/../config/helpers.php';
initSecureSession();

// Si ya está logueado, ir al dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: ' . getAdminBasePath() . 'index.php');
    exit;
}

$error = '';
$maxAttempts = 5;
$lockoutSeconds = 300; // 5 minutos

$failedAttempts = (int)($_SESSION['login_failed_attempts'] ?? 0);
$lockedUntil    = (int)($_SESSION['login_locked_until'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($lockedUntil > time()) {
        $remaining = (int)ceil(($lockedUntil - time()) / 60);
        $error = "Demasiados intentos fallidos. Intenta nuevamente en aproximadamente {$remaining} minuto(s).";
    } elseif (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Sesión de formulario inválida o expirada. Intenta nuevamente.';
    } else {
        $user = trim((string)($_POST['username'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');

        $adminUser = getEnvValue('ADMIN_USER', 'admin');
        $adminPass = getEnvValue('ADMIN_PASSWORD');

        $userMatches = ($adminUser !== '' && hash_equals($adminUser, $user));
        $passMatches = false;

        if ($adminPass !== '') {
            // Soporta tanto contraseñas hasheadas (password_hash) como texto plano en .env
            $isHash = (strpos($adminPass, '$2y$') === 0 || strpos($adminPass, '$2a$') === 0 || strpos($adminPass, '$argon2') === 0);
            $passMatches = $isHash ? password_verify($pass, $adminPass) : hash_equals($adminPass, $pass);
        }

        if ($userMatches && $passMatches) {
            unset($_SESSION['login_failed_attempts'], $_SESSION['login_locked_until']);
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: ' . getAdminBasePath() . 'index.php');
            exit;
        } else {
            $failedAttempts++;
            $_SESSION['login_failed_attempts'] = $failedAttempts;
            if ($failedAttempts >= $maxAttempts) {
                $_SESSION['login_locked_until'] = time() + $lockoutSeconds;
                $_SESSION['login_failed_attempts'] = 0;
                $error = 'Demasiados intentos fallidos. Acceso bloqueado temporalmente por 5 minutos.';
            } else {
                $error = 'Usuario o contraseña incorrectos.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceder al Panel - Nicolás Fernández</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop offset='0%25' stop-color='%230ea5e9'/%3E%3Cstop offset='100%25' stop-color='%236366f1'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='64' height='64' rx='16' fill='url(%23g)'/%3E%3Ctext x='50%25' y='54%25' dominant-baseline='middle' text-anchor='middle' fill='%23fff' font-family='Arial,sans-serif' font-weight='800' font-size='28'%3ENF%3C/text%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.1"></script>
    <link rel="stylesheet" href="../css/style.css?v=3.0">
    <link rel="stylesheet" href="css/admin.css?v=3.0">
    <script>
        (function() {
            try {
                var saved = localStorage.getItem('portfolio_theme');
                if (saved === 'light' || saved === 'dark') {
                    document.documentElement.setAttribute('data-theme', saved);
                }
            } catch (e) {}
        })();
    </script>
</head>
<body class="admin-login-body">

    <main class="login-wrapper">
        <div class="login-card">
            <div class="login-brand">
                <span class="logo-mark" aria-hidden="true">NF</span>
                <h1>Panel de Control</h1>
                <p class="subtitle-login">Inicia sesión para administrar tu portafolio</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert-box error" role="alert">
                    <i class="ph-bold ph-warning-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="brutal-form">
                <?= csrfField() ?>
                <div class="form-group">
                    <label for="username">Usuario</label>
                    <input type="text" id="username" name="username" required autocomplete="username" placeholder="Ingresa tu usuario">
                </div>
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                </div>
                <button type="submit" class="btn-primary w-100">
                    <i class="ph-bold ph-sign-in" aria-hidden="true"></i>
                    Iniciar Sesión
                </button>
            </form>

            <div class="back-link">
                <a href="../"><i class="ph-bold ph-arrow-left"></i> Volver al portafolio público</a>
            </div>
        </div>
    </main>

</body>
</html>
