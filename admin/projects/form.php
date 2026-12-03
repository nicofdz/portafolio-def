<?php
// admin/projects/form.php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../upload_helper.php';

$id      = $_GET['id'] ?? '';
$project = null;
$error   = '';

if ($id !== '') {
    if (!isValidUuid($id)) {
        header('Location: index.php?error=' . urlencode('ID de proyecto inválido.'));
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $project = $stmt->fetch();
        if (!$project) {
            header('Location: index.php?error=' . urlencode('Proyecto no encontrado.'));
            exit;
        }
    } catch (PDOException $e) {
        error_log('Error al buscar proyecto: ' . $e->getMessage());
        $error = 'No se pudo cargar el proyecto solicitado.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Sesión de formulario inválida o expirada. Intenta nuevamente.';
    } else {
        $title        = trim((string)($_POST['title'] ?? ''));
        $description  = trim((string)($_POST['description'] ?? ''));
        $githubRaw    = trim((string)($_POST['github_url'] ?? ''));
        $liveRaw      = trim((string)($_POST['live_url'] ?? ''));
        $githubUrl    = $githubRaw !== '' ? sanitizeExternalUrl($githubRaw) : '';
        $liveUrl      = $liveRaw !== '' ? sanitizeExternalUrl($liveRaw) : '';
        $tags         = csvToPgArray((string)($_POST['tags'] ?? ''));
        $isVisible    = isset($_POST['is_visible']);
        $displayOrder = max(0, (int)($_POST['display_order'] ?? 10));

        if ($githubRaw !== '' && $githubUrl === '') {
            $error .= ' La URL de GitHub debe comenzar con http:// o https://.';
        }
        if ($liveRaw !== '' && $liveUrl === '') {
            $error .= ' La URL de Demo en Vivo debe comenzar con http:// o https://.';
        }

        $previousImages = $project ? parsePgArray($project['image_urls'] ?? '') : [];
        $existingUrls   = array_values(array_filter(
            is_array($_POST['existing_image_urls'] ?? null) ? $_POST['existing_image_urls'] : [],
            'is_string'
        ));

        $newUrls = [];
        if ($error === '' && isset($_FILES['project_images']) && !empty($_FILES['project_images']['name'][0])) {
            $filesCount = count($_FILES['project_images']['name']);
            for ($i = 0; $i < $filesCount; $i++) {
                $fileErr = $_FILES['project_images']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
                if ($fileErr === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $tempFile = [
                    'name'     => $_FILES['project_images']['name'][$i],
                    'type'     => $_FILES['project_images']['type'][$i],
                    'tmp_name' => $_FILES['project_images']['tmp_name'][$i],
                    'error'    => $fileErr,
                    'size'     => $_FILES['project_images']['size'][$i],
                ];
                $uploadRes = uploadFile($tempFile, ['jpg', 'jpeg', 'png', 'gif', 'webp'], 'projects', 8388608);
                if ($uploadRes['success']) {
                    $newUrls[] = $uploadRes['url'];
                } else {
                    $error .= ' Error al subir imagen ' . ($i + 1) . ': ' . $uploadRes['message'];
                }
            }
        }

        if ($error === '') {
            $finalUrls = array_merge($existingUrls, $newUrls);
            $imageUrls = arrayToPgArray($finalUrls);

            try {
                if ($project) {
                    $updateStmt = $pdo->prepare("UPDATE projects SET
                        title = :title,
                        description = :description,
                        github_url = :github_url,
                        live_url = :live_url,
                        tags = :tags,
                        image_urls = :image_urls,
                        is_visible = :is_visible,
                        display_order = :display_order
                        WHERE id = :id");

                    $updateStmt->bindValue(':title', $title, PDO::PARAM_STR);
                    $updateStmt->bindValue(':description', $description, PDO::PARAM_STR);
                    $updateStmt->bindValue(':github_url', $githubUrl, PDO::PARAM_STR);
                    $updateStmt->bindValue(':live_url', $liveUrl, PDO::PARAM_STR);
                    $updateStmt->bindValue(':tags', $tags, PDO::PARAM_STR);
                    $updateStmt->bindValue(':image_urls', $imageUrls, PDO::PARAM_STR);
                    $updateStmt->bindValue(':is_visible', $isVisible, PDO::PARAM_BOOL);
                    $updateStmt->bindValue(':display_order', $displayOrder, PDO::PARAM_INT);
                    $updateStmt->bindValue(':id', $id, PDO::PARAM_STR);
                    $updateStmt->execute();

                    // Eliminar del storage las imágenes que el usuario desmarcó
                    $removedImages = array_diff($previousImages, $existingUrls);
                    foreach ($removedImages as $removedPath) {
                        deleteStoredFile($removedPath);
                    }

                    header('Location: index.php?success=' . urlencode('Proyecto actualizado con éxito.'));
                    exit;
                } else {
                    $insertStmt = $pdo->prepare("INSERT INTO projects (
                        title, description, github_url, live_url, tags, image_urls, is_visible, display_order, created_at
                    ) VALUES (
                        :title, :description, :github_url, :live_url, :tags, :image_urls, :is_visible, :display_order, NOW()
                    )");

                    $insertStmt->bindValue(':title', $title, PDO::PARAM_STR);
                    $insertStmt->bindValue(':description', $description, PDO::PARAM_STR);
                    $insertStmt->bindValue(':github_url', $githubUrl, PDO::PARAM_STR);
                    $insertStmt->bindValue(':live_url', $liveUrl, PDO::PARAM_STR);
                    $insertStmt->bindValue(':tags', $tags, PDO::PARAM_STR);
                    $insertStmt->bindValue(':image_urls', $imageUrls, PDO::PARAM_STR);
                    $insertStmt->bindValue(':is_visible', $isVisible, PDO::PARAM_BOOL);
                    $insertStmt->bindValue(':display_order', $displayOrder, PDO::PARAM_INT);
                    $insertStmt->execute();

                    header('Location: index.php?success=' . urlencode('Proyecto creado con éxito.'));
                    exit;
                }
            } catch (PDOException $e) {
                error_log('Error al guardar proyecto: ' . $e->getMessage());
                $error = 'No se pudo guardar el proyecto en la base de datos.';
            }
        }
    }
}

$pageTitle   = ($project ? 'Editar' : 'Agregar') . ' Proyecto - Panel Admin';
$activeNav   = 'projects';
$adminPrefix = '../';
require __DIR__ . '/../partials/header.php';
?>

    <main class="container">

        <div class="admin-section-header">
            <div>
                <h2><?= $project ? 'Editar Proyecto: ' . htmlspecialchars($project['title']) : 'Agregar Nuevo Proyecto' ?></h2>
                <p class="admin-section-sub">Completa los detalles, tecnologías y galería visual del proyecto.</p>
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
            <form method="POST" action="form.php<?= $project ? '?id=' . urlencode($project['id']) : '' ?>" enctype="multipart/form-data" class="brutal-form">
                <?= csrfField() ?>

                <div class="form-group">
                    <label for="title">Título del Proyecto</label>
                    <input type="text" id="title" name="title" value="<?= htmlspecialchars($project['title'] ?? '') ?>" required placeholder="Ej: ArteCom">
                </div>

                <div class="form-group">
                    <label for="description">Descripción Completa (Se verá en el modal de detalles)</label>
                    <textarea id="description" name="description" rows="8" required placeholder="Describe las funcionalidades, tecnologías y tu rol en el desarrollo del proyecto..."><?= htmlspecialchars($project['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="tags">Tecnologías / Tags (Separadas por comas)</label>
                    <input type="text" id="tags" name="tags" value="<?= htmlspecialchars(pgArrayToCsv($project['tags'] ?? '')) ?>" required placeholder="Ej: React, TypeScript, Next.js, CSS">
                </div>

                <div class="form-section-panel">
                    <h4><i class="ph-bold ph-images"></i> Imágenes del Proyecto</h4>

                    <?php
                    $savedImages = $project ? parsePgArray($project['image_urls'] ?? '') : [];
                    if (!empty($savedImages)): ?>
                        <div class="form-group">
                            <label>Imágenes actuales:</label>
                            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; margin: 0.35rem 0;">
                                <button type="button" onclick="toggleAllImages(true)" class="btn-secondary" style="padding: 0.45rem 0.9rem; font-size: 0.82rem;">
                                    <i class="ph-bold ph-check-square"></i> Conservar Todas
                                </button>
                                <button type="button" onclick="toggleAllImages(false)" class="btn-danger-outline" style="padding: 0.45rem 0.9rem; font-size: 0.82rem;">
                                    <i class="ph-bold ph-trash"></i> Quitar Todas
                                </button>
                            </div>
                            <div class="admin-image-grid">
                                <?php foreach ($savedImages as $imgClean): ?>
                                    <div class="image-card-box">
                                        <img src="<?= htmlspecialchars(getStorageUrl($imgClean)) ?>" alt="Vista previa" onclick="openAdminLightbox(this)">
                                        <label style="font-size: 0.8rem; display: flex; align-items: center; gap: 0.35rem; cursor: pointer; user-select: none;">
                                            <input type="checkbox" name="existing_image_urls[]" value="<?= htmlspecialchars($imgClean) ?>" checked class="image-keep-cb" style="accent-color: var(--brand-primary-strong);"> Conservar
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="project_images">Subir nuevas imágenes (Selecciona múltiples archivos si lo deseas)</label>
                        <input type="file" id="project_images" name="project_images[]" multiple accept="image/*">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="github_url">URL del Repositorio en GitHub</label>
                        <input type="url" id="github_url" name="github_url" value="<?= htmlspecialchars($project['github_url'] ?? '') ?>" placeholder="https://github.com/tu-usuario/proyecto">
                    </div>

                    <div class="form-group">
                        <label for="live_url">URL de la Demo en Vivo (Sitio Web)</label>
                        <input type="url" id="live_url" name="live_url" value="<?= htmlspecialchars($project['live_url'] ?? '') ?>" placeholder="https://mi-proyecto.com">
                    </div>
                </div>

                <div class="form-group">
                    <label for="display_order">Orden de Visualización (Números más pequeños se muestran primero)</label>
                    <input type="number" id="display_order" name="display_order" value="<?= htmlspecialchars((string)($project['display_order'] ?? '10')) ?>" required min="0">
                </div>

                <div class="checkbox-row">
                    <input type="checkbox" id="is_visible" name="is_visible" value="1" <?= (!isset($project['is_visible']) || $project['is_visible']) ? 'checked' : '' ?>>
                    <label for="is_visible">Visible en el Portafolio (Se mostrará públicamente)</label>
                </div>

                <button type="submit" class="btn-primary w-100">
                    <i class="ph-bold ph-floppy-disk"></i>
                    <?= $project ? 'Guardar Cambios' : 'Crear Proyecto' ?>
                </button>
            </form>
        </div>

    </main>

    <!-- Admin Image Lightbox (la etiqueta <img> se crea dinámicamente al abrir) -->
    <div id="admin-image-lightbox" class="modal-overlay" role="dialog" aria-modal="true" aria-label="Vista ampliada" style="flex-direction: column; gap: 1.25rem;">
        <div style="position: relative; max-width: 88vw; max-height: 75vh; border-radius: var(--radius-md); border: 1px solid var(--border-strong); background: var(--bg-surface); padding: 0.5rem; box-shadow: var(--shadow-lg); display: flex; align-items: center; justify-content: center;">
            <button type="button" id="close-admin-lightbox" class="close-btn" aria-label="Cerrar" style="position: absolute; top: -16px; right: -16px;">
                <i class="ph-bold ph-x"></i>
            </button>
            <div id="admin-lightbox-stage" style="display: flex; align-items: center; justify-content: center;"></div>
        </div>
        <div>
            <button id="admin-lightbox-action-btn" type="button" class="btn-primary"></button>
        </div>
    </div>

    <script>
        let activeLightboxCb = null;
        const adminLightbox = document.getElementById('admin-image-lightbox');
        const adminLightboxStage = document.getElementById('admin-lightbox-stage');
        const adminLightboxActionBtn = document.getElementById('admin-lightbox-action-btn');
        const closeAdminLightboxBtn = document.getElementById('close-admin-lightbox');

        function openAdminLightbox(imgElement) {
            const card = imgElement.closest('.image-card-box');
            if (!card || !imgElement.src) return;
            const cb = card.querySelector('.image-keep-cb');
            if (!cb) return;

            activeLightboxCb = cb;
            const img = document.createElement('img');
            img.id = 'admin-lightbox-img';
            img.src = imgElement.src;
            img.alt = 'Vista ampliada';
            img.style.cssText = 'max-width: 100%; max-height: 70vh; border-radius: 10px; object-fit: contain;';
            adminLightboxStage.innerHTML = '';
            adminLightboxStage.appendChild(img);

            updateLightboxButtonState();
            adminLightbox.classList.add('active');
        }

        function updateLightboxButtonState() {
            if (!activeLightboxCb) return;
            if (activeLightboxCb.checked) {
                adminLightboxActionBtn.textContent = "Quitar del Proyecto";
                adminLightboxActionBtn.style.background = "var(--brand-crimson)";
            } else {
                adminLightboxActionBtn.textContent = "Conservar en el Proyecto";
                adminLightboxActionBtn.style.background = "";
            }
        }

        adminLightboxActionBtn.addEventListener('click', () => {
            if (!activeLightboxCb) return;
            activeLightboxCb.checked = !activeLightboxCb.checked;
            updateImageCardState(activeLightboxCb);
            updateLightboxButtonState();
        });

        function closeAdminLightbox() {
            adminLightbox.classList.remove('active');
            adminLightboxStage.innerHTML = '';
            activeLightboxCb = null;
        }

        closeAdminLightboxBtn.addEventListener('click', closeAdminLightbox);
        adminLightbox.addEventListener('click', (e) => {
            if (e.target === adminLightbox) closeAdminLightbox();
        });

        function toggleAllImages(checked) {
            document.querySelectorAll('.image-keep-cb').forEach(cb => {
                cb.checked = checked;
                updateImageCardState(cb);
            });
        }

        function updateImageCardState(cb) {
            const card = cb.closest('.image-card-box');
            if (card) {
                card.classList.toggle('removed', !cb.checked);
            }
        }

        document.querySelectorAll('.image-keep-cb').forEach(cb => {
            updateImageCardState(cb);
            cb.addEventListener('change', () => updateImageCardState(cb));
        });
    </script>

<?php require __DIR__ . '/../partials/footer.php'; ?>
