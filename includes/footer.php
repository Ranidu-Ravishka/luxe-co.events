    </main>
    <footer class="site-footer">
        <div class="container site-footer__inner">
            <div class="site-footer__brand">
                <a href="<?= htmlspecialchars(site_url('pages/index.php'), ENT_QUOTES, 'UTF-8'); ?>" aria-label="Luxe & Co. Events home">
                    <img src="<?= htmlspecialchars(site_url('assets/images/logo.png'), ENT_QUOTES, 'UTF-8'); ?>" alt="" width="54" height="54" loading="lazy">
                    <span>Luxe &amp; Co. Events</span>
                </a>
                <p>Thoughtful planning for celebrations that feel entirely your own.</p>
            </div>
            <nav class="site-footer__nav" aria-label="Footer navigation">
                <a href="<?= htmlspecialchars(site_url('pages/index.php'), ENT_QUOTES, 'UTF-8'); ?>">Home</a>
                <a href="<?= htmlspecialchars(site_url('pages/services.php'), ENT_QUOTES, 'UTF-8'); ?>">Services</a>
                <a href="<?= htmlspecialchars(site_url('pages/index.php#gallery'), ENT_QUOTES, 'UTF-8'); ?>">Gallery</a>
                <a href="<?= htmlspecialchars(site_url('pages/index.php#testimonials'), ENT_QUOTES, 'UTF-8'); ?>">Testimonials</a>
            </nav>
            <a class="site-footer__cta" href="<?= htmlspecialchars(site_url('pages/index.php#services'), ENT_QUOTES, 'UTF-8'); ?>">Begin your journey <span aria-hidden="true">↗</span></a>
        </div>
        <div class="container site-footer__bottom">
            <span>&copy; <?= date('Y'); ?> Luxe &amp; Co. Events</span>
            <span>Made for meaningful moments</span>
        </div>
    </footer>
    <script>
        (() => {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            if (!token) return;

            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') return;
                if (!form.elements.namedItem('csrf_token')) {
                    const field = document.createElement('input');
                    field.type = 'hidden';
                    field.name = 'csrf_token';
                    field.value = token;
                    form.append(field);
                }
            }, true);

            const originalFetch = window.fetch.bind(window);
            window.fetch = (input, init = {}) => {
                const method = (init.method || (input instanceof Request ? input.method : 'GET')).toUpperCase();
                if (method === 'GET' || method === 'HEAD') return originalFetch(input, init);
                const headers = new Headers(init.headers || (input instanceof Request ? input.headers : undefined));
                headers.set('X-CSRF-Token', token);
                return originalFetch(input, { ...init, headers });
            };
        })();
    </script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"
            integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4="
            crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz"
            crossorigin="anonymous" defer></script>
    <script src="<?= htmlspecialchars(site_url('assets/js/main.js'), ENT_QUOTES, 'UTF-8'); ?>" defer></script>
</body>
</html>
