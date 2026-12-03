<?php
// admin/partials/footer.php
?>
    <script>
        (function() {
            const btn = document.getElementById('theme-toggle');
            const icon = document.getElementById('theme-icon');
            const sync = () => {
                const isLight = document.documentElement.getAttribute('data-theme') === 'light';
                if (icon) icon.className = isLight ? 'ph-bold ph-moon' : 'ph-bold ph-sun';
            };
            sync();
            if (btn) {
                btn.addEventListener('click', () => {
                    const next = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
                    document.documentElement.setAttribute('data-theme', next);
                    try { localStorage.setItem('portfolio_theme', next); } catch (e) {}
                    sync();
                });
            }
        })();
    </script>
</body>
</html>
