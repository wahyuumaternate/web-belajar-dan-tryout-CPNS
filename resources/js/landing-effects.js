const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function initReveal() {
    document.querySelectorAll('[data-reveal-stagger]').forEach((group) => {
        const step = Number(group.dataset.revealStagger) || 90;
        [...group.children].forEach((child, index) => {
            if (!child.hasAttribute('data-reveal')) {
                child.setAttribute('data-reveal', group.dataset.revealChild || 'up');
            }
            child.style.setProperty('--reveal-delay', `${index * step}ms`);
        });
    });

    const targets = document.querySelectorAll('[data-reveal]');

    targets.forEach((el) => {
        if (el.dataset.revealDelay) {
            el.style.setProperty('--reveal-delay', `${el.dataset.revealDelay}ms`);
        }
    });

    if (reduceMotion() || !('IntersectionObserver' in window)) {
        targets.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

    targets.forEach((el) => observer.observe(el));
}

const NUMBER_PATTERN = /^(\d{1,3}(?:\.\d{3})+|\d+)(%?)$/;

function tagAutoCounters() {
    const candidates = document.querySelectorAll(
        '[data-count-auto], [data-reveal-auto] :is(.text-2xl, .text-3xl, .text-4xl):is(.font-bold, .font-extrabold, .font-semibold)',
    );

    candidates.forEach((el) => {
        if (el.hasAttribute('data-count-to') || el.children.length > 0) {
            return;
        }

        const match = el.textContent.trim().match(NUMBER_PATTERN);

        if (match) {
            el.dataset.countTo = match[1].replace(/\./g, '');
            if (!match[1].includes('.')) {
                el.dataset.countFormat = 'plain';
            }
            if (match[2]) {
                el.dataset.countSuffix = match[2];
            }
        }
    });
}

function initCountUp() {
    tagAutoCounters();
    const counters = document.querySelectorAll('[data-count-to]');
    const format = (value) => new Intl.NumberFormat('id-ID').format(value);

    const run = (el) => {
        const target = Number(el.dataset.countTo);
        const suffix = el.dataset.countSuffix || '';
        const show = el.dataset.countFormat === 'plain' ? String : format;

        if (reduceMotion()) {
            el.textContent = show(target) + suffix;
            return;
        }

        const duration = 1400;
        const start = performance.now();
        const tick = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = show(Math.round(target * eased)) + suffix;
            if (progress < 1) {
                requestAnimationFrame(tick);
            }
        };
        requestAnimationFrame(tick);
    };

    if (!('IntersectionObserver' in window)) {
        counters.forEach(run);
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                run(entry.target);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.6 });

    counters.forEach((el) => observer.observe(el));
}

function initScrollUi() {
    const header = document.querySelector('[data-scroll-header]');
    const backToTop = document.querySelector('[data-back-to-top]');

    if (!header && !backToTop) {
        return;
    }

    const container = document.querySelector('[data-scroll-container]');
    const scroller = container ?? window;

    let ticking = false;
    const update = () => {
        const scrollTop = container ? container.scrollTop : window.scrollY;
        header?.classList.toggle('is-scrolled', scrollTop > 12);
        backToTop?.classList.toggle('is-visible', scrollTop > 600);
        ticking = false;
    };

    scroller.addEventListener('scroll', () => {
        if (!ticking) {
            requestAnimationFrame(update);
            ticking = true;
        }
    }, { passive: true });

    backToTop?.addEventListener('click', () => {
        scroller.scrollTo({ top: 0, behavior: reduceMotion() ? 'auto' : 'smooth' });
    });

    update();
}

function initTilt() {
    if (reduceMotion() || !window.matchMedia('(hover: hover)').matches) {
        return;
    }

    document.querySelectorAll('[data-tilt]').forEach((el) => {
        const strength = Number(el.dataset.tilt) || 8;

        el.addEventListener('pointermove', (event) => {
            const rect = el.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width - 0.5;
            const y = (event.clientY - rect.top) / rect.height - 0.5;
            el.style.setProperty('--tilt-x', `${(-y * strength).toFixed(2)}deg`);
            el.style.setProperty('--tilt-y', `${(x * strength).toFixed(2)}deg`);
        });

        el.addEventListener('pointerleave', () => {
            el.style.setProperty('--tilt-x', '0deg');
            el.style.setProperty('--tilt-y', '0deg');
        });
    });
}

const CARD_SHADOW = /shadow-\[(3|4)px_(3|4)px_0_0/;
const NON_CARD_TAGS = ['A', 'BUTTON', 'INPUT', 'SELECT', 'TEXTAREA', 'SPAN', 'IMG', 'LABEL'];
const TILE_SIZE = /\bw-(8|9|10|11|12)\b/;

function initAutoReveal() {
    document.querySelectorAll('[data-reveal-auto]').forEach((root) => {
        const all = [...root.querySelectorAll('*')].filter((el) => typeof el.className === 'string'
            && CARD_SHADOW.test(el.className)
            && !NON_CARD_TAGS.includes(el.tagName)
            && !el.closest('[x-show], [x-cloak], template, [role="dialog"], .fixed'));

        const outermost = all.filter((el) => !all.some((other) => other !== el && other.contains(el)));
        const perParent = new Map();

        outermost.forEach((card) => {
            const index = perParent.get(card.parentElement) ?? 0;
            perParent.set(card.parentElement, index + 1);

            card.classList.add('dash-card');
            if (card.querySelector('input, select, textarea')) {
                card.classList.add('dash-card-static');
            }

            if (!card.hasAttribute('data-reveal')) {
                card.setAttribute('data-reveal', 'up');
                card.style.setProperty('--reveal-delay', `${Math.min(index, 6) * 70}ms`);
            }

            card.querySelectorAll('span, div').forEach((el) => {
                if (typeof el.className === 'string' && el.classList.contains('border-2') && TILE_SIZE.test(el.className)) {
                    el.classList.add('dash-tile');
                }
            });
        });

        root.querySelectorAll('h1').forEach((heading) => {
            const block = heading.parentElement?.closest('div') ?? heading;
            if (!block.hasAttribute('data-reveal') && !block.closest('[data-reveal]')) {
                block.setAttribute('data-reveal', 'down');
            }
        });
    });
}

function initProgressBars() {
    const bars = document.querySelectorAll('[data-reveal-auto] .overflow-hidden.rounded-full > [style*="width"]');

    if (bars.length === 0 || reduceMotion() || !('IntersectionObserver' in window)) {
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.style.width = entry.target.dataset.barWidth;
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.4 });

    bars.forEach((bar) => {
        bar.dataset.barWidth = bar.style.width;
        bar.style.transition = 'width 1100ms cubic-bezier(0.22, 1, 0.36, 1)';
        bar.style.width = '0%';
        observer.observe(bar);
    });
}

function initSidebarEntrance() {
    const nav = document.querySelector('[data-sidebar-animate]');

    if (!nav || reduceMotion()) {
        return;
    }

    try {
        if (sessionStorage.getItem('sidebar-animated')) {
            return;
        }
        sessionStorage.setItem('sidebar-animated', '1');
    } catch {
        return;
    }

    nav.querySelectorAll('a').forEach((link, index) => {
        link.setAttribute('data-reveal', 'left');
        link.style.setProperty('--reveal-delay', `${Math.min(index, 14) * 35}ms`);
    });
}

export default function initLandingEffects() {
    initAutoReveal();
    initSidebarEntrance();
    initReveal();
    initProgressBars();
    initCountUp();
    initScrollUi();
    initTilt();
}
