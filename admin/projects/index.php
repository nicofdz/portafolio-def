<?php
// admin/projects/index.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/db.php';

$success  = $_GET['success'] ?? '';
$error    = $_GET['error'] ?? '';
$projects = [];

try {
    $stmt     = $pdo->query("SELECT * FROM projects ORDER BY display_order ASC, created_at DESC");
    $projects = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Error al cargar proyectos en admin: ' . $e->getMessage());
    $error = 'No se pudieron cargar los proyectos.';
}

$pageTitle   = 'Gestionar Proyectos - Panel Admin';
$activeNav   = 'projects';
$adminPrefix = '../';
require __DIR__ . '/../partials/header.php';
?>

    <main class="container">

        <div class="admin-section-header">
            <div>
                <h2>Proyectos Destacados</h2>
                <p class="admin-section-sub">Crea, edita, ordena o controla qué proyectos aparecen públicamente.</p>
            </div>
            <a href="form.php" class="btn-primary">
                <i class="ph-bold ph-plus"></i> Agregar Proyecto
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

        <div class="admin-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Tecnologías</th>
                        <th>Enlaces</th>
                        <th style="width: 90px; text-align: center;">Orden</th>
                        <th style="width: 100px; text-align: center;">Visible</th>
                        <th style="width: 190px; text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($projects)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 2.5rem;">No hay proyectos registrados en este momento.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($projects as $project): ?>
                            <?php
                            $tags      = parsePgArray($project['tags'] ?? '');
                            $githubUrl = sanitizeExternalUrl($project['github_url'] ?? '');
                            $liveUrl   = sanitizeExternalUrl($project['live_url'] ?? '');
                            ?>
                            <tr>
                                <td class="table-title-cell"><?= htmlspecialchars($project['title']) ?></td>
                                <td>
                                    <?php foreach ($tags as $cleanTag): ?>
                                        <span class="tag-pill">#<?= htmlspecialchars($cleanTag) ?></span>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                                        <?php if ($githubUrl !== ''): ?>
                                            <a href="<?= htmlspecialchars($githubUrl) ?>" target="_blank" rel="noopener noreferrer" class="cert-link">
                                                <i class="ph-bold ph-github-logo"></i> GitHub
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($liveUrl !== ''): ?>
                                            <a href="<?= htmlspecialchars($liveUrl) ?>" target="_blank" rel="noopener noreferrer" class="cert-link" style="color: var(--status-success);">
                                                <i class="ph-bold ph-globe"></i> Demo
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td style="text-align: center;">
                                    <span class="order-badge"><?= (int)$project['display_order'] ?></span>
                                </td>
                                <td style="text-align: center;">
                                    <form method="POST" action="toggle_visibility.php" style="display:inline;">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($project['id']) ?>">
                                        <input type="checkbox" name="is_visible" value="1" <?= (!isset($project['is_visible']) || $project['is_visible']) ? 'checked' : '' ?> onchange="this.form.submit()" aria-label="Mostrar proyecto <?= htmlspecialchars($project['title']) ?>" style="width: 18px; height: 18px; accent-color: var(--brand-primary-strong); cursor: pointer;">
                                    </form>
                                </td>
                                <td>
                                    <div class="actions-cell">
                                        <a href="form.php?id=<?= urlencode($project['id']) ?>" class="btn-admin-action edit">
                                            <i class="ph-bold ph-pencil-simple"></i> Editar
                                        </a>
                                        <form method="POST" action="delete.php" style="display:inline; margin:0;" onsubmit="return confirm('¿Estás seguro de que deseas eliminar este proyecto?');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($project['id']) ?>">
                                            <button type="submit" class="btn-admin-action delete" style="cursor:pointer; font-family:inherit;">
                                                <i class="ph-bold ph-trash"></i> Eliminar
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
