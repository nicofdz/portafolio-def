<?php
// admin/settings.php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/upload_helper.php';

$success  = '';
$error    = '';
$settings = null;

try {
    $stmt     = $pdo->query("SELECT * FROM portfolio_settings LIMIT 1");
    $settings = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Error al leer ajustes: ' . $e->getMessage());
    $error = 'No se pudieron cargar los ajustes actuales.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Sesión de formulario inválida o expirada. Recarga e intenta nuevamente.';
    } else {
        $heroTitle    = trim((string)($_POST['hero_title'] ?? ''));
        $heroSubtitle = trim((string)($_POST['hero_subtitle'] ?? ''));
        $aboutText    = trim((string)($_POST['about_text'] ?? ''));
        $email        = trim((string)($_POST['email'] ?? ''));
        $githubRaw    = trim((string)($_POST['github_url'] ?? ''));
        $linkedinRaw  = trim((string)($_POST['linkedin_url'] ?? ''));

        $githubUrl   = $githubRaw !== '' ? sanitizeExternalUrl($githubRaw) : '';
        $linkedinUrl = $linkedinRaw !== '' ? sanitizeExternalUrl($linkedinRaw) : '';

        if ($githubRaw !== '' && $githubUrl === '') {
            $error .= ' La URL de GitHub debe comenzar con http:// o https://.';
        }
        if ($linkedinRaw !== '' && $linkedinUrl === '') {
            $error .= ' La URL de LinkedIn debe comenzar con http:// o https://.';
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $error .= ' El correo electrónico ingresado no es válido.';
        }

        // Procesar Imagen de Perfil / Avatar
        $oldProfileImageUrl = $settings['profile_image_url'] ?? '';
        $profileImageUrl    = (string)($_POST['profile_image_url_existing'] ?? $oldProfileImageUrl);
        $uploadedNewAvatar  = false;

        if ($error === '' && isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadRes = uploadFile($_FILES['profile_image'], ['jpg', 'jpeg', 'png', 'gif', 'webp'], 'avatars', 8388608);
            if ($uploadRes['success']) {
                $profileImageUrl   = $uploadRes['url'];
                $uploadedNewAvatar = true;
            } else {
                $error .= ' Error avatar: ' . $uploadRes['message'];
            }
        }

        // Procesar CV PDF
        $oldCvUrl      = $settings['cv_url'] ?? '';
        $cvUrl         = (string)($_POST['cv_url_existing'] ?? $oldCvUrl);
        $uploadedNewCv = false;

        if ($error === '' && isset($_FILES['cv_file']) && $_FILES['cv_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadRes = uploadFile($_FILES['cv_file'], ['pdf'], 'cv', 10485760);
            if ($uploadRes['success']) {
                $cvUrl         = $uploadRes['url'];
                $uploadedNewCv = true;
            } else {
                $error .= ' Error CV: ' . $uploadRes['message'];
            }
        }

        $skillsFrontend = csvToPgArray((string)($_POST['skills_frontend'] ?? ''));
        $skillsBackend  = csvToPgArray((string)($_POST['skills_backend'] ?? ''));
        $skillsTools    = csvToPgArray((string)($_POST['skills_tools'] ?? ''));

        if ($error === '') {
            try {
                if ($settings) {
                    $updateStmt = $pdo->prepare("UPDATE portfolio_settings SET
                        hero_title = :hero_title,
                        hero_subtitle = :hero_subtitle,
                        about_text = :about_text,
                        cv_url = :cv_url,
                        email = :email,
                        github_url = :github_url,
                        linkedin_url = :linkedin_url,
                        profile_image_url = :profile_image_url,
                        skills_frontend = :skills_frontend,
                        skills_backend = :skills_backend,
                        skills_tools = :skills_tools,
                        updated_at = NOW()
                        WHERE id = :id");

                    $updateStmt->execute([
                        ':hero_title'        => $heroTitle,
                        ':hero_subtitle'     => $heroSubtitle,
                        ':about_text'        => $aboutText,
                        ':cv_url'            => $cvUrl,
                        ':email'             => $email,
                        ':github_url'        => $githubUrl,
                        ':linkedin_url'      => $linkedinUrl,
                        ':profile_image_url' => $profileImageUrl,
                        ':skills_frontend'   => $skillsFrontend,
                        ':skills_backend'    => $skillsBackend,
                        ':skills_tools'      => $skillsTools,
                        ':id'                => $settings['id'],
                    ]);
                } else {
                    $insertStmt = $pdo->prepare("INSERT INTO portfolio_settings (
                        hero_title, hero_subtitle, about_text, cv_url, email, github_url, linkedin_url, profile_image_url, skills_frontend, skills_backend, skills_tools, is_singleton
                    ) VALUES (
                        :hero_title, :hero_subtitle, :about_text, :cv_url, :email, :github_url, :linkedin_url, :profile_image_url, :skills_frontend, :skills_backend, :skills_tools, true
                    )");

                    $insertStmt->execute([
                        ':hero_title'        => $heroTitle,
                        ':hero_subtitle'     => $heroSubtitle,
                        ':about_text'        => $aboutText,
                        ':cv_url'            => $cvUrl,
                        ':email'             => $email,
                        ':github_url'        => $githubUrl,
                        ':linkedin_url'      => $linkedinUrl,
                        ':profile_image_url' => $profileImageUrl,
                        ':skills_frontend'   => $skillsFrontend,
                        ':skills_backend'    => $skillsBackend,
                        ':skills_tools'      => $skillsTools,
                    ]);
                }

                // Limpiar archivos antiguos solo después de confirmar el guardado en BD
                if ($uploadedNewAvatar && $oldProfileImageUrl !== '' && $oldProfileImageUrl !== $profileImageUrl) {
                    deleteStoredFile($oldProfileImageUrl);
                }
                if ($uploadedNewCv && $oldCvUrl !== '' && $oldCvUrl !== $cvUrl) {
                    deleteStoredFile($oldCvUrl);
                }

                $success  = 'Ajustes guardados con éxito.';
                $stmt     = $pdo->query("SELECT * FROM portfolio_settings LIMIT 1");
                $settings = $stmt->fetch();
            } catch (PDOException $e) {
                error_log('Error al guardar ajustes: ' . $e->getMessage());
                $error = 'No se pudieron guardar los ajustes en la base de datos.';
            }
        }
    }
}

$pageTitle   = 'Ajustes de Portafolio - Panel Admin';
$activeNav   = 'settings';
$adminPrefix = '';
require __DIR__ . '/partials/header.php';
?>

    <main class="container">
        <div class="admin-section-header">
            <div>
                <h2>Ajustes Generales del Portafolio</h2>
                <p class="admin-section-sub">Edita tu información personal, enlaces, archivos y stack tecnológico.</p>
            </div>
            <a href="../" target="_blank" rel="noopener noreferrer" class="btn-secondary">
                <i class="ph-bold ph-arrow-square-out"></i> Ver Sitio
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
                <span><?= htmlspecialchars(trim($error)) ?></span>
            </div>
        <?php endif; ?>

        <div class="admin-form-card">
            <form method="POST" action="settings.php" enctype="multipart/form-data" class="brutal-form">
                <?= csrfField() ?>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="hero_title">Título Principal (Hero Title)</label>
                        <input type="text" id="hero_title" name="hero_title" value="<?= htmlspecialchars($settings['hero_title'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="hero_subtitle">Subtítulo (Hero Subtitle)</label>
                        <input type="text" id="hero_subtitle" name="hero_subtitle" value="<?= htmlspecialchars($settings['hero_subtitle'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="profile_image">Imagen de Perfil (Avatar)</label>
                        <?php if (!empty($settings['profile_image_url'])): ?>
                            <div style="margin-bottom: 0.4rem; display: flex; align-items: center; gap: 0.85rem;">
                                <img src="<?= htmlspecialchars(getStorageUrl($settings['profile_image_url'])) ?>" alt="Avatar actual" style="width: 56px; height: 56px; object-fit: cover; border-radius: 12px; border: 1px solid var(--border-strong);">
                                <span class="form-hint">Imagen actual cargada. Sube una nueva para reemplazarla.</span>
                            </div>
                        <?php endif; ?>
                        <input type="hidden" name="profile_image_url_existing" value="<?= htmlspecialchars($settings['profile_image_url'] ?? '') ?>">
                        <input type="file" id="profile_image" name="profile_image" accept="image/*">
                    </div>

                    <div class="form-group">
                        <label for="cv_file">Archivo del CV (PDF)</label>
                        <?php if (!empty($settings['cv_url'])): ?>
                            <div style="margin-bottom: 0.4rem;">
                                <a href="<?= htmlspecialchars(getStorageUrl($settings['cv_url'])) ?>" target="_blank" rel="noopener noreferrer" class="cert-link">
                                    <i class="ph-bold ph-file-pdf"></i> Ver CV actual subido
                                </a>
                            </div>
                        <?php endif; ?>
                        <input type="hidden" name="cv_url_existing" value="<?= htmlspecialchars($settings['cv_url'] ?? '') ?>">
                        <input type="file" id="cv_file" name="cv_file" accept=".pdf">
                    </div>
                </div>

                <div class="form-group">
                    <label for="about_text">Texto "Acerca de Mí"</label>
                    <textarea id="about_text" name="about_text" rows="7" required><?= htmlspecialchars($settings['about_text'] ?? '') ?></textarea>
                </div>

                <div class="form-section-panel">
                    <h4><i class="ph-bold ph-address-book"></i> Contacto y Redes Sociales</h4>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="email">Correo Electrónico</label>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($settings['email'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="github_url">URL de GitHub</label>
                            <input type="url" id="github_url" name="github_url" value="<?= htmlspecialchars($settings['github_url'] ?? '') ?>" placeholder="https://github.com/usuario">
                        </div>
                        <div class="form-group">
                            <label for="linkedin_url">URL de LinkedIn</label>
                            <input type="url" id="linkedin_url" name="linkedin_url" value="<?= htmlspecialchars($settings['linkedin_url'] ?? '') ?>" placeholder="https://linkedin.com/in/usuario">
                        </div>
                    </div>
                </div>

                <div class="form-section-panel">
                    <h4><i class="ph-bold ph-stack"></i> Habilidades (Separadas por comas)</h4>

                    <div class="form-group">
                        <label for="skills_frontend">Frontend</label>
                        <input type="text" id="skills_frontend" name="skills_frontend" value="<?= htmlspecialchars(pgArrayToCsv($settings['skills_frontend'] ?? '')) ?>" placeholder="HTML, CSS, JavaScript, React">
                    </div>

                    <div class="form-group">
                        <label for="skills_backend">Backend</label>
                        <input type="text" id="skills_backend" name="skills_backend" value="<?= htmlspecialchars(pgArrayToCsv($settings['skills_backend'] ?? '')) ?>" placeholder="PHP, Laravel, MySQL, Postgres">
                    </div>

                    <div class="form-group">
                        <label for="skills_tools">Herramientas &amp; TI</label>
                        <input type="text" id="skills_tools" name="skills_tools" value="<?= htmlspecialchars(pgArrayToCsv($settings['skills_tools'] ?? '')) ?>" placeholder="Git, VS Code, Figma, Linux">
                    </div>
                </div>

                <button type="submit" class="btn-primary w-100">
                    <i class="ph-bold ph-floppy-disk"></i> Guardar Cambios
                </button>
            </form>
        </div>
    </main>

<?php require __DIR__ . '/partials/footer.php'; ?>
