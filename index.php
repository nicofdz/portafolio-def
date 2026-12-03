<?php
// index.php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/tracker.php';

$settings       = [];
$projects       = [];
$certifications = [];
$experiences    = [];

try {
    $stmtSettings = $pdo->query("SELECT * FROM portfolio_settings LIMIT 1");
    $settings     = $stmtSettings->fetch() ?: [];

    $stmtProjects = $pdo->query("SELECT * FROM projects WHERE is_visible = TRUE ORDER BY display_order ASC, created_at DESC");
    $projects     = $stmtProjects->fetchAll();

    $stmtCert       = $pdo->query("SELECT * FROM certifications ORDER BY display_order ASC, created_at DESC");
    $certifications = $stmtCert->fetchAll();

    // Soporte opcional para tabla `experiences` en PostgreSQL si existe
    $hasExpTable = (bool)$pdo->query("SELECT 1 FROM information_schema.tables WHERE table_schema = 'public' AND table_name = 'experiences' LIMIT 1")->fetchColumn();
    if ($hasExpTable) {
        $stmtExp     = $pdo->query("SELECT * FROM experiences WHERE is_visible = TRUE ORDER BY display_order ASC, id DESC");
        $experiences = $stmtExp->fetchAll();
    }
} catch (PDOException $e) {
    error_log('Error al cargar el portafolio público: ' . $e->getMessage());
    http_response_code(503);
    die('El portafolio no está disponible temporalmente. Intenta recargar en unos segundos.');
}

// Respaldo estructurado basado en la experiencia actual si no hay tabla/registros en BD
if (empty($experiences)) {
    $experiences = [
        [
            'role'         => 'Desarrollador Web / Informático',
            'organization' => 'Ilustre Municipalidad de Osorno',
            'period'       => '2026 — Actualidad',
            'is_current'   => true,
            'summary'      => 'Desarrollo y mantención de aplicaciones y sistemas web internos con Scriptcase, PHP y MySQL, optimizando procesos administrativos y dando soporte operativo continuo.',
            'tags'         => ['PHP', 'Scriptcase', 'MySQL', 'Desarrollo Web'],
        ],
        [
            'role'         => 'Desarrollador Full Stack',
            'organization' => 'Proyectos Web & Despliegue Productivo',
            'period'       => '2024 — 2026',
            'is_current'   => false,
            'summary'      => 'Diseño e implementación de sistemas web de principio a fin (ERP, plataformas comerciales y comunitarias), integrando Laravel, PHP y Supabase con React, Next.js y TypeScript, desplegados en Ubuntu Server y Vercel.',
            'tags'         => ['Laravel', 'React', 'Next.js', 'TypeScript', 'Supabase', 'Ubuntu Server'],
        ],
        [
            'role'         => 'Soporte TI & Infraestructura de Redes',
            'organization' => 'Soporte Técnico y Formación CCNA',
            'period'       => 'Experiencia Previa',
            'is_current'   => false,
            'summary'      => 'Diagnóstico práctico y resolución de incidencias de hardware y software, mantención preventiva de equipos y fundamentos sólidos de redes e infraestructura respaldados por Cisco CCNA.',
            'tags'         => ['Soporte TI', 'Redes', 'CCNA', 'Linux'],
        ],
    ];
}

$frontendSkills = parsePgArray($settings['skills_frontend'] ?? '');
$backendSkills  = parsePgArray($settings['skills_backend'] ?? '');
$toolsSkills    = parsePgArray($settings['skills_tools'] ?? '');
$totalSkills    = count($frontendSkills) + count($backendSkills) + count($toolsSkills);

$heroTitle      = $settings['hero_title'] ?? 'Nicolás Fernández';
$heroSubtitle   = $settings['hero_subtitle'] ?? 'Ingeniero Informático · Desarrollo Web y Soporte TI';
$heroDesc       = trim((string)($settings['hero_description'] ?? ''));
$aboutText      = (string)($settings['about_text'] ?? '');
$email          = trim((string)($settings['email'] ?? ''));
$githubUrl      = sanitizeExternalUrl($settings['github_url'] ?? '');
$linkedinUrl    = sanitizeExternalUrl($settings['linkedin_url'] ?? '');
$cvUrl          = !empty($settings['cv_url']) ? getStorageUrl($settings['cv_url']) : '';
$profileImg     = !empty($settings['profile_image_url']) ? getStorageUrl($settings['profile_image_url']) : '';
$whatsappNumber = preg_replace('/[^0-9]/', '', getEnvValue('WHATSAPP_NUMBER', '56956115492'));
$whatsappUrl    = $whatsappNumber !== '' ? 'https://wa.me/' . $whatsappNumber : '';
$metaDesc       = $heroTitle . ' — ' . $heroSubtitle;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($metaDesc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= htmlspecialchars($heroTitle) ?> | Portafolio">
    <meta property="og:description" content="<?= htmlspecialchars($metaDesc) ?>">
    <?php if ($profileImg !== ''): ?>
        <meta property="og:image" content="<?= htmlspecialchars($profileImg) ?>">
    <?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($heroTitle) ?> | Portafolio">
    <meta name="twitter:description" content="<?= htmlspecialchars($metaDesc) ?>">
    <title><?= htmlspecialchars($heroTitle) ?> | Portafolio</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop offset='0%25' stop-color='%230ea5e9'/%3E%3Cstop offset='100%25' stop-color='%236366f1'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='64' height='64' rx='16' fill='url(%23g)'/%3E%3Ctext x='50%25' y='54%25' dominant-baseline='middle' text-anchor='middle' fill='%23fff' font-family='Arial,sans-serif' font-weight='800' font-size='28'%3ENF%3C/text%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.1"></script>
    <link rel="stylesheet" href="css/style.css?v=3.3">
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
<body class="portfolio-app">
    <a href="#contenido-principal" class="skip-link">Saltar al contenido</a>

    <!-- Easter Egg overlay (el <img> del GIF se crea dinámicamente al hacer clic en el logo) -->
    <div id="spider-sense-overlay" aria-hidden="true"></div>

    <!-- Top Reading Progress Bar -->
    <div class="scroll-progress-track" aria-hidden="true">
        <div class="scroll-progress-bar" id="top-progress-bar"></div>
    </div>

    <!-- Mobile Topbar -->
    <header class="mobile-topbar">
        <div class="mobile-topbar-left">
            <button type="button" id="sidebar-open-btn" class="icon-toggle-btn" aria-label="Abrir menú lateral" aria-expanded="false" aria-controls="app-sidebar">
                <i class="ph-bold ph-list"></i>
            </button>
            <a href="#inicio" class="logo sidebar-scroll-link" style="padding: 0;">
                <span class="logo-mark" aria-hidden="true">NF</span>
                <span class="logo-text">NF<span class="logo-accent">.dev</span></span>
            </a>
        </div>
        <div class="nav-actions">
            <span id="mobile-section-pill" class="mobile-section-pill">Inicio</span>
            <button type="button" class="icon-toggle-btn theme-toggle-btn" aria-label="Cambiar entre modo claro y oscuro" title="Cambiar tema">
                <i class="ph-bold ph-sun theme-icon"></i>
            </button>
        </div>
    </header>

    <div id="sidebar-backdrop" class="sidebar-backdrop" aria-hidden="true"></div>

    <div class="app-shell">

        <!-- Left Fixed Sidebar Navigation -->
        <aside id="app-sidebar" class="sidebar" aria-label="Menú lateral">
            <div class="sidebar-header">
                <a href="#inicio" class="logo" id="spidey-btn" title="Haz clic para activar una sorpresa">
                    <span class="logo-mark" aria-hidden="true">NF</span>
                    <span class="logo-text">NF<span class="logo-accent">.dev</span></span>
                    <svg class="spider-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="9" r="3" fill="currentColor"></circle>
                        <ellipse cx="12" cy="15.5" rx="3.5" ry="4" fill="currentColor"></ellipse>
                        <path d="M9 9L5 6M9 12L4 12M9 15L5 18M15 9L19 6M15 12L20 12M15 15L19 18"></path>
                    </svg>
                </a>
                <div class="sidebar-header-actions">
                    <button type="button" class="icon-toggle-btn theme-toggle-btn" aria-label="Cambiar entre modo claro y oscuro" title="Cambiar tema">
                        <i class="ph-bold ph-sun theme-icon"></i>
                    </button>
                    <button type="button" id="sidebar-close-btn" class="icon-toggle-btn sidebar-close-btn" aria-label="Cerrar menú lateral">
                        <i class="ph-bold ph-x"></i>
                    </button>
                </div>
            </div>

            <div class="sidebar-profile-mini">
                <?php if ($profileImg !== ''): ?>
                    <img src="<?= htmlspecialchars($profileImg) ?>" alt="<?= htmlspecialchars($heroTitle) ?>" class="sidebar-avatar">
                <?php else: ?>
                    <div class="sidebar-avatar-fallback" aria-hidden="true">NF</div>
                <?php endif; ?>
                <div class="sidebar-profile-info">
                    <div class="sidebar-profile-name"><?= htmlspecialchars($heroTitle) ?></div>
                    <div class="sidebar-profile-status">
                        <span class="dot-live" aria-hidden="true"></span> Disponible
                    </div>
                </div>
            </div>

            <div class="sidebar-nav-label">Secciones</div>
            <nav aria-label="Navegación por secciones">
                <ul class="sidebar-nav">
                    <li>
                        <a href="#inicio" class="sidebar-nav-btn sidebar-scroll-link active" data-section="inicio" aria-current="page">
                            <span class="sidebar-nav-btn-left">
                                <i class="ph-bold ph-house-line" aria-hidden="true"></i>
                                Inicio
                            </span>
                            <span class="sidebar-badge">01</span>
                        </a>
                    </li>
                    <li>
                        <a href="#acerca" class="sidebar-nav-btn sidebar-scroll-link" data-section="acerca">
                            <span class="sidebar-nav-btn-left">
                                <i class="ph-bold ph-user-circle" aria-hidden="true"></i>
                                Sobre mí
                            </span>
                            <span class="sidebar-badge">02</span>
                        </a>
                    </li>
                    <li>
                        <a href="#experiencia" class="sidebar-nav-btn sidebar-scroll-link" data-section="experiencia">
                            <span class="sidebar-nav-btn-left">
                                <i class="ph-bold ph-briefcase" aria-hidden="true"></i>
                                Experiencia
                            </span>
                            <span class="sidebar-badge">03</span>
                        </a>
                    </li>
                    <li>
                        <a href="#skills" class="sidebar-nav-btn sidebar-scroll-link" data-section="skills">
                            <span class="sidebar-nav-btn-left">
                                <i class="ph-bold ph-stack" aria-hidden="true"></i>
                                Habilidades
                            </span>
                            <span class="sidebar-badge"><?= $totalSkills ?>+</span>
                        </a>
                    </li>
                    <li>
                        <a href="#proyectos" class="sidebar-nav-btn sidebar-scroll-link" data-section="proyectos">
                            <span class="sidebar-nav-btn-left">
                                <i class="ph-bold ph-folder-notch-open" aria-hidden="true"></i>
                                Proyectos
                            </span>
                            <span class="sidebar-badge"><?= count($projects) ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="#credenciales" class="sidebar-nav-btn sidebar-scroll-link" data-section="credenciales">
                            <span class="sidebar-nav-btn-left">
                                <i class="ph-bold ph-medal" aria-hidden="true"></i>
                                Credenciales
                            </span>
                            <span class="sidebar-badge"><?= count($certifications) ?></span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="sidebar-progress-wrap" aria-hidden="true">
                <div class="sidebar-progress-meta">
                    <span>Recorrido</span>
                    <span id="sidebar-progress-pct">0%</span>
                </div>
                <div class="sidebar-progress-track">
                    <div class="sidebar-progress-fill" id="sidebar-progress-fill"></div>
                </div>
            </div>

            <div class="sidebar-footer">
                <?php if ($cvUrl !== ''): ?>
                    <a href="<?= htmlspecialchars($cvUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-secondary sidebar-action-btn">
                        <i class="ph-bold ph-file-arrow-down" aria-hidden="true"></i>
                        Descargar CV
                    </a>
                <?php endif; ?>
                <button type="button" class="btn-primary sidebar-action-btn sidebar-cta-btn open-contact-trigger">
                    <i class="ph-bold ph-chat-circle-dots" aria-hidden="true"></i>
                    Hablemos
                </button>

                <div class="sidebar-socials" aria-label="Redes sociales">
                    <?php if ($githubUrl !== ''): ?>
                        <a href="<?= htmlspecialchars($githubUrl) ?>" target="_blank" rel="noopener noreferrer" class="sidebar-social-icon" aria-label="GitHub" title="GitHub">
                            <i class="ph-bold ph-github-logo"></i>
                        </a>
                    <?php endif; ?>
                    <?php if ($linkedinUrl !== ''): ?>
                        <a href="<?= htmlspecialchars($linkedinUrl) ?>" target="_blank" rel="noopener noreferrer" class="sidebar-social-icon" aria-label="LinkedIn" title="LinkedIn">
                            <i class="ph-bold ph-linkedin-logo"></i>
                        </a>
                    <?php endif; ?>
                    <?php if ($email !== ''): ?>
                        <a href="mailto:<?= htmlspecialchars($email) ?>" class="sidebar-social-icon" aria-label="Correo electrónico" title="Correo electrónico">
                            <i class="ph-bold ph-envelope-simple"></i>
                        </a>
                    <?php endif; ?>
                    <?php if ($whatsappUrl !== ''): ?>
                        <a href="<?= htmlspecialchars($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer" class="sidebar-social-icon" aria-label="WhatsApp" title="WhatsApp">
                            <i class="ph-bold ph-whatsapp-logo"></i>
                        </a>
                    <?php endif; ?>
                </div>

                <p class="sidebar-copyright">© <?= date('Y') ?> <?= htmlspecialchars($heroTitle) ?></p>
            </div>
        </aside>

        <!-- Main Continuous Vertical Content -->
        <main id="contenido-principal" class="app-main">
            <div class="stage-container">

                <!-- SECTION 01: INICIO -->
                <section id="inicio" class="portfolio-panel hero-section" data-section-name="Inicio">
                    <div class="hero-grid">
                        <div class="hero-content">
                            <div class="hero-meta-row hero-stagger" style="--stagger: 30ms;">
                                <span class="status-pill">
                                    <span class="status-dot" aria-hidden="true"></span>
                                    Abierto a nuevas oportunidades
                                </span>
                                <span class="hero-location">
                                    <i class="ph-bold ph-map-pin" aria-hidden="true"></i>
                                    Osorno, Chile
                                </span>
                            </div>

                            <h1 class="hero-title hero-stagger" style="--stagger: 90ms;">
                                <?= htmlspecialchars($heroTitle) ?>
                            </h1>
                            <h2 class="hero-subtitle hero-stagger" style="--stagger: 140ms;"><?= htmlspecialchars($heroSubtitle) ?></h2>

                            <?php if ($heroDesc !== ''): ?>
                                <p class="bio-text hero-stagger" style="--stagger: 190ms;"><?= nl2br(htmlspecialchars($heroDesc)) ?></p>
                            <?php elseif ($aboutText !== ''): ?>
                                <?php
                                $sentences   = preg_split('/(?<=[.!?])\s+/', trim($aboutText), 3);
                                $heroPreview = implode(' ', array_slice($sentences, 0, 2));
                                if (mb_strlen($heroPreview) > 220) {
                                    $heroPreview = $sentences[0];
                                }
                                ?>
                                <p class="bio-text hero-stagger" style="--stagger: 190ms;"><?= htmlspecialchars($heroPreview) ?></p>
                            <?php endif; ?>

                            <div class="action-buttons hero-stagger" style="--stagger: 240ms;">
                                <a href="#proyectos" class="btn-primary sidebar-scroll-link">
                                    Ver proyectos
                                    <i class="ph-bold ph-arrow-down-right" aria-hidden="true"></i>
                                </a>
                                <button type="button" id="contact-btn" class="btn-secondary">
                                    <i class="ph-bold ph-chat-circle-dots" aria-hidden="true"></i>
                                    Hablemos
                                </button>
                            </div>

                            <div class="hero-socials hero-stagger" style="--stagger: 290ms;" aria-label="Redes y contacto directo">
                                <span class="social-label">Contacto:</span>
                                <?php if ($githubUrl !== ''): ?>
                                    <a href="<?= htmlspecialchars($githubUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-chip">
                                        <i class="ph-bold ph-github-logo" aria-hidden="true"></i> GitHub
                                    </a>
                                <?php endif; ?>
                                <?php if ($linkedinUrl !== ''): ?>
                                    <a href="<?= htmlspecialchars($linkedinUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-chip">
                                        <i class="ph-bold ph-linkedin-logo" aria-hidden="true"></i> LinkedIn
                                    </a>
                                <?php endif; ?>
                                <?php if ($email !== ''): ?>
                                    <a href="mailto:<?= htmlspecialchars($email) ?>" class="social-chip">
                                        <i class="ph-bold ph-envelope-simple" aria-hidden="true"></i> Email
                                    </a>
                                <?php endif; ?>
                                <?php if ($whatsappUrl !== ''): ?>
                                    <a href="<?= htmlspecialchars($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer" class="social-chip">
                                        <i class="ph-bold ph-whatsapp-logo" aria-hidden="true"></i> WhatsApp
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <aside class="hero-portrait-col hero-stagger" style="--stagger: 160ms;" aria-label="Retrato y resumen de perfil">
                            <div class="portrait-frame">
                                <figure class="portrait-figure">
                                    <?php if ($profileImg !== ''): ?>
                                        <img src="<?= htmlspecialchars($profileImg) ?>" alt="Fotografía de <?= htmlspecialchars($heroTitle) ?>">
                                    <?php else: ?>
                                        <div class="portrait-fallback" aria-hidden="true">NF</div>
                                    <?php endif; ?>
                                    <figcaption class="portrait-caption">
                                        <div>
                                            <div class="portrait-caption-name">Desarrollador Full Stack</div>
                                            <div class="portrait-caption-role">Ing. en Informática · Osorno</div>
                                        </div>
                                        <span class="portrait-caption-tag">CL</span>
                                    </figcaption>
                                </figure>
                            </div>

                            <div class="portrait-metrics">
                                <div class="portrait-metric">
                                    <div class="portrait-metric-value"><?= count($projects) ?></div>
                                    <span class="portrait-metric-label">Proyectos</span>
                                </div>
                                <div class="portrait-metric">
                                    <div class="portrait-metric-value"><?= count($certifications) ?></div>
                                    <span class="portrait-metric-label">Certificados</span>
                                </div>
                                <div class="portrait-metric">
                                    <div class="portrait-metric-value"><?= $totalSkills ?>+</div>
                                    <span class="portrait-metric-label">Tecnologías</span>
                                </div>
                            </div>
                        </aside>
                    </div>

                    <a href="#acerca" class="scroll-cue sidebar-scroll-link" aria-label="Deslizar hacia Acerca de Mí">
                        <i class="ph-bold ph-arrow-down" aria-hidden="true"></i>
                        <span>Desliza para explorar</span>
                    </a>
                </section>

                <!-- SECTION 02: SOBRE MÍ -->
                <section id="acerca" class="portfolio-panel section-block" data-section-name="Sobre mí">
                    <div class="section-header reveal-up">
                        <div>
                            <span class="section-eyebrow">02 / Conóceme</span>
                            <h3 class="block-heading">Acerca de Mí</h3>
                            <p class="section-subtitle">Mi experiencia profesional, enfoque técnico y cómo aporto valor en cada proyecto.</p>
                        </div>
                    </div>

                    <div class="about-bento">
                        <div class="about-story-card reveal-left">
                            <p><?= nl2br(htmlspecialchars($aboutText)) ?></p>
                        </div>

                        <div class="about-pillars">
                            <div class="pillar-card reveal-right" style="--reveal-delay: 50ms;">
                                <div class="pillar-icon" aria-hidden="true">
                                    <i class="ph-bold ph-code"></i>
                                </div>
                                <div>
                                    <h4>Desarrollo Web Moderno</h4>
                                    <p>Aplicaciones claras, rápidas y pensadas para ser fáciles de usar en cualquier pantalla.</p>
                                </div>
                            </div>

                            <div class="pillar-card reveal-right" style="--reveal-delay: 110ms;">
                                <div class="pillar-icon" aria-hidden="true">
                                    <i class="ph-bold ph-wrench"></i>
                                </div>
                                <div>
                                    <h4>Soporte TI &amp; Soluciones</h4>
                                    <p>Diagnóstico práctico, redes y mantenimiento confiable orientado a resolver problemas reales.</p>
                                </div>
                            </div>

                            <div class="pillar-card reveal-right" style="--reveal-delay: 170ms;">
                                <div class="pillar-icon" aria-hidden="true">
                                    <i class="ph-bold ph-users-three"></i>
                                </div>
                                <div>
                                    <h4>Colaboración Cercana</h4>
                                    <p>Comunicación directa, aprendizaje continuo y foco en entregar valor en equipo.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- SECTION 03: EXPERIENCIA LABORAL -->
                <section id="experiencia" class="portfolio-panel section-block" data-section-name="Experiencia">
                    <div class="section-header reveal-up">
                        <div>
                            <span class="section-eyebrow">03 / Trayectoria</span>
                            <h3 class="block-heading">Experiencia Laboral</h3>
                            <p class="section-subtitle">Recorrido profesional en desarrollo web, sistemas productivos y soporte TI.</p>
                        </div>
                    </div>

                    <div class="experience-timeline">
                        <?php foreach ($experiences as $eIdx => $exp): ?>
                            <?php
                            $expTags      = parsePgArray($exp['tags'] ?? []);
                            $isCurrentExp = !empty($exp['is_current']);
                            ?>
                            <article class="timeline-item <?= $isCurrentExp ? 'is-current' : '' ?> reveal-up" style="--reveal-delay: <?= $eIdx * 70 ?>ms;">
                                <span class="timeline-node" aria-hidden="true"></span>
                                <div class="timeline-card">
                                    <div class="timeline-card-header">
                                        <div>
                                            <h4 class="timeline-role"><?= htmlspecialchars((string)($exp['role'] ?? '')) ?></h4>
                                            <div class="timeline-org">
                                                <i class="ph-bold ph-buildings" aria-hidden="true"></i>
                                                <span><?= htmlspecialchars((string)($exp['organization'] ?? '')) ?></span>
                                            </div>
                                        </div>
                                        <div class="timeline-meta">
                                            <?php if ($isCurrentExp): ?>
                                                <span class="timeline-badge-current">Actual</span>
                                            <?php endif; ?>
                                            <span class="timeline-period"><?= htmlspecialchars((string)($exp['period'] ?? '')) ?></span>
                                        </div>
                                    </div>
                                    <?php if (!empty($exp['summary'])): ?>
                                        <p class="timeline-summary"><?= htmlspecialchars((string)$exp['summary']) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($expTags)): ?>
                                        <div class="timeline-tags">
                                            <?php foreach ($expTags as $eTag): ?>
                                                <span class="tech-badge">#<?= htmlspecialchars($eTag) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- SECTION 04: HABILIDADES -->
                <section id="skills" class="portfolio-panel section-block" data-section-name="Habilidades">
                    <div class="section-header reveal-up">
                        <div>
                            <span class="section-eyebrow">04 / Stack Técnico</span>
                            <h3 class="block-heading">Habilidades &amp; Tecnologías</h3>
                            <p class="section-subtitle">Herramientas y lenguajes con los que construyo soluciones digitales y doy soporte tecnológico.</p>
                        </div>
                    </div>

                    <div class="skills-grid">
                        <div class="skill-box cat-frontend reveal-up" style="--reveal-delay: 40ms;">
                            <div class="skill-box-header">
                                <div class="skill-box-title-group">
                                    <div class="pillar-icon" aria-hidden="true"><i class="ph-bold ph-layout"></i></div>
                                    <h4 class="skill-box-title">Frontend</h4>
                                </div>
                                <span class="skill-count-badge"><?= count($frontendSkills) ?></span>
                            </div>
                            <div class="skills-content">
                                <?php foreach ($frontendSkills as $skill): ?>
                                    <span class="skill-pill"><?= htmlspecialchars($skill) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="skill-box cat-backend reveal-up" style="--reveal-delay: 100ms;">
                            <div class="skill-box-header">
                                <div class="skill-box-title-group">
                                    <div class="pillar-icon" aria-hidden="true"><i class="ph-bold ph-database"></i></div>
                                    <h4 class="skill-box-title">Backend</h4>
                                </div>
                                <span class="skill-count-badge"><?= count($backendSkills) ?></span>
                            </div>
                            <div class="skills-content">
                                <?php foreach ($backendSkills as $skill): ?>
                                    <span class="skill-pill"><?= htmlspecialchars($skill) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="skill-box cat-tools reveal-up" style="--reveal-delay: 160ms;">
                            <div class="skill-box-header">
                                <div class="skill-box-title-group">
                                    <div class="pillar-icon" aria-hidden="true"><i class="ph-bold ph-toolbox"></i></div>
                                    <h4 class="skill-box-title">Herramientas &amp; TI</h4>
                                </div>
                                <span class="skill-count-badge"><?= count($toolsSkills) ?></span>
                            </div>
                            <div class="skills-content">
                                <?php foreach ($toolsSkills as $skill): ?>
                                    <span class="skill-pill"><?= htmlspecialchars($skill) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- SECTION 05: PROYECTOS -->
                <section id="proyectos" class="portfolio-panel section-block" data-section-name="Proyectos">
                    <div class="section-header reveal-up">
                        <div>
                            <span class="section-eyebrow">05 / Portafolio</span>
                            <h3 class="block-heading">Proyectos Destacados y Experiencia</h3>
                            <p class="section-subtitle">Explora algunos de los sistemas y aplicaciones que he desarrollado. Haz clic en cualquier tarjeta para ver capturas y detalles.</p>
                        </div>

                        <?php if (count($projects) > 3): ?>
                            <div class="projects-carousel-controls">
                                <button type="button" id="prev-project-btn" class="carousel-arrow-btn" aria-label="Proyecto anterior">
                                    <i class="ph-bold ph-arrow-left"></i>
                                </button>
                                <button type="button" id="next-project-btn" class="carousel-arrow-btn" aria-label="Siguiente proyecto">
                                    <i class="ph-bold ph-arrow-right"></i>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php
                    $projectsCount = count($projects);
                    if ($projectsCount > 3) {
                        $projectsContainerClass = 'projects-carousel';
                    } elseif ($projectsCount === 2) {
                        $projectsContainerClass = 'projects-grid projects-grid--two';
                    } elseif ($projectsCount === 1) {
                        $projectsContainerClass = 'projects-grid projects-grid--one';
                    } else {
                        $projectsContainerClass = 'projects-grid';
                    }
                    ?>
                    <div class="<?= $projectsContainerClass ?>" id="projects-container">
                        <?php
                        $customSummaries = [
                            'ArteCom'           => 'Comunidad digital para publicar y vender arte.',
                            'AgroLink'          => 'Conexión directa entre agricultores y compradores.',
                            'Sistema ERP DIMAK' => 'Sistema web ERP con 3 módulos.',
                        ];
                        ?>
                        <?php foreach ($projects as $pIdx => $project): ?>
                            <?php
                            $cleanImages  = parsePgArray($project['image_urls'] ?? '');
                            $fullImages   = array_values(array_filter(array_map('getStorageUrl', $cleanImages)));
                            $fullImageUrl = $fullImages[0] ?? null;

                            $fullDesc     = (string)($project['description'] ?? '');
                            $projectTitle = (string)($project['title'] ?? '');
                            $shortDesc    = $customSummaries[$projectTitle] ?? ((mb_strlen($fullDesc) > 130) ? mb_substr($fullDesc, 0, 130) . '...' : $fullDesc);
                            $tags         = parsePgArray($project['tags'] ?? '');
                            $projGithub   = sanitizeExternalUrl($project['github_url'] ?? '');
                            $projLive     = sanitizeExternalUrl($project['live_url'] ?? '');
                            $delayMs      = ($pIdx % 3) * 80;
                            ?>
                            <article class="project-card reveal-scale" style="--reveal-delay: <?= $delayMs ?>ms;">
                                <?php if ($fullImageUrl): ?>
                                    <div class="card-image card-slideshow trigger-modal-card"
                                         data-title="<?= htmlspecialchars($projectTitle, ENT_QUOTES) ?>"
                                         data-desc="<?= htmlspecialchars($fullDesc, ENT_QUOTES) ?>"
                                         data-images="<?= htmlspecialchars(json_encode($fullImages), ENT_QUOTES) ?>"
                                         data-tags="<?= htmlspecialchars(json_encode($tags), ENT_QUOTES) ?>"
                                         data-github="<?= htmlspecialchars($projGithub, ENT_QUOTES) ?>"
                                         data-live="<?= htmlspecialchars($projLive, ENT_QUOTES) ?>">
                                        <img src="<?= htmlspecialchars($fullImageUrl) ?>" alt="Captura de <?= htmlspecialchars($projectTitle) ?>" class="slide active" loading="lazy">
                                        <?php if (count($fullImages) > 1): ?>
                                            <span class="photo-count-badge">
                                                <i class="ph-bold ph-images" aria-hidden="true"></i>
                                                <?= count($fullImages) ?> fotos
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="card-image placeholder-image trigger-modal-card"
                                         data-title="<?= htmlspecialchars($projectTitle, ENT_QUOTES) ?>"
                                         data-desc="<?= htmlspecialchars($fullDesc, ENT_QUOTES) ?>"
                                         data-images="[]"
                                         data-tags="<?= htmlspecialchars(json_encode($tags), ENT_QUOTES) ?>"
                                         data-github="<?= htmlspecialchars($projGithub, ENT_QUOTES) ?>"
                                         data-live="<?= htmlspecialchars($projLive, ENT_QUOTES) ?>">
                                        <i class="ph-duotone ph-code-block" aria-hidden="true"></i>
                                    </div>
                                <?php endif; ?>

                                <div class="card-body">
                                    <div class="card-meta-row">
                                        <span class="card-category-pill">
                                            <i class="ph-bold ph-code" aria-hidden="true"></i> Proyecto
                                        </span>
                                    </div>

                                    <h4><?= htmlspecialchars($projectTitle) ?></h4>
                                    <p class="desc-clamp"><?= htmlspecialchars($shortDesc) ?></p>

                                    <?php if (!empty($tags)): ?>
                                        <div class="tech-tags">
                                            <?php
                                            $maxVisibleTags = 5;
                                            $visibleTags    = array_slice($tags, 0, $maxVisibleTags);
                                            $extraTagCount  = count($tags) - count($visibleTags);
                                            foreach ($visibleTags as $tag): ?>
                                                <span class="tech-badge">#<?= htmlspecialchars($tag) ?></span>
                                            <?php endforeach; ?>
                                            <?php if ($extraTagCount > 0): ?>
                                                <span class="tech-badge tech-badge-more">+<?= $extraTagCount ?> más</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <div class="card-footer-actions">
                                        <button type="button"
                                                class="btn-read-more trigger-modal"
                                                data-title="<?= htmlspecialchars($projectTitle, ENT_QUOTES) ?>"
                                                data-desc="<?= htmlspecialchars($fullDesc, ENT_QUOTES) ?>"
                                                data-images="<?= htmlspecialchars(json_encode($fullImages), ENT_QUOTES) ?>"
                                                data-tags="<?= htmlspecialchars(json_encode($tags), ENT_QUOTES) ?>"
                                                data-github="<?= htmlspecialchars($projGithub, ENT_QUOTES) ?>"
                                                data-live="<?= htmlspecialchars($projLive, ENT_QUOTES) ?>">
                                            <i class="ph-bold ph-eye" aria-hidden="true"></i>
                                            Ver detalles
                                        </button>

                                        <?php if ($projGithub !== '' || $projLive !== ''): ?>
                                            <div class="card-links">
                                                <?php if ($projGithub !== ''): ?>
                                                    <a href="<?= htmlspecialchars($projGithub) ?>" target="_blank" rel="noopener noreferrer" class="link-btn">
                                                        <i class="ph-bold ph-github-logo" aria-hidden="true"></i> Código
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($projLive !== ''): ?>
                                                    <a href="<?= htmlspecialchars($projLive) ?>" target="_blank" rel="noopener noreferrer" class="link-btn live">
                                                        <i class="ph-bold ph-globe" aria-hidden="true"></i> Sitio Web
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- SECTION 06: CREDENCIALES -->
                <section id="credenciales" class="portfolio-panel section-block" data-section-name="Credenciales">
                    <div class="section-header reveal-up">
                        <div>
                            <span class="section-eyebrow">06 / Formación</span>
                            <h3 class="block-heading">Certificaciones &amp; Credenciales</h3>
                            <p class="section-subtitle">Cursos, diplomas y acreditaciones que respaldan mi formación profesional.</p>
                        </div>
                    </div>

                    <div class="cert-list">
                        <?php foreach ($certifications as $cIdx => $cert): ?>
                            <?php $certFileUrl = !empty($cert['file_url']) ? getStorageUrl($cert['file_url']) : ''; ?>
                            <article class="cert-card reveal-up" style="--reveal-delay: <?= ($cIdx % 3) * 60 ?>ms;">
                                <div class="cert-card-top">
                                    <div class="cert-badge-icon" aria-hidden="true">
                                        <i class="ph-bold ph-seal-check"></i>
                                    </div>
                                    <div class="cert-info">
                                        <h4><?= htmlspecialchars($cert['name']) ?></h4>
                                        <p class="cert-institution"><?= htmlspecialchars($cert['institution'] ?? '') ?></p>
                                    </div>
                                </div>
                                <div class="cert-card-footer">
                                    <span class="cert-date-pill"><?= htmlspecialchars($cert['issued_date'] ?? '') ?></span>
                                    <?php if ($certFileUrl !== ''): ?>
                                        <a href="<?= htmlspecialchars($certFileUrl) ?>" target="_blank" rel="noopener noreferrer" class="cert-link">
                                            Ver certificado <i class="ph-bold ph-arrow-up-right" aria-hidden="true"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Clean CTA Banner -->
                <section class="cta-banner reveal-scale" aria-label="Llamado a la acción de contacto">
                    <div class="cta-copy">
                        <h3>¿Tienes un proyecto o una oportunidad en mente?</h3>
                        <p>Conversemos y veamos cómo puedo aportar con desarrollo web o soporte TI en tu equipo.</p>
                    </div>
                    <div class="cta-actions">
                        <button type="button" class="btn-primary open-contact-trigger">
                            <i class="ph-bold ph-paper-plane-tilt" aria-hidden="true"></i>
                            Enviar un mensaje
                        </button>
                        <?php if ($cvUrl !== ''): ?>
                            <a href="<?= htmlspecialchars($cvUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-secondary">
                                <i class="ph-bold ph-file-pdf" aria-hidden="true"></i>
                                Ver mi CV
                            </a>
                        <?php endif; ?>
                    </div>
                </section>

                <footer class="site-footer">
                    <div class="footer-content">
                        <p>© <?= date('Y') ?> <?= htmlspecialchars($heroTitle) ?>.</p>
                        <div class="footer-links">
                            <a href="#inicio" class="sidebar-scroll-link">Inicio</a>
                            <a href="#proyectos" class="sidebar-scroll-link">Proyectos</a>
                            <a href="#credenciales" class="sidebar-scroll-link">Credenciales</a>
                            <?php if ($githubUrl !== ''): ?>
                                <a href="<?= htmlspecialchars($githubUrl) ?>" target="_blank" rel="noopener noreferrer">GitHub</a>
                            <?php endif; ?>
                            <?php if ($linkedinUrl !== ''): ?>
                                <a href="<?= htmlspecialchars($linkedinUrl) ?>" target="_blank" rel="noopener noreferrer">LinkedIn</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </footer>

            </div>
        </main>
    </div>

    <!-- Floating Back-to-Top Button -->
    <button type="button" id="back-to-top-btn" class="back-to-top-btn" aria-label="Volver arriba" title="Volver arriba">
        <i class="ph-bold ph-arrow-up"></i>
    </button>

    <!-- Project Details Modal -->
    <div id="project-modal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modal-project-title">
        <div class="modal-dialog">
            <div class="modal-header">
                <span class="modal-title" id="modal-title-display">
                    <i class="ph-bold ph-folder-open" aria-hidden="true"></i> Detalles del proyecto
                </span>
                <button type="button" id="close-modal" class="close-btn" aria-label="Cerrar ventana">
                    <i class="ph-bold ph-x"></i>
                </button>
            </div>
            <div class="modal-body">
                <div id="modal-carousel" class="modal-carousel-container"></div>
                <h3 id="modal-project-title"></h3>
                <div id="modal-project-tags" class="tech-tags" style="margin-bottom: 1.1rem;"></div>
                <div id="modal-project-desc" class="modal-desc-full"></div>
                <div id="modal-project-links" class="card-links" style="margin-top: 1.5rem;"></div>
            </div>
        </div>
    </div>

    <!-- Lightbox Fullscreen Modal (la etiqueta <img> se crea dinámicamente al abrir) -->
    <div id="lightbox-modal" class="modal-overlay lightbox-overlay" role="dialog" aria-modal="true" aria-label="Vista ampliada de imagen">
        <button type="button" id="close-lightbox" class="close-btn lightbox-close-btn" aria-label="Cerrar vista ampliada">
            <i class="ph-bold ph-x"></i> Cerrar
        </button>
        <button type="button" id="lightbox-prev" class="lightbox-btn prev" aria-label="Imagen anterior">
            <i class="ph-bold ph-caret-left"></i>
        </button>
        <div class="lightbox-content" id="lightbox-content"></div>
        <button type="button" id="lightbox-next" class="lightbox-btn next" aria-label="Imagen siguiente">
            <i class="ph-bold ph-caret-right"></i>
        </button>
    </div>

    <!-- Contact Modal -->
    <div id="contact-modal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="contact-modal-heading">
        <div class="modal-dialog contact-modal-box">
            <div class="modal-header">
                <span class="modal-title">
                    <i class="ph-bold ph-hand-waving" aria-hidden="true"></i> ¡Conversemos!
                </span>
                <button type="button" id="close-contact-modal" class="close-btn" aria-label="Cerrar ventana de contacto">
                    <i class="ph-bold ph-x"></i>
                </button>
            </div>
            <div class="modal-body contact-modal-body">
                <h3 id="contact-modal-heading">¿Cómo prefieres contactarme?</h3>
                <p>Elige el canal que te resulte más cómodo y te responderé a la brevedad.</p>

                <div class="contact-options">
                    <?php if ($email !== ''): ?>
                        <a href="mailto:<?= htmlspecialchars($email) ?>" class="btn-contact-option email-option">
                            <div class="contact-option-left">
                                <span class="contact-option-icon"><i class="ph-bold ph-envelope-simple"></i></span>
                                <div>
                                    Correo Electrónico
                                    <span class="contact-option-sub"><?= htmlspecialchars($email) ?></span>
                                </div>
                            </div>
                            <i class="ph-bold ph-arrow-up-right"></i>
                        </a>
                    <?php endif; ?>

                    <?php if ($whatsappUrl !== ''): ?>
                        <a href="<?= htmlspecialchars($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-contact-option whatsapp-option">
                            <div class="contact-option-left">
                                <span class="contact-option-icon"><i class="ph-bold ph-whatsapp-logo"></i></span>
                                <div>
                                    WhatsApp
                                    <span class="contact-option-sub">Respuesta rápida por chat</span>
                                </div>
                            </div>
                            <i class="ph-bold ph-arrow-up-right"></i>
                        </a>
                    <?php endif; ?>

                    <?php if ($linkedinUrl !== ''): ?>
                        <a href="<?= htmlspecialchars($linkedinUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-contact-option linkedin-option">
                            <div class="contact-option-left">
                                <span class="contact-option-icon"><i class="ph-bold ph-linkedin-logo"></i></span>
                                <div>
                                    LinkedIn
                                    <span class="contact-option-sub">Conectemos profesionalmente</span>
                                </div>
                            </div>
                            <i class="ph-bold ph-arrow-up-right"></i>
                        </a>
                    <?php endif; ?>
                </div>

                <?php if ($email !== ''): ?>
                    <div class="copy-email-row">
                        <span id="email-copy-text"><?= htmlspecialchars($email) ?></span>
                        <button type="button" id="copy-email-btn" class="copy-email-btn">Copiar</button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="js/main.js?v=3.3" defer></script>
</body>
</html>
