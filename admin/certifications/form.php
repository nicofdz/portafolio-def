<?php
// admin/certifications/form.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../upload_helper.php';

$id    = $_GET['id'] ?? '';
$cert  = null;
$error = '';

if ($id !== '') {
    if (!isValidUuid($id)) {
        header('Location: index.php?error=' . urlencode('ID de certificación inválido.'));
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM certifications WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $cert = $stmt->fetch();
        if (!$cert) {
            header('Location: index.php?error=' . urlencode('Certificación no encontrada.'));
            exit;
        }
    } catch (PDOException $e) {
        error_log('Error al buscar certificación: ' . $e->getMessage());
        $error = 'No se pudo cargar la certificación solicitada.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Sesión de formulario inválida o expirada. Intenta nuevamente.';
    } else {
        $name         = trim((string)($_POST['name'] ?? ''));
        $institution  = trim((string)($_POST['institution'] ?? ''));
        $issuedDate   = trim((string)($_POST['issued_date'] ?? ''));
        $displayOrder = max(0, (int)($_POST['display_order'] ?? 10));

        $oldFileUrl      = $cert['file_url'] ?? '';
        $fileUrl         = (string)($_POST['file_url_existing'] ?? $oldFileUrl);
        $uploadedNewFile = false;

        if (isset($_FILES['cert_file']) && $_FILES['cert_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadRes = uploadFile($_FILES['cert_file'], ['pdf', 'jpg', 'jpeg', 'png', 'webp'], 'certifications', 10485760);
            if ($uploadRes['success']) {
                $fileUrl         = $uploadRes['url'];
                $uploadedNewFile = true;
            } else {
                $error .= ' Error certificado: ' . $uploadRes['message'];
            }
        }

        if ($error === '') {
            try {
                if ($cert) {
                    $updateStmt = $pdo->prepare("UPDATE certifications SET
                        name = :name,
                        institution = :institution,
                        issued_date = :issued_date,
                        file_url = :file_url,
                        display_order = :display_order
                        WHERE id = :id");

                    $updateStmt->execute([
                        ':name'          => $name,
                        ':institution'   => $institution,
                        ':issued_date'   => $issuedDate,
                        ':file_url'      => $fileUrl,
                        ':display_order' => $displayOrder,
                        ':id'            => $id,
                    ]);

                    if ($uploadedNewFile && $oldFileUrl !== '' && $oldFileUrl !== $fileUrl) {
                        deleteStoredFile($oldFileUrl);
                    }

                    header('Location: index.php?success=' . urlencode('Certificación actualizada con éxito.'));
                    exit;
                } else {
                    $insertStmt = $pdo->prepare("INSERT INTO certifications (
                        name, institution, issued_date, file_url, display_order, created_at
                    ) VALUES (
                        :name, :institution, :issued_date, :file_url, :display_order, NOW()
                    )");

                    $insertStmt->execute([
                        ':name'          => $name,
                        ':institution'   => $institution,
                        ':issued_date'   => $issuedDate,
                        ':file_url'      => $fileUrl,
                        ':display_order' => $displayOrder,
                    ]);

                    header('Location: index.php?success=' . urlencode('Certificación agregada con éxito.'));
                    exit;
                }
            } catch (PDOException $e) {
                error_log('Error al guardar certificación: ' . $e->getMessage());
                $error = 'No se pudo guardar la certificación en la base de datos.';
            }
        }
    }
}

$pageTitle   = ($cert ? 'Editar' : 'Agregar') . ' Certificación - Panel Admin';
$activeNav   = 'certifications';
$adminPrefix = '../';
require __DIR__ . '/../partials/header.php';
?>

    <main class="container">

        <div class="admin-section-header">
            <div>
                <h2><?= $cert ? 'Editar Certificación' : 'Agregar Nueva Certificación' ?></h2>
                <p class="admin-section-sub"><?= $cert ? htmlspecialchars($cert['name']) : 'Registra una nueva acreditación y adjunta su respaldo.' ?></p>
            </div>
            <a href="index.php" class="btn-secondary">
                <i class="ph-bold ph-arrow-left"></i> Volver a la lista
            </a>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert-box error" role="alert">
                <i class="ph-bold ph-warning-circle"></i>
                <span><?= htmlspecialchars(trim($error)) ?></span>
            </div>
        <?php endif; ?>

        <div class="admin-form-card">
            <form method="POST" action="form.php<?= $cert ? '?id=' . urlencode($cert['id']) : '' ?>" enctype="multipart/form-data" class="brutal-form">
                <?= csrfField() ?>

                <div class="form-group">
                    <label for="name">Nombre de la Certificación</label>
                    <input type="text" id="name" name="name" value="<?= htmlspecialchars($cert['name'] ?? '') ?>" required placeholder="Ej: CCNA Introduction to networks (CISCO)">
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="institution">Institución Emisora</label>
                        <input type="text" id="institution" name="institution" value="<?= htmlspecialchars($cert['institution'] ?? '') ?>" required placeholder="Ej: Cisco Networking Academy">
                    </div>

                    <div class="form-group">
                        <label for="issued_date">Fecha de Emisión (Texto o Año)</label>
                        <input type="text" id="issued_date" name="issued_date" value="<?= htmlspecialchars($cert['issued_date'] ?? '') ?>" required placeholder="Ej: 2026, Enero 2026, etc.">
                    </div>
                </div>

                <div class="form-group">
                    <label for="cert_file">Archivo del Certificado (PDF o Imagen)</label>
                    <?php if (!empty($cert['file_url'])): ?>
                        <div style="margin-bottom: 0.4rem;">
                            <a href="<?= htmlspecialchars(getStorageUrl($cert['file_url'])) ?>" target="_blank" rel="noopener noreferrer" class="cert-link">
                                <i class="ph-bold ph-file-text"></i> Ver documento cargado actualmente
                            </a>
                        </div>
                    <?php endif; ?>
                    <input type="hidden" name="file_url_existing" value="<?= htmlspecialchars($cert['file_url'] ?? '') ?>">
                    <input type="file" id="cert_file" name="cert_file" accept=".pdf,image/*">
                </div>

                <div class="form-group">
                    <label for="display_order">Orden de Visualización (Números más pequeños se muestran primero)</label>
                    <input type="number" id="display_order" name="display_order" value="<?= htmlspecialchars((string)($cert['display_order'] ?? '10')) ?>" required min="0">
                </div>

                <button type="submit" class="btn-primary w-100">
                    <i class="ph-bold ph-floppy-disk"></i>
                    <?= $cert ? 'Guardar Cambios' : 'Agregar Certificación' ?>
                </button>
            </form>
        </div>

    </main>

<?php require __DIR__ . '/../partials/footer.php'; ?>
