(() => {
    document.documentElement.classList.add('js-enabled');

    const header = document.getElementById('site-header');
    const headerBrand = document.getElementById('header-brand');
    const heroLogo = document.getElementById('hero-logo');
    const menuToggle = document.getElementById('menu-toggle');
    const mobileDrawer = document.getElementById('mobile-drawer');
    const navLinks = Array.from(document.querySelectorAll('[data-nav-link]'));
    const sections = Array.from(document.querySelectorAll('main section[id], footer[id]'));

    // Scroll-reveal animations between sections
    const revealTargets = Array.from(
        document.querySelectorAll('.about .container, .events .container, .podcast .container, .site-footer .container')
    );
    revealTargets.forEach((el) => el.classList.add('reveal'));

    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver(
            (entries, observer) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-revealed');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }
        );
        revealTargets.forEach((el) => revealObserver.observe(el));
    } else {
        revealTargets.forEach((el) => el.classList.add('is-revealed'));
    }

    // Header border on scroll
    const updateHeaderScroll = () => {
        if (!header) return;
        header.classList.toggle('is-scrolled', window.scrollY > 12);
    };
    window.addEventListener('scroll', updateHeaderScroll, { passive: true });
    updateHeaderScroll();

    // Show small logo in header only after hero logo leaves viewport
    const setBrandVisible = (visible) => {
        if (!header || !headerBrand) return;
        header.classList.toggle('show-brand', visible);
        if (visible) {
            headerBrand.removeAttribute('tabindex');
            headerBrand.removeAttribute('aria-hidden');
        } else {
            headerBrand.setAttribute('tabindex', '-1');
            headerBrand.setAttribute('aria-hidden', 'true');
        }
    };

    if (heroLogo && 'IntersectionObserver' in window) {
        setBrandVisible(false);
        const logoObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    setBrandVisible(!entry.isIntersecting);
                });
            },
            { threshold: 0.08 }
        );
        logoObserver.observe(heroLogo);
    } else {
        setBrandVisible(true);
    }

    // Active section scrollspy
    if (sections.length && navLinks.length && 'IntersectionObserver' in window) {
        const setActiveLink = (id) => {
            navLinks.forEach((link) => {
                const isActive = link.getAttribute('href') === `#${id}`;
                link.classList.toggle('is-active', isActive);
                if (isActive) {
                    link.setAttribute('aria-current', 'true');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        };

        const sectionObserver = new IntersectionObserver(
            (entries) => {
                const visible = entries
                    .filter((e) => e.isIntersecting)
                    .sort((a, b) => b.intersectionRatio - a.intersectionRatio);
                if (visible.length) {
                    setActiveLink(visible[0].target.id);
                }
            },
            {
                rootMargin: '-25% 0px -55% 0px',
                threshold: [0.1, 0.35, 0.6],
            }
        );

        sections.forEach((section) => sectionObserver.observe(section));
    }

    // Mobile drawer menu
    if (menuToggle && mobileDrawer) {
        const closeMenu = (returnFocus = false) => {
            mobileDrawer.classList.remove('is-open');
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.textContent = 'فهرست';
            if (returnFocus) {
                menuToggle.focus();
            }
        };

        const openMenu = () => {
            mobileDrawer.classList.add('is-open');
            menuToggle.setAttribute('aria-expanded', 'true');
            menuToggle.textContent = 'بستن';
        };

        menuToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = mobileDrawer.classList.contains('is-open');
            if (isOpen) {
                closeMenu(false);
            } else {
                openMenu();
            }
        });

        mobileDrawer.querySelectorAll('a[href^="#"]').forEach((link) => {
            link.addEventListener('click', () => {
                const targetId = link.getAttribute('href').slice(1);
                closeMenu(false);
                const targetEl = document.getElementById(targetId);
                if (targetEl) {
                    const heading = targetEl.querySelector('h1, h2, h3');
                    if (heading) {
                        heading.setAttribute('tabindex', '-1');
                        setTimeout(() => heading.focus({ preventScroll: true }), 180);
                    }
                }
            });
        });

        document.addEventListener('click', (e) => {
            if (
                mobileDrawer.classList.contains('is-open') &&
                !mobileDrawer.contains(e.target) &&
                !menuToggle.contains(e.target)
            ) {
                closeMenu(false);
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && mobileDrawer.classList.contains('is-open')) {
                closeMenu(true);
            }
        });
    }
})();
