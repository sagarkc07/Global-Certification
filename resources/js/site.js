// Public website interactions. Vanilla JS, no dependencies. Every feature degrades to plain HTML.

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const isDesktop = () => window.matchMedia('(min-width: 1024px)').matches;

function onReady(callback) {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', callback, { once: true });
    } else {
        callback();
    }
}

function initReveal() {
    document.querySelectorAll('[data-stagger]').forEach((group) => {
        const step = Number(group.dataset.stagger) || 80;
        group.querySelectorAll(':scope > [data-reveal]').forEach((child, index) => {
            child.dataset.revealDelay ??= String(index * step);
        });
    });

    const elements = document.querySelectorAll('[data-reveal]');

    // Reveals only run on large screens (see site.css); phones show content immediately.
    if (prefersReducedMotion || !isDesktop() || !('IntersectionObserver' in window)) {
        elements.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.1 },
    );

    elements.forEach((el) => {
        if (el.dataset.revealDelay) {
            el.style.setProperty('--reveal-delay', `${el.dataset.revealDelay}ms`);
        }
        observer.observe(el);
    });
}

function initScrollEffects() {
    const nav = document.querySelector('[data-nav]');
    let ticking = false;

    const update = () => {
        nav?.classList.toggle('is-scrolled', window.scrollY > 8);
        ticking = false;
    };

    window.addEventListener(
        'scroll',
        () => {
            if (!ticking) {
                requestAnimationFrame(update);
                ticking = true;
            }
        },
        { passive: true },
    );

    update();
}

function initMobileMenu() {
    const toggle = document.querySelector('[data-menu-toggle]');
    const menu = document.querySelector('[data-menu]');

    if (!toggle || !menu) {
        return;
    }

    const setOpen = (open) => {
        toggle.setAttribute('aria-expanded', String(open));
        menu.hidden = !open;
        document.documentElement.classList.toggle('overflow-hidden', open);
    };

    toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    menu.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setOpen(false)));
    window.addEventListener('pageshow', (event) => event.persisted && setOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });

    window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => {
        if (event.matches) {
            setOpen(false);
        }
    });
}

function initDropdowns() {
    const dropdowns = [...document.querySelectorAll('[data-dropdown]')];

    const close = (except) => {
        dropdowns.forEach((dropdown) => {
            if (dropdown !== except) {
                dropdown.classList.remove('is-open');
                dropdown.querySelector('[data-dropdown-trigger]')?.setAttribute('aria-expanded', 'false');
            }
        });
    };

    dropdowns.forEach((dropdown) => {
        const trigger = dropdown.querySelector('[data-dropdown-trigger]');

        trigger?.addEventListener('click', (event) => {
            // With a mouse the panel opens on hover, so a click on a link trigger navigates.
            if (trigger.matches('a[href]') && window.matchMedia('(hover: hover)').matches) {
                return;
            }
            event.preventDefault();
            const open = !dropdown.classList.contains('is-open');
            close(dropdown);
            dropdown.classList.toggle('is-open', open);
            trigger.setAttribute('aria-expanded', String(open));
        });

        dropdown.addEventListener('mouseleave', () => {
            if (window.matchMedia('(hover: hover)').matches) {
                close();
            }
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-dropdown]')) {
            close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });

    window.addEventListener('pageshow', (event) => event.persisted && close());
}

function initCarousels() {
    document.querySelectorAll('[data-carousel]').forEach((carousel) => {
        const slides = [...carousel.querySelectorAll('[data-slide]')];
        const dots = [...carousel.querySelectorAll('[data-slide-to]')];
        const toggle = carousel.querySelector('[data-carousel-toggle]');
        const interval = Number(carousel.dataset.interval) || 7000;
        let index = Math.max(0, slides.findIndex((slide) => slide.classList.contains('is-active')));
        let timer = null;
        let paused = prefersReducedMotion;
        let userPaused = prefersReducedMotion;

        if (slides.length < 2) {
            return;
        }

        carousel.style.setProperty('--hero-interval', `${interval}ms`);

        const show = (next) => {
            index = (next + slides.length) % slides.length;
            slides.forEach((slide, i) => {
                const active = i === index;
                slide.classList.toggle('is-active', active);
                slide.setAttribute('aria-hidden', String(!active));
                slide.inert = !active;
            });
            dots.forEach((dot) => dot.setAttribute('aria-current', String(Number(dot.dataset.slideTo) === index)));
            schedule();
        };

        const schedule = () => {
            clearTimeout(timer);
            if (!paused) {
                timer = setTimeout(() => show(index + 1), interval);
            }
        };

        const setPaused = (value) => {
            paused = value;
            carousel.classList.toggle('is-paused', paused);
            schedule();
        };

        dots.forEach((dot) => dot.addEventListener('click', () => show(Number(dot.dataset.slideTo))));
        carousel.querySelector('[data-slide-prev]')?.addEventListener('click', () => show(index - 1));
        carousel.querySelector('[data-slide-next]')?.addEventListener('click', () => show(index + 1));

        toggle?.addEventListener('click', () => {
            userPaused = !userPaused;
            toggle.setAttribute('aria-pressed', String(userPaused));
            setPaused(userPaused);
        });

        carousel.addEventListener('mouseenter', () => setPaused(true));
        carousel.addEventListener('mouseleave', () => setPaused(userPaused));
        carousel.addEventListener('focusin', () => setPaused(true));
        carousel.addEventListener('focusout', () => setPaused(userPaused));

        document.addEventListener('visibilitychange', () => setPaused(document.hidden || userPaused));

        let startX = null;
        carousel.addEventListener('touchstart', (event) => (startX = event.touches[0].clientX), { passive: true });
        carousel.addEventListener(
            'touchend',
            (event) => {
                if (startX === null) {
                    return;
                }
                const delta = event.changedTouches[0].clientX - startX;
                if (Math.abs(delta) > 50) {
                    show(index + (delta < 0 ? 1 : -1));
                }
                startX = null;
            },
            { passive: true },
        );

        carousel.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowRight') {
                show(index + 1);
            } else if (event.key === 'ArrowLeft') {
                show(index - 1);
            }
        });

        carousel.classList.toggle('is-paused', paused);
        show(index);
    });
}

function initTabs() {
    document.querySelectorAll('[data-tabs]').forEach((tabs) => {
        const buttons = [...tabs.querySelectorAll('[role="tab"]')];
        const panels = [...tabs.querySelectorAll('[data-tab-panel]')];
        const thumb = tabs.querySelector('[data-tab-thumb]');

        const moveThumb = (button) => {
            if (thumb && button) {
                thumb.style.width = `${button.offsetWidth}px`;
                thumb.style.transform = `translateX(${button.offsetLeft - 4}px)`;
            }
        };

        const select = (button, focus = false) => {
            buttons.forEach((b) => {
                const active = b === button;
                b.setAttribute('aria-selected', String(active));
                b.tabIndex = active ? 0 : -1;
            });
            panels.forEach((panel) => panel.classList.toggle('is-active', panel.id === button.getAttribute('aria-controls')));
            moveThumb(button);
            if (focus) {
                button.focus();
            }
        };

        buttons.forEach((button, i) => {
            button.addEventListener('click', () => select(button));
            button.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
                    event.preventDefault();
                    const next = buttons[(i + (event.key === 'ArrowRight' ? 1 : -1) + buttons.length) % buttons.length];
                    select(next, true);
                }
            });
        });

        const initial = buttons.find((b) => b.getAttribute('aria-selected') === 'true') ?? buttons[0];
        if (initial) {
            select(initial);
            window.addEventListener('resize', () => moveThumb(buttons.find((b) => b.getAttribute('aria-selected') === 'true')));
        }
    });
}

function initDialogs() {
    document.querySelectorAll('[data-dialog-open]').forEach((opener) => {
        const dialog = document.getElementById(opener.dataset.dialogOpen);

        if (!dialog || typeof dialog.showModal !== 'function') {
            return;
        }

        opener.addEventListener('click', (event) => {
            event.preventDefault();
            dialog.showModal();
            dialog.querySelector('input:not([type="hidden"]), textarea')?.focus();
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });

        dialog.querySelectorAll('[data-dialog-close]').forEach((button) => button.addEventListener('click', () => dialog.close()));
    });

    // Re-open a dialog after a failed submission so the visitor sees the errors.
    document.querySelector('dialog[data-open-on-load]')?.showModal?.();
}

// The festival effects are a separate file, downloaded only while a greeting is live.
function initFestiveGreeting() {
    const root = document.querySelector('[data-festive]');

    if (root) {
        import('./festive.js').then(({ default: festive }) => festive(root));
    }
}

function initScrollers() {
    document.querySelectorAll('[data-scroller]').forEach((wrapper) => {
        const track = wrapper.querySelector('[data-scroller-track]');
        const prev = wrapper.querySelector('[data-scroller-prev]');
        const next = wrapper.querySelector('[data-scroller-next]');

        if (!track) {
            return;
        }

        const step = () => track.clientWidth * 0.85;
        prev?.addEventListener('click', () => track.scrollBy({ left: -step(), behavior: prefersReducedMotion ? 'auto' : 'smooth' }));
        next?.addEventListener('click', () => track.scrollBy({ left: step(), behavior: prefersReducedMotion ? 'auto' : 'smooth' }));

        const update = () => {
            if (prev) prev.disabled = track.scrollLeft < 4;
            if (next) next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
        };

        track.addEventListener('scroll', update, { passive: true });
        update();
    });
}

// Before a request is sent, show the visitor what they typed (mainly email and phone) so a typo
// doesn't leave us unable to reply. Incomplete forms skip this and go to the server, which
// returns the usual messages next to each field.
function initConfirmDetails() {
    document.querySelectorAll('form[data-confirm-details]').forEach((form) => {
        const dialog = form.querySelector('dialog[data-confirm-dialog]');

        if (!dialog || typeof dialog.showModal !== 'function') {
            return;
        }

        const values = [...dialog.querySelectorAll('[data-confirm-value]')];
        let submitter = null;

        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true' || !form.checkValidity()) {
                return;
            }

            // Registered before the submit-once handler, so the button isn't disabled while confirming.
            event.preventDefault();
            event.stopImmediatePropagation();
            submitter = event.submitter;

            values.forEach((el) => {
                const value = form.elements.namedItem(el.dataset.confirmValue)?.value?.trim() ?? '';
                el.textContent = value || dialog.dataset.emptyText;
                el.classList.toggle('text-mute', value === '');
            });

            dialog.showModal();
            dialog.querySelector('[data-confirm-send]')?.focus();
        });

        dialog.querySelector('[data-confirm-edit]')?.addEventListener('click', () => {
            dialog.close();
            form.elements.namedItem('email')?.focus?.();
        });

        dialog.querySelector('[data-confirm-send]')?.addEventListener('click', () => {
            form.dataset.confirmed = 'true';
            dialog.close();
            form.requestSubmit(submitter && form.contains(submitter) ? submitter : undefined);
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });
}

function initForms() {
    initConfirmDetails();

    document.querySelectorAll('form[data-submit-once]').forEach((form) => {
        form.addEventListener('submit', () => {
            form.dataset.submitted = 'true';
            form.querySelectorAll('button[type="submit"]').forEach((button) => {
                button.disabled = true;
                button.dataset.originalText = button.textContent;
                button.textContent = button.dataset.loadingText || 'Sending…';
            });
        });
    });

    // Back/Forward can restore this page exactly as it was left: a sent form would show a disabled
    // "Sending…" button, and its one-time token is already used. Load a fresh copy instead.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted && document.querySelector('form[data-submitted]')) {
            window.location.reload();
        }
    });

    // Scroll to the first field with an error after a failed submission.
    const firstError = document.querySelector('[aria-invalid="true"]');
    if (firstError && !firstError.closest('dialog')) {
        firstError.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'center' });
        firstError.focus({ preventScroll: true });
    }
}

// Product filters work as a plain GET form. On desktop they apply as soon as an option changes;
// on phones the visitor picks several options in the sheet and taps "Show results" once.
function initAutoSubmit() {
    document.querySelectorAll('form[data-auto-submit]').forEach((form) => {
        form.addEventListener('change', (event) => {
            if (isDesktop() && event.target.matches('input[type="checkbox"], input[type="radio"], select')) {
                form.requestSubmit();
            }
        });
    });

    // Controls placed outside their form (via the form="" attribute) don't bubble to it.
    document.querySelectorAll('[data-submit-on-change]').forEach((control) => {
        control.addEventListener('change', () => control.form?.requestSubmit());
    });

    document.querySelectorAll('[data-submit-fallback]').forEach((el) => el.classList.add('sr-only'));

    // A page restored by Back keeps options ticked just before leaving; show the ones its results match.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            document.querySelectorAll('form[data-auto-submit]').forEach((form) => form.reset());
        }
    });
}

function initGallery() {
    document.querySelectorAll('[data-gallery]').forEach((gallery) => {
        const main = gallery.querySelector('[data-gallery-main]');
        const thumbs = gallery.querySelectorAll('[data-gallery-thumb]');

        thumbs.forEach((thumb) => {
            thumb.addEventListener('click', () => {
                if (main.src.endsWith(thumb.dataset.galleryThumb)) {
                    return;
                }
                main.animate?.([{ opacity: 0.2, transform: 'scale(1.02)' }, { opacity: 1, transform: 'none' }], { duration: prefersReducedMotion ? 0 : 450, easing: 'cubic-bezier(0.16, 1, 0.3, 1)' });
                main.src = thumb.dataset.galleryThumb;
                thumbs.forEach((t) => t.setAttribute('aria-current', String(t === thumb)));
            });
        });
    });
}

// Gallery strip: repeats the photos so it loops endlessly, drifts slowly, and tilts each card
// by its distance from the centre (edges lean in and grow, like looking around a curved wall).
function initGallery3d() {
    document.querySelectorAll('[data-gallery3d]').forEach((gallery) => {
        const track = gallery.querySelector('[data-gallery3d-track]');
        const originals = track ? [...track.children] : [];

        if (originals.length < 2) {
            return;
        }

        const appendCopy = () => {
            originals.forEach((card) => {
                const copy = card.cloneNode(true);
                copy.setAttribute('aria-hidden', 'true');
                copy.querySelectorAll('img').forEach((img) => (img.alt = ''));
                track.appendChild(copy);
            });
        };

        appendCopy();
        const cards = () => [...track.children];
        const loopWidth = () => cards()[originals.length].offsetLeft - cards()[0].offsetLeft;

        let copies = 2;
        while (copies < 3 || (track.scrollWidth < loopWidth() * 2 + track.clientWidth && copies < 12)) {
            appendCopy();
            copies++;
        }

        const all = cards();
        let position = loopWidth();
        let paused = false;
        let resumeTimer = null;
        let running = false;

        const keepInLoop = () => {
            const width = loopWidth();
            if (position >= width * 2) {
                position -= width;
            } else if (position < width) {
                position += width;
            }
        };

        const render = () => {
            const box = track.getBoundingClientRect();
            const centre = box.left + box.width / 2;
            const half = box.width / 2 || 1;

            all.forEach((card) => {
                const rect = card.getBoundingClientRect();
                const offset = Math.max(-1.3, Math.min(1.3, (rect.left + rect.width / 2 - centre) / half));
                card.style.transform = `perspective(900px) rotateY(${(-offset * 32).toFixed(2)}deg) scale(${(1 + Math.abs(offset) * 0.2).toFixed(3)})`;
            });
        };

        const frame = () => {
            if (!running) {
                return;
            }
            if (!paused && !prefersReducedMotion) {
                position += 0.45;
                keepInLoop();
                track.scrollLeft = position;
            }
            render();
            requestAnimationFrame(frame);
        };

        const pauseFor = (ms) => {
            paused = true;
            clearTimeout(resumeTimer);
            if (ms !== null) {
                resumeTimer = setTimeout(() => (paused = false), ms);
            }
        };

        track.scrollLeft = position;

        track.addEventListener(
            'scroll',
            () => {
                if (Math.abs(track.scrollLeft - position) > 2) {
                    position = track.scrollLeft;
                    keepInLoop();
                    if (Math.abs(track.scrollLeft - position) > 2) {
                        track.scrollLeft = position;
                    }
                }
                if (prefersReducedMotion) {
                    render();
                }
            },
            { passive: true },
        );

        track.addEventListener('pointerenter', (event) => event.pointerType === 'mouse' && pauseFor(null));
        track.addEventListener('pointerleave', (event) => event.pointerType === 'mouse' && (paused = false));
        track.addEventListener('touchstart', () => pauseFor(null), { passive: true });
        track.addEventListener('touchend', () => pauseFor(2500), { passive: true });
        track.addEventListener('focusin', () => pauseFor(null));
        track.addEventListener('focusout', () => (paused = false));

        const start = () => {
            if (!running) {
                running = true;
                requestAnimationFrame(frame);
            }
        };

        if ('IntersectionObserver' in window) {
            new IntersectionObserver((entries) => {
                entries.forEach((entry) => (entry.isIntersecting ? start() : (running = false)));
            }).observe(track);
        } else {
            start();
        }

        render();
    });
}

onReady(() => {
    initReveal();
    initScrollEffects();
    initMobileMenu();
    initDropdowns();
    initCarousels();
    initTabs();
    initDialogs();
    initScrollers();
    initForms();
    initAutoSubmit();
    initGallery();
    initGallery3d();
    initFestiveGreeting();
});
