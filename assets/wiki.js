// AI Wiki: theme, top bar, contents, search, "On this page", the chats on the home page, icons, copy buttons, colors in code, the question about cookies.
// Loaded in <head>: the theme is set before the first paint, the rest waits for the document.
(() => {
    const root = document.documentElement;
    const base = new URL('..', document.currentScript.src).pathname; // the folder of the wiki: / on its own domain
    const lang = root.lang || 'en';

    // Every word that this script puts on the screen. A new language is a new row here.
    const WORDS = {
        en: {
            contents: 'Contents', closeMenu: 'Hide contents', openMenu: 'Show contents', planned: 'planned', allPages: 'All pages',
            map: 'Map', levels: 'Levels', patterns: 'Patterns', labs: 'Labs', languages: 'Languages', sections: 'Sections of the wiki',
            light: 'Switch to the light theme', dark: 'Switch to the dark theme', onThisPage: 'On this page', copy: 'Copy', copied: 'Copied', more: 'Scroll right',
            search: 'Search', searchHint: 'Page, term or product', close: 'Close', results: 'Search results',
            searchStart: 'Type a word, for example MCP. Arrow keys move through the list, Enter opens a page.',
            basic: 'Basic', intermediate: 'Intermediate', advanced: 'Advanced', all: 'All', showLevel: 'Show the pages of one level', searching: 'Searching the text of the pages…',
            nothing: (q) => `Nothing found for “${q}”. Try one word, or a more general term.`, broken: 'The search index did not load. Reload the page to try again.',
            cookies: 'Cookies', accept: 'Accept', decline: 'Decline', details: 'Details', googleUse: 'How Google uses this data',
            mayCount: 'May this wiki count your visit? Google Analytics would set cookies and tell Google which pages you open here. No ads.',
            aboutCookies: ([reader, visit]) => [
                ['Purpose', 'To see which pages are read and where readers come from.'],
                ['Cookies', `${reader} tells one reader from another, ${visit} keeps track of a visit. Each lasts up to two years.`],
                ['Sent to Google', 'The pages you open, how far you scroll, the links you follow, the site you came from, your browser, device and approximate location.'],
                ['Kept', 'Google deletes the data about a single reader after 14 months at the latest.'],
                ['Your choice', 'This browser remembers it for up to two years. To change it, press Cookies at the bottom of any page. Decline also deletes the cookies named here.'],
                ['Your data', 'Dykyi Roman, the author of this wiki, sees it in Google Analytics. To ask about it or have it deleted, use the Email link at the bottom of the page. You can also complain to a data protection authority.'],
            ],
        },
    };
    const LANGUAGES = { en: 'English', ru: 'Русский' }; // the switch in the top bar, in this order
    const t = WORDS[lang] || WORDS.en;
    const home = base + (lang === 'en' ? '' : `${lang}/`);

    const saved = (key) => { try { return localStorage.getItem(key); } catch { return null; } };
    const save = (key, value) => { try { localStorage.setItem(key, value); } catch { /* a private window: the choice lives until the page closes */ } };
    const setTheme = (name) => {
        root.dataset.theme = name;
        document.querySelector('meta[name="theme-color"]')?.setAttribute('content', name === 'light' ? '#f4f6fa' : '#0b1220');
    };
    root.classList.add('js');
    setTheme(saved('wiki-theme') === 'light' ? 'light' : 'dark');
    if (saved('wiki-menu') === 'closed') root.dataset.menu = 'closed';

    const el = (tag, props = {}, ...kids) => {
        const node = document.createElement(tag);
        for (const [key, value] of Object.entries(props)) key in node && key !== 'role' ? (node[key] = value) : node.setAttribute(key, value);
        node.append(...kids);
        return node;
    };
    const icon = (name) => {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
        svg.setAttribute('class', 'icon');
        svg.setAttribute('aria-hidden', 'true');
        use.setAttribute('href', `${base}assets/icons.svg#${name}`);
        svg.append(use);
        return svg;
    };
    const press = (name, label, kind, onclick) => el('button', { type: 'button', className: kind, 'aria-label': label, title: label, onclick }, icon(name));
    const load = (url) => fetch(url).then((r) => (r.ok ? r : Promise.reject(new Error(`${url}: ${r.status}`))));

    document.addEventListener('DOMContentLoaded', () => {
        const main = document.getElementById('main-content');
        const bar = document.querySelector('.top');
        const menu = document.getElementById('wiki-menu');
        const places = () => [['map', t.map], ['levels', t.levels], ['patterns', t.patterns], ['labs', t.labs]].map(([id, name]) => [`${home}#${id}`, name]);

        /* ---------- contents: a card beside the page, a drawer on a phone ---------- */
        const narrow = matchMedia('(max-width: 900px)');
        const others = [main, bar, document.querySelector('.foot')];
        const drawer = (open) => {
            menu.classList.toggle('open', open);
            others.forEach((n) => { if (n) n.inert = open; });
            opener.setAttribute('aria-expanded', open);
            (open ? toggle : opener).focus();
        };
        const opener = press('menu', t.contents, 'press round open-menu', () => drawer(true));
        opener.setAttribute('aria-expanded', 'false');
        const toggle = press('menu-close', t.closeMenu, '', () => {
            if (narrow.matches) return drawer(false);
            const closed = root.dataset.menu !== 'closed';
            root.dataset.menu = closed ? 'closed' : 'open';
            save('wiki-menu', root.dataset.menu);
            face();
        });
        const face = () => {
            const closed = !narrow.matches && root.dataset.menu === 'closed';
            const label = closed ? t.openMenu : t.closeMenu;
            toggle.replaceChildren(icon(narrow.matches ? 'close' : closed ? 'menu-open' : 'menu-close'));
            toggle.title = label;
            toggle.setAttribute('aria-label', label);
            toggle.setAttribute('aria-expanded', !closed);
        };
        const fallback = [...menu.childNodes];
        const box = el('div', { className: 'menu-body' });
        const drawerLinks = el('div', { className: 'drawer' }, ...places().map(([href, name]) => el('a', { href, textContent: name })));
        menu.replaceChildren(el('div', { className: 'menu-head' }, el('p', { className: 'label', textContent: t.contents }), toggle), box);
        const shade = el('div', { className: 'shade', onclick: () => drawer(false) });
        menu.parentNode.append(shade);
        menu.addEventListener('keydown', (e) => { if (e.key === 'Escape' && menu.classList.contains('open')) drawer(false); });
        menu.addEventListener('click', (e) => { if (e.target.closest('a') && menu.classList.contains('open')) drawer(false); });
        narrow.addEventListener('change', () => { if (menu.classList.contains('open')) drawer(false); face(); });
        face();
        load(`${home}menu.html`).then((r) => r.text()).then((html) => {
            box.innerHTML = html;
            box.prepend(drawerLinks);
            box.querySelectorAll('summary').forEach((s) => { const turn = icon('chevron'); turn.classList.add('turn'); s.append(turn); });
            box.querySelectorAll('p.part').forEach((p) => p.append(el('small', { textContent: t.planned })));
            const clean = (path) => path.replace(/\.html$/, ''); // the server answers /tokens.html at /tokens
            const here = [...box.querySelectorAll('li a')].find((a) => clean(a.pathname) === clean(location.pathname));
            if (!here) return;
            here.setAttribute('aria-current', 'page');
            here.closest('details').open = true;
            const below = here.getBoundingClientRect().bottom - box.getBoundingClientRect().bottom;
            if (below > 0) box.scrollTop = below + box.clientHeight / 3;
        }).catch((e) => { console.error(e); box.replaceChildren(drawerLinks, ...fallback); });

        /* ---------- top bar ---------- */
        const switcher = press('sun', '', 'press round', () => {
            const name = root.dataset.theme === 'light' ? 'dark' : 'light';
            setTheme(name);
            save('wiki-theme', name);
            faceTheme();
        });
        const faceTheme = () => {
            const label = root.dataset.theme === 'light' ? t.dark : t.light;
            switcher.replaceChildren(icon(root.dataset.theme === 'light' ? 'moon' : 'sun'));
            switcher.title = label;
            switcher.setAttribute('aria-label', label);
        };
        faceTheme();
        const finder = el('button', { type: 'button', className: 'press find-open', 'aria-label': t.search, 'aria-keyshortcuts': '/', onclick: () => search() },
            icon('search'), el('span', { className: 'find-word', textContent: t.search }), el('kbd', { textContent: '/' }));
        // Every language stands in the bar; one without this page is a word, not a link.
        const translations = new Map([...document.querySelectorAll('link[hreflang]:not([hreflang="x-default"])')].map((l) => [l.hreflang, new URL(l.href).pathname]));
        const langs = el('nav', { className: 'langs', 'aria-label': t.languages }, ...Object.entries(LANGUAGES).map(([code, name]) => {
            const here = code === lang;
            const there = here ? translations.get(code) || location.pathname : translations.get(code);
            const label = `${name}${there ? '' : `, ${t.planned}`}`;
            const node = there ? el('a', { href: there, hreflang: code }, code.toUpperCase()) : el('span', { role: 'link', 'aria-disabled': 'true' }, code.toUpperCase(), el('small', { textContent: t.planned }));
            node.title = label;
            node.setAttribute('aria-label', label);
            if (here) node.setAttribute('aria-current', 'true');
            return node;
        }));
        bar.querySelector('.all-pages')?.remove();
        bar.prepend(opener);
        bar.append(el('nav', { className: 'links', 'aria-label': t.sections }, ...places().map(([href, name]) => el('a', { className: 'press', href, textContent: name }))),
            finder, langs, switcher);

        /* ---------- search ---------- */
        // Two files: search.json (titles, topics, headings) answers at once, text.json (every word of the pages) follows.
        let index;
        let bodies;
        let view;
        const fold = (s) => s.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '');
        const lit = (text, words) => { // the found letters as <mark>
            const low = fold(text);
            if (low.length !== text.length) return [text];
            const out = [];
            let at = 0;
            while (at < text.length) {
                const next = words.map((w) => [low.indexOf(w, at), w.length]).filter(([i]) => i >= 0).sort((a, b) => a[0] - b[0] || b[1] - a[1])[0];
                if (!next) break;
                out.push(text.slice(at, next[0]), el('mark', { textContent: text.slice(next[0], next[0] + next[1]) }));
                at = next[0] + next[1];
            }
            return [...out, text.slice(at)];
        };
        const starts = (text, w) => new RegExp(`(?<![\\p{L}\\p{N}])${w.replace(/[^\p{L}\p{N}]/gu, '\\$&')}`, 'u').test(text);
        const has = (text, words) => words.every((w) => text.includes(w));
        const around = (text, low, words) => { // the found words with their neighbors
            const at = Math.min(...words.map((w) => low.indexOf(w)).filter((i) => i >= 0));
            const from = at < 60 ? 0 : text.indexOf(' ', at - 50) + 1;
            const to = from + 170 >= text.length ? text.length : text.lastIndexOf(' ', from + 170);
            return `${from ? '… ' : ''}${text.slice(from, to)}${to < text.length ? ' …' : ''}`;
        };
        const find = (words) => index.flatMap((p) => {
            const title = fold(p.title);
            const about = fold(p.description);
            const fields = [[title, 40], [fold(p.topics.join('\n')), 20], [fold(p.sections.map((s) => s[1]).join('\n')), 12], [fold(p.part), 8], [about, 6]];
            const body = bodies?.get(p.slug) || [];
            let score = 0;
            for (const w of words) {
                const best = Math.max(0, ...fields.filter(([text]) => text.includes(w)).map(([text, n]) => (starts(text, w) ? n * 2 : n)))
                    || (w.length > 1 && body.some((s) => s.low.includes(w)) ? 1 : 0);
                if (!best) return [];
                score += best;
            }
            // where to go and what to show: the page, a heading, or the sentence with the words
            const heading = p.sections.find((s) => has(fold(s[1]), words));
            const place = has(title, words) || heading || has(about, words) ? null
                : body.find((s) => has(s.low, words)) || body.find((s) => words.some((w) => !title.includes(w) && s.low.includes(w)));
            const hint = has(title, words) ? p.description : heading ? heading[1] : place ? around(place.text, place.low, words) : p.description;
            const id = has(title, words) ? '' : heading ? heading[0] : place ? place.id : '';
            return [{ ...p, score, hint, id }];
        }).sort((x, y) => y.score - x.score).slice(0, 20);

        const dialog = () => {
            const list = el('div', { role: 'listbox', id: 'found', 'aria-label': t.results });
            const state = el('p', { className: 'state', role: 'status', textContent: t.searchStart });
            const input = el('input', { type: 'search', role: 'combobox', placeholder: t.searchHint, autocomplete: 'off', spellcheck: false, enterKeyHint: 'go',
                'aria-label': t.search, 'aria-controls': 'found', 'aria-expanded': 'false', 'aria-autocomplete': 'list' });
            const node = el('dialog', { className: 'find', 'aria-label': t.search },
                el('label', {}, icon('search'), input, el('button', { type: 'button', textContent: t.close, onclick: () => node.close() })), state, list);
            const pick = (n) => {
                const all = [...list.children];
                all.forEach((a, i) => a.setAttribute('aria-selected', i === n));
                if (all[n]) { input.setAttribute('aria-activedescendant', all[n].id); all[n].scrollIntoView({ block: 'nearest' }); } else input.removeAttribute('aria-activedescendant');
            };
            const show = () => {
                const words = fold(input.value).split(/\s+/).filter(Boolean);
                const hits = index && words.length ? find(words) : [];
                list.replaceChildren(...hits.map((p, i) => el('a', { role: 'option', id: `found-${i}`, tabIndex: -1, href: `${home}${p.slug}.html${p.id && `#${p.id}`}` },
                    icon(p.part.toLowerCase().replace(/[^a-z0-9]+/g, '-')), el('b', {}, ...lit(p.title, words)), el('span', {}, ...lit(p.hint, words)))));
                state.textContent = !words.length ? t.searchStart : !index || hits.length ? '' : !bodies ? t.searching : t.nothing(input.value.trim());
                input.setAttribute('aria-expanded', hits.length > 0);
                pick(hits.length ? 0 : -1);
            };
            input.addEventListener('input', show);
            input.addEventListener('keydown', (e) => {
                const all = [...list.children];
                const now = all.findIndex((a) => a.getAttribute('aria-selected') === 'true');
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (all.length) pick((now + (e.key === 'ArrowDown' ? 1 : -1) + all.length) % all.length);
                } else if (e.key === 'Enter' && all[now]) {
                    e.preventDefault();
                    all[now].click();
                } else if (e.key === 'Escape') { // a search field would only empty itself
                    e.preventDefault();
                    node.close();
                }
            });
            node.addEventListener('click', (e) => { if (e.target === node || e.target.closest('[role="option"]')) node.close(); });
            document.body.append(node);
            load(`${home}search.json`).then((r) => r.json()).then((pages) => {
                index = pages;
                show();
                return load(`${home}text.json`).then((r) => r.json())
                    .then((all) => new Map(all.map((p) => [p.slug, p.text.map(([id, text]) => ({ id, text, low: fold(text) }))])))
                    .catch((e) => { console.error(e); return new Map(); }); // without the texts the first file still answers
            }).then((all) => { bodies = all; show(); })
                .catch((e) => { console.error(e); state.textContent = t.broken; });
            return { node, input };
        };
        const search = () => {
            view ||= dialog();
            if (!view.node.open) view.node.showModal();
            view.input.select();
        };
        document.addEventListener('keydown', (e) => {
            if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey || e.target.closest('input, textarea, select, [contenteditable]')) return;
            e.preventDefault();
            if (menu.classList.contains('open')) drawer(false);
            search();
        });

        /* ---------- on this page ---------- */
        const parts = document.body.classList.contains('home') ? [] : [...main.querySelectorAll('section[id]')].filter((s) => s.querySelector('h2'));
        if (parts.length > 2) {
            const links = parts.map((s) => el('a', { href: `#${s.id}`, textContent: s.querySelector('h2').textContent }));
            const tocBox = el('details', {}, el('summary', {}, el('span', { className: 'label', textContent: t.onThisPage }), icon('chevron')), el('ol', {}, ...links.map((a) => el('li', {}, a))));
            tocBox.querySelector('.icon').classList.add('turn');
            const toc = el('nav', { className: 'toc', 'aria-label': t.onThisPage }, tocBox);
            const roomy = matchMedia('(min-width: 1180px)');
            const place = () => { // its own column on a wide screen, folded before the first section on a narrow one
                tocBox.open = roomy.matches;
                roomy.matches ? main.after(toc) : parts[0].before(toc);
            };
            roomy.addEventListener('change', place);
            place();
            const mark = () => {
                const end = innerHeight + scrollY >= root.scrollHeight - 4;
                const now = end ? parts.length - 1 : Math.max(0, parts.findLastIndex((s) => s.getBoundingClientRect().top < 160));
                links.forEach((a, i) => (i === now ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current')));
            };
            let waiting = false;
            addEventListener('scroll', () => {
                if (waiting) return;
                waiting = true;
                requestAnimationFrame(() => { waiting = false; mark(); });
            }, { passive: true });
            mark();
        }

        /* ---------- icons: a page names them in data-icon, the usual blocks have theirs ---------- */
        const USUAL = { '.facts > :first-child': 'calendar', '.before .pill': 'clock', '.before li': 'check', '.key-idea > .label': 'idea', '.mistake > .label': 'alert' };
        for (const [where, name] of Object.entries(USUAL)) main.querySelectorAll(where).forEach((n) => { n.dataset.icon ||= name; });
        main.querySelectorAll('[data-level]').forEach((n) => { n.dataset.icon = `level-${n.dataset.level}`; });

        /* ---------- home: the chats fly around a nucleus like electrons ---------- */
        const chats = main.querySelector('.chats');
        if (chats) {
            const rad = Math.PI / 180;
            const TILT = [-14 * rad, 46 * rad, 106 * rad]; // three orbits
            // Orbit, direction and starting angle of each chat: with these angles two logos never come closer than 80 of 356 units.
            const FLIGHT = [[0, 1, 28], [1, -1, 240], [2, 1, 194], [0, 1, 196], [1, -1, 69]];
            const [LONG, SHORT, TURN, TAIL] = [150, 50, 22, 80 * rad]; // half axes, seconds for one turn, length of the trail
            const wide = matchMedia('(min-width: 1000px)');
            const still = matchMedia('(prefers-reduced-motion: reduce)');
            const canvas = el('canvas', { 'aria-hidden': 'true' });
            const pen = canvas.getContext('2d');
            const links = [...chats.querySelectorAll('a')];
            let [size, angle, speed, last, frame, seen, hues, line] = [0, 0, 1, 0, 0, false, [], ''];
            chats.prepend(canvas);

            const paint = () => {
                const unit = size / 356;
                pen.setTransform(1, 0, 0, 1, 0, 0);
                pen.clearRect(0, 0, canvas.width, canvas.height);
                pen.setTransform(canvas.width / 356, 0, 0, canvas.width / 356, canvas.width / 2, canvas.width / 2);
                pen.globalAlpha = 0.55;
                pen.strokeStyle = line;
                pen.lineWidth = 1;
                TILT.forEach((tilt) => { pen.beginPath(); pen.ellipse(0, 0, LONG, SHORT, tilt, 0, 2 * Math.PI); pen.stroke(); });
                links.forEach((link, i) => {
                    const [orbit, way, start] = FLIGHT[i];
                    const at = start * rad + way * angle;
                    const [cos, sin] = [Math.cos(TILT[orbit]), Math.sin(TILT[orbit])];
                    const [x, y] = [LONG * Math.cos(at), SHORT * Math.sin(at)];
                    pen.strokeStyle = hues[i];
                    for (let n = 0, steps = 32; n < steps; n++) { // the trail grows brighter and thicker towards the logo
                        const [from, to] = [at - way * TAIL * (1 - n / steps), at - way * TAIL * (1 - (n + 1) / steps)];
                        pen.globalAlpha = 0.9 * ((n + 1) / steps) ** 2;
                        pen.lineWidth = 0.6 + 2.6 * (n / steps);
                        pen.beginPath();
                        pen.ellipse(0, 0, LONG, SHORT, TILT[orbit], from, to, way < 0);
                        pen.stroke();
                    }
                    const near = Math.sin(at); // 1 in front of the nucleus, -1 behind it
                    const style = link.parentElement.style;
                    style.setProperty('--x', `${((x * cos - y * sin) * unit).toFixed(2)}px`);
                    style.setProperty('--y', `${((x * sin + y * cos) * unit).toFixed(2)}px`);
                    style.setProperty('--s', ((0.86 + 0.14 * near) * Math.max(unit, 0.8)).toFixed(3));
                    style.setProperty('--z', near < 0 ? 1 : 3);
                });
            };
            const fly = (now) => {
                const passed = Math.min(now - last, 50) / 1000;
                const wish = chats.querySelector('a:hover, a:focus-visible') ? 0 : chats.matches(':hover') ? 0.35 : 1; // a logo waits for the click
                last = now;
                speed += (wish - speed) * Math.min(1, passed * 7);
                angle = (angle + speed * passed * 2 * Math.PI / TURN) % (2 * Math.PI);
                paint();
                frame = requestAnimationFrame(fly);
            };
            const refresh = () => { // the size, the theme or the wish for less motion has changed
                cancelAnimationFrame(frame);
                if (!wide.matches) return;
                size = chats.clientWidth;
                canvas.width = canvas.height = Math.round(size * Math.min(devicePixelRatio, 2));
                hues = links.map((link) => getComputedStyle(link).color);
                line = getComputedStyle(canvas).color;
                paint();
                chats.classList.add('ready');
                if (seen && !still.matches) { last = performance.now(); frame = requestAnimationFrame(fly); }
            };
            new ResizeObserver(refresh).observe(chats);
            new IntersectionObserver(([entry]) => { seen = entry.isIntersecting; refresh(); }).observe(chats);
            new MutationObserver(refresh).observe(root, { attributeFilter: ['data-theme'] });
            still.addEventListener('change', refresh);
        }

        /* ---------- home: the list of pages by level ---------- */
        const catalog = main.querySelector('.parts');
        if (catalog) {
            const pages = [...catalog.querySelectorAll('li[data-level]')];
            const kinds = ['', 'basic', 'intermediate', 'advanced'];
            const buttons = kinds.map((kind) => el('button', { type: 'button', className: 'pill', onclick: () => show(kind) }, ...(kind ? [icon(`level-${kind}`)] : []),
                t[kind || 'all'], el('small', { textContent: pages.filter((n) => !kind || n.dataset.level === kind).length })));
            const show = (kind) => {
                pages.forEach((n) => { n.hidden = Boolean(kind) && n.dataset.level !== kind; });
                catalog.querySelectorAll('section').forEach((s) => { s.hidden = !s.querySelector('li:not([hidden])'); });
                buttons.forEach((n, i) => n.setAttribute('aria-pressed', kinds[i] === kind));
            };
            catalog.before(el('div', { className: 'by-level', role: 'group', 'aria-label': t.showLevel }, ...buttons));
            pages.forEach((n) => { n.title = t[n.dataset.level]; });
            main.addEventListener('click', (e) => { // a card shows its level, the map shows a whole part
                const link = e.target.closest('a[data-show], .map a');
                if (link) show(link.dataset.show || '');
            });
            show('');
        }
        main.querySelectorAll('.before li').forEach((n) => n.replaceChildren(el('span', {}, ...n.childNodes)));
        main.querySelectorAll('[data-icon]').forEach((n) => n.prepend(icon(n.dataset.icon)));

        /* ---------- wide tables and pictures ---------- */
        // Wider than its frame, as on a phone: the arrow keys can scroll it, and a button at the right edge shows that there is more, until the end is in view.
        main.querySelectorAll('.table, figure.diagram').forEach((frame) => {
            const more = press('chevron', t.more, 'more', () => frame.scrollBy({ left: frame.clientWidth * 0.6 }));
            const box = el('div', { className: 'wide' });
            more.hidden = true;
            frame.replaceWith(box);
            box.append(frame, more);
            const look = () => {
                if (frame.scrollWidth > frame.clientWidth) frame.tabIndex = 0; else frame.removeAttribute('tabindex');
                const end = frame.scrollWidth - frame.clientWidth - frame.scrollLeft < 8;
                if (end && document.activeElement === more) frame.focus({ preventScroll: true }); // the button goes, the keyboard stays here
                more.hidden = end;
            };
            frame.addEventListener('scroll', look, { passive: true });
            const size = new ResizeObserver(look);
            size.observe(frame);
            size.observe(frame.firstElementChild); // a font that arrives late can widen a table in a frame that keeps its size
        });

        /* ---------- code ---------- */
        // Order matters: a comment or a string is taken whole, so words inside it stay plain.
        const TOKENS = /(\/\*[\s\S]*?\*\/|(?<![:\w])\/\/[^\n]*|(?<=^|\s)#(?!\[)[^\n]*)|("(?:\\.|[^"\\\n])*"|'(?:\\.|[^'\\\n])*')|\b(abstract|as|async|await|break|case|catch|class|const|continue|def|do|echo|elif|else|export|extends|false|final|finally|fn|for|foreach|from|function|if|implements|import|in|instanceof|interface|let|match|namespace|new|None|null|private|protected|public|readonly|return|self|static|throw|true|True|False|try|use|var|void|while|yield)\b|\b(\d[\d_.]*)\b/gm;
        const NAMES = ['t-c', 't-s', 't-k', 't-n'];
        main.querySelectorAll('figure.code pre').forEach((pre) => { pre.tabIndex = 0; });
        main.querySelectorAll('figure.code pre code').forEach((code) => {
            const source = code.textContent;
            const button = el('button', { type: 'button', className: 'copy', textContent: t.copy });
            button.addEventListener('click', () => navigator.clipboard.writeText(source).then(() => {
                button.textContent = t.copied;
                setTimeout(() => { button.textContent = t.copy; }, 1500);
            }));
            code.closest('figure').append(button);
            if (!/\.(php|js|mjs|ts|py|json|sh|ya?ml|sql)$/.test(code.dataset.file || '') && !/^\s*(?:[{[]|"[^"\n]+":|(?:GET|POST|DELETE) \/)/.test(source)) return;
            const out = [];
            let at = 0;
            for (const m of source.matchAll(TOKENS)) {
                out.push(source.slice(at, m.index), el('span', { className: NAMES[m.slice(1).findIndex(Boolean)], textContent: m[0] }));
                at = m.index + m[0].length;
            }
            code.replaceChildren(...out, source.slice(at));
        });

        // 2026-07-28 is also the name of a version, A-1042 the number of an order, GPT-5.2 a model: keep them on one line.
        const WHOLE = /(\d{4}-\d\d-\d\d|\b[A-Z]+-\d+(?:\.\d+)?[a-z]?\b)/;
        const texts = document.createTreeWalker(main, NodeFilter.SHOW_TEXT);
        const dated = [];
        while (texts.nextNode()) {
            if (WHOLE.test(texts.currentNode.data) && !texts.currentNode.parentElement.closest('pre, svg')) dated.push(texts.currentNode);
        }
        dated.forEach((node) => node.replaceWith(...node.data.split(WHOLE)
            .map((part, i) => (i % 2 ? el('span', { className: 'whole', textContent: part }) : part))));

        /* ---------- cookies: a visit is counted only after a yes ---------- */
        const counter = window.wikiCounter; // from analytics.js; without it there is nothing to ask
        if (counter) {
            const recall = () => {
                const [word, day] = (saved('wiki-cookies') || '').split(' ');
                return Date.now() - day < 730 * 864e5 ? word : ''; // two years later the question comes back
            };
            let choice = recall();
            const apply = () => {
                choice === 'yes' ? counter.start() : counter.stop();
                yes.setAttribute('aria-pressed', choice === 'yes');
                no.setAttribute('aria-pressed', choice === 'no');
            };
            const show = (open) => { card.hidden = !open; again.setAttribute('aria-expanded', open); };
            const choose = (answer) => () => {
                const reopened = Boolean(choice);
                choice = answer;
                save('wiki-cookies', `${choice} ${Date.now()}`);
                apply();
                show(false);
                if (reopened) again.focus();
            };
            const no = el('button', { type: 'button', textContent: t.decline, onclick: choose('no') });
            const yes = el('button', { type: 'button', textContent: t.accept, onclick: choose('yes') });
            const more = el('details', {}, el('summary', { textContent: t.details }),
                el('dl', {}, ...t.aboutCookies(counter.cookies).flatMap(([name, text]) => [el('dt', { textContent: name }), el('dd', { textContent: text })])),
                el('a', { href: 'https://policies.google.com/technologies/partner-sites', target: '_blank', rel: 'noopener', textContent: t.googleUse }));
            const card = el('section', { className: 'consent', 'aria-label': t.cookies }, el('div', {}, el('p', { textContent: t.mayCount }), more), no, yes);
            const again = el('button', { type: 'button', textContent: t.cookies, onclick: () => {
                if (choice && !card.hidden) return show(false);
                show(true);
                more.open = true;
                (choice === 'yes' ? yes : no).focus();
                scrollTo(0, root.scrollHeight); // the bar stands under the footer, not over it
            } });
            document.querySelector('.foot p').append(again);
            document.body.append(card);
            others.push(card);
            show(!choice);
            if (choice) apply();
            const follow = () => { // an answer given in another tab, or on a later page before the Back button, counts here too
                const now = recall();
                if (!now || now === choice) return;
                choice = now;
                apply();
                show(false);
            };
            addEventListener('storage', follow);
            addEventListener('pageshow', follow);
        }

        document.querySelectorAll('.current-year').forEach((n) => { n.textContent = new Date().getFullYear(); });
    });
})();
