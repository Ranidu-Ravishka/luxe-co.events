(() => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const revealElements = document.querySelectorAll('.animate-on-scroll');

    if (!reducedMotion && 'IntersectionObserver' in window) {
        document.documentElement.classList.add('motion-ready');
        const observer = new IntersectionObserver((entries, currentObserver) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animated');
                    currentObserver.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -40px 0px', threshold: 0.08 });

        revealElements.forEach((element) => observer.observe(element));
    } else {
        revealElements.forEach((element) => element.classList.add('animated'));
    }

    const selectAuthTab = (tabName) => {
        document.querySelectorAll('.auth-tab').forEach((tab) => {
            const isActive = tab.dataset.tab === tabName;
            tab.classList.toggle('active', isActive);
            tab.setAttribute('aria-selected', String(isActive));
            tab.tabIndex = isActive ? 0 : -1;
        });

        document.querySelectorAll('.form-section').forEach((section) => {
            const isActive = section.id === `${tabName}-section`;
            section.classList.toggle('active', isActive);
            section.hidden = !isActive;
        });
    };

    document.querySelectorAll('.auth-tab').forEach((tab, index, tabs) => {
        tab.addEventListener('click', () => selectAuthTab(tab.dataset.tab));
        tab.addEventListener('keydown', (event) => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            const nextIndex = event.key === 'Home'
                ? 0
                : event.key === 'End'
                    ? tabs.length - 1
                    : (index + (event.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length;
            tabs[nextIndex].focus();
            selectAuthTab(tabs[nextIndex].dataset.tab);
        });
    });

    document.querySelectorAll('.switch-tab[data-tab]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            selectAuthTab(link.dataset.tab);
            document.querySelector(`.auth-tab[data-tab="${link.dataset.tab}"]`)?.focus();
        });
    });

    document.querySelectorAll('.password-toggle').forEach((button) => {
        button.addEventListener('click', () => {
            const input = button.closest('.input-group')?.querySelector('input[type="password"], input[type="text"]');
            if (!input) return;
            const isVisible = input.type === 'text';
            input.type = isVisible ? 'password' : 'text';
            button.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
            button.querySelector('i')?.classList.toggle('fa-eye', isVisible);
            button.querySelector('i')?.classList.toggle('fa-eye-slash', !isVisible);
        });
    });

    document.querySelectorAll('a[href^="#"]:not([href="#"])').forEach((anchor) => {
        anchor.addEventListener('click', (event) => {
            const target = document.querySelector(anchor.getAttribute('href'));
            if (!target) return;
            event.preventDefault();
            target.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'start' });
        });
    });
})();
