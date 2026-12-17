const INTRO_NORMAL_MS = 2500;
const INTRO_REDUCED_MS = 1000;
const INTRO_CLOSE_FALLBACK_MS = 850;
const NAV_MIN_MS = 550;
const NAV_MAX_MS = 8000;

function initIntro() {
    const intro = document.getElementById('cine-intro');
    if (!intro) return;
    if (document.documentElement.dataset.intro === 'skip') {
        intro.remove();
        return;
    }

    const background = [...document.querySelectorAll('header, main, footer')].map((element) => ({
        element,
        wasInert: element.hasAttribute('inert'),
    }));
    background.forEach(({ element }) => element.setAttribute('inert', ''));
    const oldOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let phase = 'main';
    let finished = false;
    const restore = () => {
        if (finished) return;
        finished = true;
        background.forEach(({ element, wasInert }) => {
            if (!wasInert) element.removeAttribute('inert');
        });
        document.body.style.overflow = oldOverflow;
        intro.remove();
    };
    const close = () => {
        if (phase !== 'main') return;
        phase = 'tutup';
        intro.dataset.fase = 'tutup';
        window.setTimeout(restore, INTRO_CLOSE_FALLBACK_MS);
    };

    intro.addEventListener('animationend', (event) => {
        if (event.target === intro && ['cineLensa', 'cineFade'].includes(event.animationName)) restore();
    });
    window.setTimeout(close, reduced ? INTRO_REDUCED_MS : INTRO_NORMAL_MS);
}

function initNavigationLoader() {
    const loader = document.getElementById('nav-loader');
    if (!loader) return;

    let safetyTimer = 0;
    let minimumTimer = 0;
    const setBusy = (busy) => {
        loader.dataset.busy = busy ? 'true' : 'false';
        loader.setAttribute('aria-hidden', busy ? 'false' : 'true');
        window.clearTimeout(safetyTimer);
        window.clearTimeout(minimumTimer);
    };
    const finishAfterMinimum = (startedAt) => {
        setBusy(true);
        const elapsed = Math.max(0, Date.now() - startedAt);
        minimumTimer = window.setTimeout(() => setBusy(false), Math.max(0, NAV_MIN_MS - elapsed));
        safetyTimer = window.setTimeout(() => setBusy(false), Math.max(0, NAV_MAX_MS - elapsed));
    };

    const startedAt = Number(window.__p49NavStartedAt);
    if (startedAt > 0) finishAfterMinimum(startedAt);

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (!(event.target instanceof Element)) return;
        const link = event.target.closest('a');
        if (!link || (link.target && link.target !== '_self') || link.hasAttribute('download')) return;

        let destination;
        try { destination = new URL(link.href, window.location.href); } catch { return; }
        if (destination.origin !== window.location.origin) return;
        if (destination.pathname === window.location.pathname && destination.search === window.location.search) return;
        if (destination.pathname.startsWith('/admin') || window.location.pathname.startsWith('/admin')) return;

        const currentNavLink = document.querySelector('#nav-primary a[aria-current="page"]');
        if (currentNavLink?.dataset.navHref) {
            try { window.sessionStorage.setItem('p49-nav-previous', currentNavLink.dataset.navHref); } catch {}
        }
        const now = Date.now();
        try { window.sessionStorage.setItem('p49-nav-started', String(now)); } catch {}
        setBusy(true);
        safetyTimer = window.setTimeout(() => setBusy(false), NAV_MAX_MS);
    }, true);

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        setBusy(false);
        try { window.sessionStorage.removeItem('p49-nav-started'); } catch {}
    });
}

function initNavPill() {
    const nav = document.getElementById('nav-primary');
    const pill = nav?.querySelector('.nav-pill');
    const links = [...(nav?.querySelectorAll('a[data-nav-href]') ?? [])];
    const active = links.find((link) => link.getAttribute('aria-current') === 'page');
    if (!nav || !pill || !active) return;

    const place = (link) => {
        pill.style.width = `${link.offsetWidth}px`;
        pill.style.transform = `translateX(${link.offsetLeft}px)`;
    };
    const measure = () => {
        if (window.matchMedia('(min-width: 1024px)').matches) {
            const previousHref = (() => {
                try { return window.sessionStorage.getItem('p49-nav-previous'); } catch { return null; }
            })();
            const previous = links.find((link) => link.dataset.navHref === previousHref);
            if (previous && previous !== active) {
                pill.style.transition = 'none';
                place(previous);
                pill.getBoundingClientRect();
                pill.style.removeProperty('transition');
            }
            place(active);
            nav.dataset.pillReady = 'true';
        } else {
            nav.removeAttribute('data-pill-ready');
        }
    };

    measure();
    document.fonts?.ready.then(measure);
    window.addEventListener('resize', measure, { passive: true });
    try { window.sessionStorage.removeItem('p49-nav-previous'); } catch {}
}

function initScrollProgress() {
    const bar = document.getElementById('scroll-progress');
    if (!bar) return;

    let frame = 0;
    const update = () => {
        frame = 0;
        const root = document.documentElement;
        const max = root.scrollHeight - root.clientHeight;
        const progress = max > 8 ? Math.min(1, Math.max(0, root.scrollTop / max)) : 0;
        bar.style.transform = `scaleX(${progress})`;
        bar.style.opacity = max > 8 ? '1' : '0';
    };
    const schedule = () => {
        if (!frame) frame = window.requestAnimationFrame(update);
    };

    update();
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
}

function initCursorGlow() {
    const node = document.getElementById('cursor-glow');
    const supportsFinePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!node || !supportsFinePointer || reduced) return;

    const radius = 15;
    let x = -999;
    let y = -999;
    let targetX = x;
    let targetY = y;
    let frame = 0;
    const follow = () => {
        x += (targetX - x) * 0.35;
        y += (targetY - y) * 0.35;
        node.style.transform = `translate3d(${x + 4 - radius}px, ${y + 8 - radius}px, 0)`;
        frame = Math.abs(targetX - x) + Math.abs(targetY - y) > 0.3 ? window.requestAnimationFrame(follow) : 0;
    };
    const move = (event) => {
        if (event.pointerType === 'touch') return;
        if (x === -999) { x = event.clientX; y = event.clientY; }
        targetX = event.clientX;
        targetY = event.clientY;
        node.style.opacity = '1';
        if (!frame) frame = window.requestAnimationFrame(follow);
    };

    window.addEventListener('pointermove', move, { passive: true });
    document.documentElement.addEventListener('mouseleave', () => { node.style.opacity = '0'; });
}

function initScrollReveal() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !window.IntersectionObserver || !window.MutationObserver) return;
    const root = document.querySelector('main');
    if (!root) return;

    const seen = new WeakSet();
    const selector = 'main section, main article, main figure, main aside, main ol > li, main ul > li';
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('rv-on');
            observer.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });

    let debounceTimer = 0;
    const scan = () => {
        const viewportHeight = window.innerHeight;
        document.querySelectorAll(selector).forEach((element) => {
            if (seen.has(element)) return;
            seen.add(element);
            if (element.parentElement?.closest(selector)) return;
            if (element.closest('[data-no-reveal], header, footer, nav, .cine')) return;
            if (element.getBoundingClientRect().top < viewportHeight * 0.9) return;
            const order = [...(element.parentElement?.children ?? [])].indexOf(element);
            element.style.setProperty('--rd', `${Math.min(order, 5) * 70}ms`);
            element.classList.add('rv');
            observer.observe(element);
        });
    };

    const initialTimer = window.setTimeout(scan, 250);
    const mutationObserver = new MutationObserver(() => {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(scan, 100);
    });
    mutationObserver.observe(root, { childList: true, subtree: true });
}

initIntro();
initNavigationLoader();
initNavPill();
initScrollProgress();
initCursorGlow();
initScrollReveal();
