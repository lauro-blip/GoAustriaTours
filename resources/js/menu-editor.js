// Admin > Menus (Alpine component "menuEditor"): header items + button, the four mega menu panels, footer columns, footer texts and bottom links.
// Everything is posted as header_json / footer_json / mega_json and cleaned server-side by App\Support\Menus and App\Support\MegaMenus.
export default (cfg) => ({
    h: cfg.header,
    f: cfg.footer,
    m: cfg.mega,
    mc: cfg.megaChoices,
    megaTab: 'destinations',
    choices: cfg.choices,
    headerLabels: cfg.headerLabels,
    footerLabels: cfg.footerLabels,
    mega: cfg.megaKeys,   // built-in header items that have a dropdown
    dirty: false,

    init() {
        this.$nextTick(() => {
            this.$watch('h', () => { this.dirty = true; }, { deep: true });
            this.$watch('f', () => { this.dirty = true; }, { deep: true });
            this.$watch('m', () => { this.dirty = true; }, { deep: true });
        });
        window.addEventListener('beforeunload', (e) => {
            if (!this.dirty) return;
            e.preventDefault();
            e.returnValue = '';
        });
    },
    move(list, i, dir) {
        const j = i + dir;
        if (j < 0 || j >= list.length) return;
        const [x] = list.splice(i, 1);
        list.splice(j, 0, x);
    },
    remove(list, i) { list.splice(i, 1); },
    addHeaderLink() { this.h.items.push({ key: 'link', label: '', url: '', hidden: false }); },
    addColumn() { this.f.columns.push({ key: 'links', title: 'Useful links', hidden: false, links: [{ label: '', url: '' }] }); },
    addLink(list) { list.push({ label: '', url: '' }); },
    // Picking a page from the list fills the link (and the label when it is still empty).
    pick(target, url) {
        if (!url) return;
        target.url = url;
        if (!target.label) target.label = this.choices.find((c) => c.url === url)?.label || '';
    },
    // Mega menus: tick a key in/out of a list (hidden places / styles), pick up to 4 top places.
    toggleKey(list, key) { const i = list.indexOf(key); if (i === -1) list.push(key); else list.splice(i, 1); },
    setTop(i, key) {
        const top = this.m.destinations.top.slice(0, 4);
        while (top.length < i) top.push('');
        top[i] = key;
        this.m.destinations.top = top.filter((k, n) => k && top.indexOf(k) === n);
    },
    addAboutLink() { this.m.about.links.push({ label: '', text: '', url: '' }); },
    builtinName(it) { return this.headerLabels[it.key] || ''; },
    hasMega(it) { return this.mega.includes(it.key); },
    json(x) { return JSON.stringify(x); },
});
