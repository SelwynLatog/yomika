/**
 * App shell behaviour shared by every page: glass settings, toasts and dialogs, URL-synced
 * tabs, catalog search suggestions and chart colours.
 */
window.yomikaGlass = {
    defaults: { blur: 18, fillAlpha: 0.035, tintAlpha: 0.3, textMode: 'light', wallpaperUrl: null },
    load() {
        try {
            const raw = localStorage.getItem('yomika_glass_v2');
            return Object.assign({}, this.defaults, raw ? JSON.parse(raw) : {});
        } catch (e) {
            return Object.assign({}, this.defaults);
        }
    },
    apply(cfg) {
        const root = document.documentElement;
        root.style.setProperty('--glass-blur', cfg.blur + 'px');
        root.style.setProperty('--glass-fill-alpha', cfg.fillAlpha);
        root.style.setProperty('--glass-tint-alpha', cfg.tintAlpha);
        if (cfg.textMode === 'dark') {
            root.setAttribute('data-text-mode', 'dark');
        } else {
            root.removeAttribute('data-text-mode');
        }
        const targetUrl = cfg.wallpaperUrl || window.__yomikaServerWallpaper;
        this.crossfadeWallpaper(targetUrl);
        try {
            localStorage.setItem('yomika_glass_v2', JSON.stringify(cfg));
        } catch (e) {}
    },
    reset() {
        try { localStorage.removeItem('yomika_glass_v2'); } catch (e) {}
        const cfg = Object.assign({}, this.defaults);
        this.apply(cfg);
        return cfg;
    },
    crossfadeWallpaper(url) {
        const wpValue = url ? 'url("' + url + '")' : 'none';
        const layerA = document.getElementById('wp-layer-a');
        const layerB = document.getElementById('wp-layer-b');
        if (layerA && layerB) {
            layerB.style.backgroundImage = wpValue;
            layerB.style.display = 'block';
            void layerB.offsetWidth; // commit display before fading in
            layerB.style.opacity = '1';
            setTimeout(() => {
                document.documentElement.style.setProperty('--wallpaper', wpValue);
                layerA.style.backgroundImage = wpValue;
                layerB.style.opacity = '0';
                setTimeout(() => { layerB.style.display = 'none'; }, 650);
            }, 550);
        } else {
            document.documentElement.style.setProperty('--wallpaper', wpValue);
        }
    }
};

/** Chart colours read from the theme, so charts follow the text mode like the rest of the page. */
window.yomikaChartTheme = function () {
    const css = getComputedStyle(document.documentElement);
    const token = (name) => css.getPropertyValue(name).trim();

    return {
        text: token('--text'),
        textDim: token('--text-dim'),
        grid: token('--glass-border'),
        accent: token('--accent'),
        status: {
            watching: token('--status-watching'),
            reading: token('--status-reading'),
            completed: token('--status-completed'),
            on_hold: token('--status-on-hold'),
            dropped: token('--status-dropped'),
            plan_to_watch: token('--status-plan'),
            plan_to_read: token('--status-plan-read'),
        },
    };
};

function yomikaShell() {
    return {
        toasts: [],
        quickAdd: { open: false, titleId: null, titleName: '', mediaType: 'anime', status: 'watching' },
        reportModal: { open: false, type: 'journal_entry', id: null, label: '' },
        confirmDialog: { open: false, action: '', title: '', message: '', label: 'Delete' },
        showToast(message, type = 'info') {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, message, type });
            setTimeout(() => this.dismissToast(id), 4500);
        },
        dismissToast(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        },
        openQuickAdd(detail) {
            this.quickAdd.titleId = detail.titleId;
            this.quickAdd.titleName = detail.titleName;
            this.quickAdd.mediaType = detail.mediaType || 'anime';
            this.quickAdd.status = detail.currentStatus || (this.quickAdd.mediaType === 'manga' ? 'reading' : 'watching');
            this.quickAdd.open = true;
        },
        quickAddOptions() {
            if (this.quickAdd.mediaType === 'manga') {
                return [
                    { value: 'reading', label: 'Reading' },
                    { value: 'completed', label: 'Completed' },
                    { value: 'on_hold', label: 'On Hold' },
                    { value: 'dropped', label: 'Dropped' },
                    { value: 'plan_to_read', label: 'Plan to Read' }
                ];
            }
            if (this.quickAdd.mediaType === 'both') {
                return [
                    { value: 'watching', label: 'Watching' },
                    { value: 'reading', label: 'Reading' },
                    { value: 'completed', label: 'Completed' },
                    { value: 'on_hold', label: 'On Hold' },
                    { value: 'dropped', label: 'Dropped' },
                    { value: 'plan_to_watch', label: 'Plan to Watch' },
                    { value: 'plan_to_read', label: 'Plan to Read' }
                ];
            }
            return [
                { value: 'watching', label: 'Watching' },
                { value: 'completed', label: 'Completed' },
                { value: 'on_hold', label: 'On Hold' },
                { value: 'dropped', label: 'Dropped' },
                { value: 'plan_to_watch', label: 'Plan to Watch' }
            ];
        },
        openConfirm(detail) {
            this.confirmDialog = { open: true, label: 'Delete', message: '', ...detail };
        },
        openReport(detail) {
            this.reportModal.type = detail.type;
            this.reportModal.id = detail.id;
            this.reportModal.label = detail.label || 'Item';
            this.reportModal.open = true;
        }
    };
}

/** Tab state that is mirrored to ?tab= so refresh, Back and shared links keep the tab. */
function urlTab(initial) {
    return {
        tab: initial,
        init() {
            this.$watch('tab', (value) => {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', value);
                history.replaceState(null, '', url);
            });
        },
    };
}

function searchSuggest(cfg) {
    return {
        url: cfg.url,
        query: cfg.initial || '',
        items: [],
        open: false,
        loading: false,
        searched: false,
        activeIndex: -1,
        async fetchResults() {
            const q = this.query.trim();
            if (q.length < 1) {
                this.items = [];
                this.open = false;
                this.searched = false;
                return;
            }
            this.loading = true;
            this.open = true;
            try {
                const url = new URL(this.url, window.location.origin);
                url.searchParams.set('q', q);
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                this.items = Array.isArray(data.results) ? data.results : [];
                this.searched = true;
                this.activeIndex = -1;
            } catch (e) {
                this.items = [];
            } finally {
                this.loading = false;
            }
        },
        move(step) {
            if (!this.open || this.items.length === 0) return;
            this.activeIndex = (this.activeIndex + step + this.items.length) % this.items.length;
        }
    };
}

Object.assign(window, { yomikaShell, urlTab, searchSuggest });
