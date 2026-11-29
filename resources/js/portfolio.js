const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

const themeToggle = document.querySelector('[data-theme-toggle]');
if (themeToggle) {
    const page = document.documentElement;
    const themeColor = document.querySelector('meta[name="theme-color"]');

    function syncTheme() {
        const isDark = page.dataset.theme !== 'light';
        themeToggle.setAttribute('aria-pressed', String(isDark));
        themeToggle.title = isDark
            ? themeToggle.dataset.lightLabel
            : themeToggle.getAttribute('aria-label');
        themeColor?.setAttribute(
            'content',
            getComputedStyle(page).backgroundColor,
        );
    }

    themeToggle.addEventListener('click', () => {
        page.dataset.theme = page.dataset.theme === 'light' ? 'dark' : 'light';
        try {
            localStorage.setItem('softgroup-theme', page.dataset.theme);
        } catch {
            // The theme can still change for the current page.
        }
        syncTheme();
    });

    syncTheme();
    themeToggle.hidden = false;
}

const hero = document.querySelector('.layers-hero');
if (hero) {
    const artwork = hero.querySelector('[data-hero-artwork]');
    const video = artwork.querySelector('video');
    let visible = true;

    function syncArtwork() {
        if (reducedMotion.matches || document.hidden || !visible) {
            video.pause();
            if (reducedMotion.matches) artwork.removeAttribute('data-playing');
            return;
        }

        if (!video.getAttribute('src')) video.src = video.dataset.src;
        video.play().catch(() => artwork.removeAttribute('data-playing'));
    }

    video.addEventListener('playing', () => {
        if (!reducedMotion.matches) artwork.setAttribute('data-playing', '');
    });
    video.addEventListener('error', () =>
        artwork.removeAttribute('data-playing'),
    );
    document.addEventListener('visibilitychange', syncArtwork);
    reducedMotion.addEventListener('change', syncArtwork);
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            syncArtwork();
        }).observe(artwork);
    } else {
        syncArtwork();
    }

    if (
        !reducedMotion.matches &&
        typeof Element.prototype.animate === 'function'
    ) {
        const start = document.timeline.currentTime;
        const animations = [
            ...hero.querySelectorAll('[data-hero-line], [data-hero-lift]'),
        ].map((element, index) => {
            const isHeadline = element.hasAttribute('data-hero-line');
            const animation = element.animate(
                [
                    {
                        opacity: isHeadline ? 1 : 0,
                        transform: isHeadline
                            ? 'translateY(112%)'
                            : 'translateY(13px)',
                    },
                    { opacity: 1, transform: 'none' },
                ],
                {
                    duration: isHeadline ? 680 : 520,
                    delay: 80 + index * 85,
                    easing: 'cubic-bezier(.2,.7,.22,1)',
                    fill: 'backwards',
                },
            );
            if (start !== null) animation.startTime = start;
            return animation;
        });
        reducedMotion.addEventListener('change', ({ matches }) => {
            if (matches) animations.forEach((animation) => animation.cancel());
        });
    }
}

const navigation = document.querySelector('[data-studio-nav]');
if (navigation) {
    const links = [...navigation.querySelectorAll('nav a[href^="#"]')];
    const sections = [...new Set(links.map((link) => link.hash))]
        .map((hash) => document.getElementById(hash.slice(1)))
        .filter(Boolean)
        .reverse();
    const backToTop = document.querySelector('[data-back-to-top]');
    const menu = navigation.querySelector('details');
    let active = '';
    let frame = 0;

    function updateNavigation() {
        frame = 0;
        const maxScroll =
            document.documentElement.scrollHeight - window.innerHeight;
        const current =
            maxScroll > 0 && maxScroll - window.scrollY <= 2
                ? sections[0]
                : sections.find(
                      (section) => section.getBoundingClientRect().top <= 150,
                  );
        if (backToTop) {
            backToTop.hidden = navigation.getBoundingClientRect().bottom > 0;
        }

        if (current && current.id !== active) {
            active = current.id;
            for (const link of links) {
                if (link.hash === `#${active}`) {
                    link.setAttribute('aria-current', 'location');
                } else {
                    link.removeAttribute('aria-current');
                }
            }
        }
    }

    function scheduleNavigation() {
        if (!frame) frame = window.requestAnimationFrame(updateNavigation);
    }

    window.addEventListener('scroll', scheduleNavigation, { passive: true });
    window.addEventListener('resize', scheduleNavigation);
    menu?.querySelectorAll('a[href^="#"]').forEach((link) => {
        link.addEventListener('click', () => {
            menu.open = false;
        });
    });
    menu?.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
    updateNavigation();
}

const projectTabs = document.querySelector('[data-project-tabs]');
if (projectTabs) {
    const tabs = [...projectTabs.querySelectorAll('[role="tab"]')];
    const panels = tabs.map((tab) =>
        document.getElementById(tab.getAttribute('aria-controls')),
    );

    function selectTab(index, updateHash = false) {
        tabs.forEach((tab, tabIndex) => {
            const selected = tabIndex === index;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            panels[tabIndex].hidden = !selected;
        });

        const tab = tabs[index];
        const start = tab.offsetLeft;
        const end = start + tab.offsetWidth;
        if (start < projectTabs.scrollLeft) {
            projectTabs.scrollLeft = start;
        } else if (end > projectTabs.scrollLeft + projectTabs.clientWidth) {
            projectTabs.scrollLeft = end - projectTabs.clientWidth;
        }

        if (updateHash) {
            history.replaceState(history.state, '', '#' + panels[index].id);
        }
    }

    function tabIndexFromHash() {
        return panels.findIndex((panel) => '#' + panel.id === location.hash);
    }

    tabs.forEach((tab, index) => {
        const panel = panels[index];
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', tab.id);
        panel.tabIndex = 0;
        panel.querySelector('h2').hidden = true;
        tab.addEventListener('click', () => selectTab(index, true));
    });

    projectTabs.addEventListener('keydown', (event) => {
        const index = tabs.indexOf(event.target);
        if (index < 0) return;

        const next = {
            ArrowLeft: (index + tabs.length - 1) % tabs.length,
            ArrowRight: (index + 1) % tabs.length,
            Home: 0,
            End: tabs.length - 1,
        }[event.key];
        if (next === undefined) return;

        event.preventDefault();
        selectTab(next, true);
        tabs[next].focus({ preventScroll: true });
    });

    window.addEventListener('hashchange', () => {
        const index = tabIndexFromHash();
        if (index >= 0) selectTab(index);
    });

    projectTabs.hidden = false;
    selectTab(Math.max(0, tabIndexFromHash()));
}

const canTilt = window.matchMedia('(hover: hover) and (pointer: fine)');
for (const card of document.querySelectorAll('[data-depth-card]')) {
    card.addEventListener(
        'pointermove',
        (event) => {
            if (!canTilt.matches || reducedMotion.matches) return;
            const bounds = card.getBoundingClientRect();
            const x = (event.clientX - bounds.left) / bounds.width - 0.5;
            const y = (event.clientY - bounds.top) / bounds.height - 0.5;
            card.style.setProperty('--tilt-x', `${-y * 7}deg`);
            card.style.setProperty('--tilt-y', `${x * 7}deg`);
        },
        { passive: true },
    );
    card.addEventListener('pointerleave', () => {
        card.style.removeProperty('--tilt-x');
        card.style.removeProperty('--tilt-y');
    });
}

document.querySelectorAll('[data-gallery-track]').forEach(setupGallery);

document.querySelectorAll('[data-gallery-preview]').forEach((preview) => {
    if (typeof preview.showModal !== 'function') {
        return;
    }

    const image = preview.querySelector('img');

    preview.parentElement
        .querySelectorAll('[data-gallery-expand]')
        .forEach((link) => {
            link.setAttribute('aria-haspopup', 'dialog');
            link.addEventListener('click', (event) => {
                if (
                    event.defaultPrevented ||
                    event.ctrlKey ||
                    event.metaKey ||
                    event.shiftKey ||
                    event.altKey
                ) {
                    return;
                }

                image.src = link.href;
                image.alt = link.querySelector('img').alt;
                link.focus({ preventScroll: true });
                preview.showModal();
                event.preventDefault();
            });
        });
});

function setupGallery(track) {
    const slides = [...track.querySelectorAll('[data-gallery-slide]')];
    const preview = track.querySelector('[data-gallery-preview]');
    const canObserve = 'IntersectionObserver' in window;
    let index = 0;
    let inView = !canObserve;
    let interval;

    function setSlideActive(slide, active) {
        slide.toggleAttribute('data-active', active);
        if (active) {
            slide.removeAttribute('aria-hidden');
        } else {
            slide.setAttribute('aria-hidden', 'true');
        }
        slide.inert = !active;
    }

    function showSlide(step) {
        setSlideActive(slides[index], false);
        index = (index + step + slides.length) % slides.length;
        setSlideActive(slides[index], true);
    }

    function syncTimer() {
        window.clearInterval(interval);
        if (inView && !preview?.open && !document.hidden) {
            interval = window.setInterval(() => showSlide(1), 3000);
        }
    }

    track.querySelectorAll('[data-gallery-step]').forEach((button) => {
        button.addEventListener('click', () => {
            showSlide(Number(button.dataset.galleryStep));
            syncTimer();
        });
    });
    preview?.addEventListener('toggle', syncTimer);
    document.addEventListener('visibilitychange', syncTimer);
    slides.forEach((slide, slideIndex) =>
        setSlideActive(slide, slideIndex === index),
    );
    track.setAttribute('data-gallery-ready', '');
    track.scrollLeft = 0;
    track.querySelector('[data-gallery-controls]')?.removeAttribute('hidden');

    if (canObserve) {
        new IntersectionObserver(([entry]) => {
            inView = entry.isIntersecting;
            syncTimer();
        }).observe(track);
    } else {
        syncTimer();
    }
}

if ('IntersectionObserver' in window) {
    const reveal = new IntersectionObserver(
        (entries, observer) => {
            for (const entry of entries) {
                if (!entry.isIntersecting) {
                    continue;
                }

                const element = entry.target;
                element.classList.add('revealed');
                if (!reducedMotion.matches) {
                    element.animate(
                        [
                            { opacity: 0, transform: 'translateY(24px)' },
                            { opacity: 1, transform: 'translateY(0)' },
                        ],
                        {
                            duration: 700,
                            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                        },
                    );
                }
                observer.unobserve(element);
            }
        },
        { rootMargin: '-10%' },
    );

    document
        .querySelectorAll('[data-reveal]')
        .forEach((element) => reveal.observe(element));
    document.documentElement.classList.add('motion-enabled');
}

const copy = document.querySelector('[data-copy-email]');
if (copy instanceof HTMLButtonElement && navigator.clipboard?.writeText) {
    copy.hidden = false;
    const originalLabel = copy.textContent;
    let resetTimer;
    copy.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(copy.dataset.copyEmail);
            copy.textContent = copy.dataset.copied;
        } catch {
            copy.textContent = copy.dataset.failed;
        }
        window.clearTimeout(resetTimer);
        resetTimer = window.setTimeout(() => {
            copy.textContent = originalLabel;
        }, 2000);
    });
}
