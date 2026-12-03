<?php
// admin/partials/header.php
// Variables esperadas antes de incluir:
//   $pageTitle   (string) - Título de la pestaña
//   $activeNav   (string) - 'dashboard' | 'settings' | 'projects' | 'certifications'
//   $adminPrefix (string) - '' desde /admin/ o '../' desde /admin/projects/ o /admin/certifications/

$pageTitle   = $pageTitle ?? 'Panel de Administración - Nicolás Fernández';
$activeNav   = $activeNav ?? '';
$adminPrefix = $adminPrefix ?? '';
$rootPrefix  = $adminPrefix . '../';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop offset='0%25' stop-color='%230ea5e9'/%3E%3Cstop offset='100%25' stop-color='%236366f1'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='64' height='64' rx='16' fill='url(%23g)'/%3E%3Ctext x='50%25' y='54%25' dominant-baseline='middle' text-anchor='middle' fill='%23fff' font-family='Arial,sans-serif' font-weight='800' font-size='28'%3ENF%3C/text%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.1"></script>
    <link rel="stylesheet" href="<?= htmlspecialchars($rootPrefix) ?>css/style.css?v=3.0">
    <link rel="stylesheet" href="<?= htmlspecialchars($adminPrefix) ?>css/admin.css?v=3.0">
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
<body>

    <header class="admin-navbar">
        <div class="container admin-nav-wrapper">
            <a href="<?= htmlspecialchars($adminPrefix) ?>index.php" class="logo">
                <span class="logo-mark" aria-hidden="true">NF</span>
                <span>NF<span>.admin</span></span>
            </a>
            <nav aria-label="Navegación de administración">
                <ul class="admin-menu">
                    <li>
                        <a href="<?= htmlspecialchars($adminPrefix) ?>index.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                            <i class="ph-bold ph-squares-four"></i> Inicio
                        </a>
                    </li>
                    <li>
                        <a href="<?= htmlspecialchars($adminPrefix) ?>settings.php" class="<?= $activeNav === 'settings' ? 'active' : '' ?>">
                            <i class="ph-bold ph-sliders-horizontal"></i> Ajustes
                        </a>
                    </li>
                    <li>
                        <a href="<?= htmlspecialchars($adminPrefix) ?>projects/index.php" class="<?= $activeNav === 'projects' ? 'active' : '' ?>">
                            <i class="ph-bold ph-folder-notch"></i> Proyectos
                        </a>
                    </li>
                    <li>
                        <a href="<?= htmlspecialchars($adminPrefix) ?>certifications/index.php" class="<?= $activeNav === 'certifications' ? 'active' : '' ?>">
                            <i class="ph-bold ph-medal"></i> Certificaciones
                        </a>
                    </li>
                </ul>
            </nav>
            <div class="admin-nav-actions">
                <button type="button" id="theme-toggle" class="icon-toggle-btn" aria-label="Cambiar tema" title="Cambiar tema">
                    <i class="ph-bold ph-sun" id="theme-icon"></i>
                </button>
                <form method="POST" action="<?= htmlspecialchars($adminPrefix) ?>logout.php" style="display:inline; margin:0;">
                    <?= csrfField() ?>
                    <button type="submit" class="btn-logout" style="cursor:pointer; font-family:inherit;">
                        <i class="ph-bold ph-sign-out"></i> Cerrar Sesión
                    </button>
                </form>
            </div>
        </div>
    </header>
