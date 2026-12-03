<?php
// admin/certifications/index.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/db.php';

$success        = $_GET['success'] ?? '';
$error          = $_GET['error'] ?? '';
$certifications = [];

try {
    $stmt           = $pdo->query("SELECT * FROM certifications ORDER BY display_order ASC, created_at DESC");
    $certifications = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Error al cargar certificaciones en admin: ' . $e->getMessage());
    $error = 'No se pudieron cargar las certificaciones.';
}

$pageTitle   = 'Gestionar Certificaciones - Panel Admin';
$activeNav   = 'certifications';
$adminPrefix = '../';
require __DIR__ . '/../partials/header.php';
?>

    <main class="container">

        <div class="admin-section-header">
            <div>
                <h2>Certificaciones</h2>
                <p class="admin-section-sub">Administra tus diplomas, cursos y acreditaciones profesionales.</p>
            </div>
            <a href="form.php" class="btn-primary">
                <i class="ph-bold ph-plus"></i> Agregar Certificado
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
                        <th>Nombre</th>
                        <th>Institución</th>
                        <th>Fecha de Emisión</th>
                        <th style="width: 100px; text-align: center;">Orden</th>
                        <th style="width: 190px; text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($certifications)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 2.5rem;">No hay certificaciones registradas.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($certifications as $cert): ?>
                            <tr>
                                <td class="table-title-cell"><?= htmlspecialchars($cert['name']) ?></td>
                                <td><?= htmlspecialchars($cert['institution'] ?? '') ?></td>
                                <td><span class="cert-date-pill"><?= htmlspecialchars($cert['issued_date'] ?? '') ?></span></td>
                                <td style="text-align: center;"><span class="order-badge"><?= (int)$cert['display_order'] ?></span></td>
                                <td>
                                    <div class="actions-cell">
                                        <a href="form.php?id=<?= urlencode($cert['id']) ?>" class="btn-admin-action edit">
                                            <i class="ph-bold ph-pencil-simple"></i> Editar
                                        </a>
                                        <form method="POST" action="delete.php" style="display:inline; margin:0;" onsubmit="return confirm('¿Estás seguro de que deseas eliminar esta certificación?');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($cert['id']) ?>">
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
