<?php
// admin/index.php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/db.php';

$success = $_GET['success'] ?? '';
$error   = $_GET['error'] ?? '';

$projectCount = 0;
$certCount    = 0;
$settings     = ['view_count' => 0];
$activeCount  = 0;

try {
    $projectCount = (int)$pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
    $certCount    = (int)$pdo->query("SELECT COUNT(*) FROM certifications")->fetchColumn();
    $settings     = $pdo->query("SELECT hero_title, view_count FROM portfolio_settings LIMIT 1")->fetch() ?: ['view_count' => 0];

    // Limpiar sesiones inactivas y contar usuarios en línea
    $pdo->exec("DELETE FROM active_sessions WHERE last_activity < NOW() - INTERVAL '2 minutes'");
    $activeCount = (int)$pdo->query("SELECT COUNT(*) FROM active_sessions")->fetchColumn();
} catch (PDOException $e) {
    error_log('Error en dashboard admin: ' . $e->getMessage());
    $error = 'No se pudieron cargar las estadísticas desde la base de datos.';
}

$pageTitle   = 'Panel de Administración - Nicolás Fernández';
$activeNav   = 'dashboard';
$adminPrefix = '';
require __DIR__ . '/partials/header.php';
?>

    <main class="container">
        <div class="admin-section-header">
            <div>
                <h2>Bienvenido de vuelta</h2>
                <p class="admin-section-sub">Gestiona el contenido, proyectos, certificaciones y estadísticas de tu portafolio.</p>
            </div>
            <a href="../" target="_blank" rel="noopener noreferrer" class="btn-secondary">
                <i class="ph-bold ph-arrow-square-out"></i> Ver Sitio Público
            </a>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert-box success" role="status">
                <i class="ph-bold ph-check-circle"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert-box error" role="alert">
                <i class="ph-bold ph-warning-circle"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <div class="admin-dashboard-grid">

            <article class="admin-card">
                <div class="admin-card-top">
                    <div class="pillar-icon sky" aria-hidden="true"><i class="ph-bold ph-user-circle"></i></div>
                </div>
                <h3>Ajustes Generales</h3>
                <p>Actualiza tu título principal, biografía, foto de perfil, habilidades, redes sociales y archivo CV.</p>
                <a href="settings.php" class="btn-primary w-100">Editar Ajustes</a>
            </article>

            <article class="admin-card">
                <div class="admin-card-top">
                    <div class="pillar-icon indigo" aria-hidden="true"><i class="ph-bold ph-folder-notch-open"></i></div>
                    <div class="dashboard-stat"><?= $projectCount ?></div>
                </div>
                <h3>Proyectos Destacados</h3>
                <p>Agrega nuevos proyectos, sube galerías de imágenes, ordena o controla su visibilidad pública.</p>
                <a href="projects/index.php" class="btn-primary w-100">Gestionar Proyectos</a>
            </article>

            <article class="admin-card">
                <div class="admin-card-top">
                    <div class="pillar-icon amber" aria-hidden="true"><i class="ph-bold ph-certificate"></i></div>
                    <div class="dashboard-stat"><?= $certCount ?></div>
                </div>
                <h3>Certificaciones</h3>
                <p>Administra tus títulos, diplomas, documentos adjuntos y su orden de aparición en el portafolio.</p>
                <a href="certifications/index.php" class="btn-primary w-100">Gestionar Certificados</a>
            </article>

            <article class="admin-card">
                <div class="admin-card-top">
                    <div class="pillar-icon sky" aria-hidden="true"><i class="ph-bold ph-chart-line-up"></i></div>
                </div>
                <div class="traffic-split">
                    <div class="traffic-metric">
                        <strong><?= number_format((int)($settings['view_count'] ?? 0)) ?></strong>
                        <span>Visitas totales</span>
                    </div>
                    <div class="traffic-metric online">
                        <strong><?= $activeCount ?></strong>
                        <span>En línea ahora</span>
                    </div>
                </div>
                <h3>Monitor de Tráfico</h3>
                <p>Consulta visitas acumuladas y visitantes conectados en tiempo real.</p>
                <div class="admin-card-actions">
                    <button type="button" onclick="window.location.reload();" class="btn-secondary" style="padding: 0.65rem 1rem; font-size: 0.86rem;">
                        <i class="ph-bold ph-arrows-clockwise"></i> Actualizar
                    </button>
                    <form method="POST" action="reset_views.php" style="display:flex; margin:0;" onsubmit="return confirm('¿Estás seguro de que deseas reiniciar el conteo de visitas a 0? Esta acción no se puede deshacer.');">
                        <?= csrfField() ?>
                        <button type="submit" class="btn-danger-outline w-100" style="cursor:pointer; font-family:inherit;">
                            <i class="ph-bold ph-trash"></i> Reiniciar
                        </button>
                    </form>
                </div>
            </article>

        </div>
    </main>

<?php require __DIR__ . '/partials/footer.php'; ?>
