(function () {
    'use strict';

    // =========================================================
    // 1. Theme Switcher (Synchronized across Sidebar & Mobile)
    // =========================================================
    const themeButtons = document.querySelectorAll('.theme-toggle-btn');
    const themeIcons = document.querySelectorAll('.theme-icon');

    function updateThemeIcons() {
        const isLight = document.documentElement.getAttribute('data-theme') === 'light';
        themeIcons.forEach(icon => {
            icon.className = (isLight ? 'ph-bold ph-moon' : 'ph-bold ph-sun') + ' theme-icon';
        });
    }
    updateThemeIcons();

    themeButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const next = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', next);
            try { localStorage.setItem('portfolio_theme', next); } catch (e) {}
            updateThemeIcons();
        });
    });

    // =========================================================
    // 2. Sidebar Drawer (Mobile/Tablet) & Smooth Scroll-Spy
    // =========================================================
    const sidebar = document.getElementById('app-sidebar');
    const sidebarBackdrop = document.getElementById('sidebar-backdrop');
    const sidebarOpenBtn = document.getElementById('sidebar-open-btn');
    const sidebarCloseBtn = document.getElementById('sidebar-close-btn');
    const mobileSectionPill = document.getElementById('mobile-section-pill');
    const topProgressBar = document.getElementById('top-progress-bar');
    const sidebarProgressFill = document.getElementById('sidebar-progress-fill');
    const sidebarProgressPct = document.getElementById('sidebar-progress-pct');
    const backToTopBtn = document.getElementById('back-to-top-btn');

    const modal = document.getElementById('project-modal');
    const lightbox = document.getElementById('lightbox-modal');
    const contactModal = document.getElementById('contact-modal');

    function syncBodyScrollLock() {
        const anyOpen = (modal && modal.classList.contains('active')) ||
                        (lightbox && lightbox.classList.contains('active')) ||
                        (contactModal && contactModal.classList.contains('active')) ||
                        (sidebar && sidebar.classList.contains('open'));
        document.body.classList.toggle('modal-open', Boolean(anyOpen));
    }

    function setSidebarOpen(open) {
        if (!sidebar || !sidebarBackdrop) return;
        sidebar.classList.toggle('open', open);
        sidebarBackdrop.classList.toggle('open', open);
        sidebarBackdrop.setAttribute('aria-hidden', String(!open));
        if (sidebarOpenBtn) sidebarOpenBtn.setAttribute('aria-expanded', String(open));
        syncBodyScrollLock();
    }

    if (sidebarOpenBtn) sidebarOpenBtn.addEventListener('click', () => setSidebarOpen(true));
    if (sidebarCloseBtn) sidebarCloseBtn.addEventListener('click', () => setSidebarOpen(false));
    if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', () => setSidebarOpen(false));

    // Smooth scroll links
    document.querySelectorAll('.sidebar-scroll-link').forEach(link => {
        link.addEventListener('click', (e) => {
            const href = link.getAttribute('href') || '';
            if (href.startsWith('#')) {
                const target = document.querySelector(href);
                if (target) {
                    e.preventDefault();
                    setSidebarOpen(false);
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    try { history.replaceState(null, '', href); } catch (err) {}
                }
            }
        });
    });

    // Scroll-Spy + Reading Progress + Back-to-Top
    const trackedSections = Array.from(document.querySelectorAll('section[data-section-name]'));
    const sidebarNavLinks = document.querySelectorAll('.sidebar-nav-btn[data-section]');

    function updateActiveSection(activeId) {
        sidebarNavLinks.forEach(link => {
            const isMatch = link.getAttribute('data-section') === activeId;
            link.classList.toggle('active', isMatch);
            if (isMatch) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });
        const secEl = document.getElementById(activeId);
        if (mobileSectionPill && secEl) {
            mobileSectionPill.textContent = secEl.getAttribute('data-section-name') || 'Inicio';
        }
    }

    function onScrollUpdate() {
        const scrollTop = window.scrollY || document.documentElement.scrollTop;
        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
        const pct = docHeight > 0 ? Math.min(100, Math.max(0, Math.round((scrollTop / docHeight) * 100))) : 0;

        if (topProgressBar) topProgressBar.style.width = pct + '%';
        if (sidebarProgressFill) sidebarProgressFill.style.width = pct + '%';
        if (sidebarProgressPct) sidebarProgressPct.textContent = pct + '%';
        if (backToTopBtn) backToTopBtn.classList.toggle('visible', scrollTop > 420);

        let currentId = trackedSections[0] ? trackedSections[0].id : 'inicio';
        const marker = scrollTop + window.innerHeight * 0.32;
        for (let i = 0; i < trackedSections.length; i++) {
            const sec = trackedSections[i];
            if (sec.offsetTop <= marker) {
                currentId = sec.id;
            }
        }
        if (docHeight > 0 && scrollTop >= docHeight - 40 && trackedSections.length) {
            currentId = trackedSections[trackedSections.length - 1].id;
        }
        updateActiveSection(currentId);
    }

    window.addEventListener('scroll', onScrollUpdate, { passive: true });
    window.addEventListener('resize', onScrollUpdate, { passive: true });
    onScrollUpdate();

    if (backToTopBtn) {
        backToTopBtn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // =========================================================
    // 3. Restrained Scroll-Reveal Animations
    // =========================================================
    const revealEls = document.querySelectorAll('.reveal, .reveal-up, .reveal-left, .reveal-right, .reveal-scale');
    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

        revealEls.forEach(el => revealObserver.observe(el));
    } else {
        revealEls.forEach(el => el.classList.add('visible'));
    }

    // =========================================================
    // 4. Easter Egg: Spider-Sense (Lazy-loads 2.26 MB GIF on click)
    // =========================================================
    const spideyBtn = document.getElementById('spidey-btn');
    if (spideyBtn) {
        spideyBtn.addEventListener('click', function (e) {
            e.preventDefault();
            const overlay = document.getElementById('spider-sense-overlay');
            const hangingSpidey = document.getElementById('hanging-spidey');

            if (hangingSpidey && !hangingSpidey.getAttribute('src') && hangingSpidey.dataset.src) {
                hangingSpidey.src = hangingSpidey.dataset.src;
            }

            if (overlay) overlay.classList.add('active');
            document.body.classList.add('shake-screen');
            if (hangingSpidey) hangingSpidey.classList.add('drop');

            setTimeout(() => {
                if (overlay) overlay.classList.remove('active');
                document.body.classList.remove('shake-screen');
            }, 480);
            setTimeout(() => {
                if (hangingSpidey) hangingSpidey.classList.remove('drop');
            }, 5500);
        });
    }

    // =========================================================
    // 5. Project Details Modal & Lightbox
    // =========================================================
    const btnClose = document.getElementById('close-modal');
    const modalCarousel = document.getElementById('modal-carousel');
    const modalLinksContainer = document.getElementById('modal-project-links');

    const lightboxImg = document.getElementById('lightbox-image');
    const btnCloseLightbox = document.getElementById('close-lightbox');
    const btnLightboxPrev = document.getElementById('lightbox-prev');
    const btnLightboxNext = document.getElementById('lightbox-next');

    let currentSlide = 0;
    let lightboxIndex = 0;
    let lightboxImages = [];

    function isSafeHttpUrl(url) {
        try {
            const parsed = new URL(url, window.location.origin);
            return parsed.protocol === 'http:' || parsed.protocol === 'https:';
        } catch (e) {
            return false;
        }
    }

    function showSlide(index) {
        const slides = modalCarousel.querySelectorAll('.carousel-slide-wrapper');
        const indicators = modalCarousel.querySelectorAll('.carousel-indicator');
        if (slides.length === 0) return;

        if (index >= slides.length) currentSlide = 0;
        else if (index < 0) currentSlide = slides.length - 1;
        else currentSlide = index;

        slides.forEach((slide, i) => {
            slide.style.display = i === currentSlide ? 'flex' : 'none';
        });
        indicators.forEach((indicator, i) => {
            indicator.classList.toggle('active', i === currentSlide);
        });
    }

    function showLightboxImage(index) {
        if (lightboxImages.length === 0) return;
        if (index >= lightboxImages.length) lightboxIndex = 0;
        else if (index < 0) lightboxIndex = lightboxImages.length - 1;
        else lightboxIndex = index;

        lightboxImg.src = lightboxImages[lightboxIndex];
        showSlide(lightboxIndex);
    }

    function openLightbox(index, images) {
        lightboxImages = images;
        showLightboxImage(index);
        lightbox.classList.add('active');
        syncBodyScrollLock();

        const showArrows = images.length > 1 ? 'inline-flex' : 'none';
        btnLightboxPrev.style.display = showArrows;
        btnLightboxNext.style.display = showArrows;
    }

    function openProjectModal(trigger) {
        const title = trigger.getAttribute('data-title') || '';
        const desc = trigger.getAttribute('data-desc') || '';
        const github = trigger.getAttribute('data-github') || '';
        const live = trigger.getAttribute('data-live') || '';
        const imagesData = trigger.getAttribute('data-images') || '[]';
        const tagsData = trigger.getAttribute('data-tags') || '[]';

        document.getElementById('modal-project-title').textContent = title;
        document.getElementById('modal-project-desc').textContent = desc;

        const modalTagsEl = document.getElementById('modal-project-tags');
        if (modalTagsEl) {
            modalTagsEl.innerHTML = '';
            let tags = [];
            try { tags = JSON.parse(tagsData) || []; } catch (e) { tags = []; }
            tags.forEach(t => {
                const span = document.createElement('span');
                span.className = 'tech-badge';
                span.textContent = '#' + t;
                modalTagsEl.appendChild(span);
            });
            modalTagsEl.style.display = tags.length ? 'flex' : 'none';
        }

        let images = [];
        try { images = JSON.parse(imagesData) || []; } catch (e) { images = []; }

        modalCarousel.innerHTML = '';
        if (images.length > 0) {
            modalCarousel.classList.add('active');

            images.forEach((imgUrl, idx) => {
                const slide = document.createElement('div');
                slide.className = 'carousel-slide-wrapper';
                slide.style.display = idx === 0 ? 'flex' : 'none';

                const img = document.createElement('img');
                img.src = imgUrl;
                img.alt = title + ' — captura ' + (idx + 1);
                img.className = 'carousel-image';
                img.title = 'Haz clic para ampliar';
                img.addEventListener('click', () => openLightbox(idx, images));

                slide.appendChild(img);
                modalCarousel.appendChild(slide);
            });

            if (images.length > 1) {
                const prevBtn = document.createElement('button');
                prevBtn.type = 'button';
                prevBtn.className = 'carousel-btn prev';
                prevBtn.setAttribute('aria-label', 'Imagen anterior');
                prevBtn.innerHTML = '<i class="ph-bold ph-caret-left"></i>';
                prevBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    showSlide(currentSlide - 1);
                });

                const nextBtn = document.createElement('button');
                nextBtn.type = 'button';
                nextBtn.className = 'carousel-btn next';
                nextBtn.setAttribute('aria-label', 'Siguiente imagen');
                nextBtn.innerHTML = '<i class="ph-bold ph-caret-right"></i>';
                nextBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    showSlide(currentSlide + 1);
                });

                const indicatorsContainer = document.createElement('div');
                indicatorsContainer.className = 'carousel-indicators';
                images.forEach((_, idx) => {
                    const indicator = document.createElement('button');
                    indicator.type = 'button';
                    indicator.setAttribute('aria-label', 'Ir a imagen ' + (idx + 1));
                    indicator.className = 'carousel-indicator' + (idx === 0 ? ' active' : '');
                    indicator.addEventListener('click', (e) => {
                        e.stopPropagation();
                        showSlide(idx);
                    });
                    indicatorsContainer.appendChild(indicator);
                });

                modalCarousel.appendChild(prevBtn);
                modalCarousel.appendChild(nextBtn);
                modalCarousel.appendChild(indicatorsContainer);
            }
            currentSlide = 0;
        } else {
            modalCarousel.classList.remove('active');
        }

        modalLinksContainer.innerHTML = '';
        let hasLinks = false;
        if (github && isSafeHttpUrl(github)) {
            const a = document.createElement('a');
            a.href = github;
            a.target = '_blank';
            a.rel = 'noopener noreferrer';
            a.innerHTML = '<i class="ph-bold ph-github-logo"></i> Ver código';
            modalLinksContainer.appendChild(a);
            hasLinks = true;
        }
        if (live && isSafeHttpUrl(live)) {
            const a = document.createElement('a');
            a.href = live;
            a.target = '_blank';
            a.rel = 'noopener noreferrer';
            a.className = 'live';
            a.innerHTML = '<i class="ph-bold ph-globe"></i> Visitar sitio';
            modalLinksContainer.appendChild(a);
            hasLinks = true;
        }
        modalLinksContainer.style.display = hasLinks ? 'flex' : 'none';

        modal.classList.add('active');
        syncBodyScrollLock();
    }

    document.querySelectorAll('.trigger-modal, .trigger-modal-card').forEach(el => {
        el.addEventListener('click', () => openProjectModal(el));
    });

    const closeModal = () => { modal.classList.remove('active'); syncBodyScrollLock(); };
    const closeLightbox = () => { lightbox.classList.remove('active'); syncBodyScrollLock(); };

    if (btnClose) btnClose.addEventListener('click', closeModal);
    if (modal) modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });

    if (btnCloseLightbox) btnCloseLightbox.addEventListener('click', closeLightbox);
    if (btnLightboxPrev) btnLightboxPrev.addEventListener('click', (e) => { e.stopPropagation(); showLightboxImage(lightboxIndex - 1); });
    if (btnLightboxNext) btnLightboxNext.addEventListener('click', (e) => { e.stopPropagation(); showLightboxImage(lightboxIndex + 1); });
    if (lightbox) {
        lightbox.addEventListener('click', (e) => {
            if (e.target === lightbox || e.target.classList.contains('lightbox-content')) closeLightbox();
        });
    }

    // =========================================================
    // 6. Contact Modal & Copy Email
    // =========================================================
    const contactBtn = document.getElementById('contact-btn');
    const closeContactBtn = document.getElementById('close-contact-modal');
    const closeContact = () => { contactModal.classList.remove('active'); syncBodyScrollLock(); };

    function openContact(e) {
        if (e) e.preventDefault();
        setSidebarOpen(false);
        contactModal.classList.add('active');
        syncBodyScrollLock();
    }

    if (contactBtn) contactBtn.addEventListener('click', openContact);
    document.querySelectorAll('.open-contact-trigger').forEach(btn => btn.addEventListener('click', openContact));
    if (closeContactBtn) closeContactBtn.addEventListener('click', closeContact);
    if (contactModal) contactModal.addEventListener('click', (e) => { if (e.target === contactModal) closeContact(); });

    const copyEmailBtn = document.getElementById('copy-email-btn');
    const emailCopyText = document.getElementById('email-copy-text');
    if (copyEmailBtn && emailCopyText && navigator.clipboard) {
        copyEmailBtn.addEventListener('click', () => {
            navigator.clipboard.writeText(emailCopyText.textContent.trim()).then(() => {
                copyEmailBtn.textContent = '¡Copiado!';
                setTimeout(() => { copyEmailBtn.textContent = 'Copiar'; }, 2000);
            });
        });
    }

    // =========================================================
    // 7. Projects Horizontal Carousel Controls
    // =========================================================
    const projectsContainer = document.getElementById('projects-container');
    const prevProjBtn = document.getElementById('prev-project-btn');
    const nextProjBtn = document.getElementById('next-project-btn');

    if (projectsContainer && prevProjBtn && nextProjBtn) {
        const scrollStep = () => {
            const firstCard = projectsContainer.querySelector('.project-card');
            return firstCard ? firstCard.offsetWidth + 24 : 360;
        };
        prevProjBtn.addEventListener('click', () => {
            projectsContainer.scrollBy({ left: -scrollStep(), behavior: 'smooth' });
        });
        nextProjBtn.addEventListener('click', () => {
            projectsContainer.scrollBy({ left: scrollStep(), behavior: 'smooth' });
        });
    }

    // =========================================================
    // 8. Auto Card Slideshow
    // =========================================================
    document.querySelectorAll('.card-slideshow').forEach(slideshow => {
        const slides = slideshow.querySelectorAll('img.slide');
        if (slides.length <= 1) return;
        let currentIdx = 0;
        setInterval(() => {
            if (document.hidden) return;
            slides[currentIdx].classList.remove('active');
            currentIdx = (currentIdx + 1) % slides.length;
            slides[currentIdx].classList.add('active');
        }, 4500);
    });

    // =========================================================
    // 9. Keyboard Shortcuts (Escape, Arrows)
    // =========================================================
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (lightbox && lightbox.classList.contains('active')) closeLightbox();
            else if (modal && modal.classList.contains('active')) closeModal();
            else if (contactModal && contactModal.classList.contains('active')) closeContact();
            else if (sidebar && sidebar.classList.contains('open')) setSidebarOpen(false);
        } else if (e.key === 'ArrowLeft') {
            if (lightbox && lightbox.classList.contains('active')) showLightboxImage(lightboxIndex - 1);
            else if (modal && modal.classList.contains('active')) showSlide(currentSlide - 1);
        } else if (e.key === 'ArrowRight') {
            if (lightbox && lightbox.classList.contains('active')) showLightboxImage(lightboxIndex + 1);
            else if (modal && modal.classList.contains('active')) showSlide(currentSlide + 1);
        }
    });

    // =========================================================
    // 10. Efficient Session Keep-Alive Poller (only when visible)
    // =========================================================
    const TRACKER_INTERVAL_MS = 45000;
    let lastPingAt = Date.now();

    function pingTracker() {
        if (document.hidden) return;
        lastPingAt = Date.now();

        let projectBasePath = '';
        const path = window.location.pathname;
        if (path.includes('/index.php')) {
            projectBasePath = path.substring(0, path.indexOf('/index.php'));
        } else {
            projectBasePath = path.endsWith('/') ? path.slice(0, -1) : path;
        }

        const apiUrl = projectBasePath + '/api/tracker_status.php';
        fetch(apiUrl, { cache: 'no-store' }).catch(() => {});
    }

    setInterval(pingTracker, TRACKER_INTERVAL_MS);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && (Date.now() - lastPingAt) >= TRACKER_INTERVAL_MS) {
            pingTracker();
        }
    });
})();
