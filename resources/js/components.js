/**
 * Alpine components used by individual pages (library progress, glass tuner, collection board).
 */
function progressWidget(initial) {
    return {
        url: initial.url,
        favUrl: initial.favUrl,
        metric: initial.metric,
        unit: initial.unit,
        value: initial.value,
        inputVal: initial.value,
        total: initial.total,
        percent: initial.percent,
        statusLabel: initial.statusLabel,
        statusColor: initial.statusColor,
        isFavorite: initial.isFavorite,
        busy: false,
        async step(delta) {
            return this.setVal(this.value + delta);
        },
        async setVal(target) {
            const numeric = parseInt(target, 10);
            if (isNaN(numeric) || numeric < 0 || (this.total !== null && numeric > this.total)) {
                this.inputVal = this.value;
                return;
            }
            if (this.busy || numeric === this.value) return;
            this.busy = true;
            const prev = this.value;
            this.value = numeric;
            this.inputVal = numeric;
            if (this.total) this.percent = Math.min(100, Math.round((numeric / this.total) * 100));
            try {
                const res = await fetch(this.url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({ metric: this.metric, value: numeric })
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Could not update progress');
                this.value = data.value;
                this.inputVal = data.value;
                this.percent = data.percent;
                this.statusLabel = data.status_label;
                this.statusColor = data.status_color_class;
                window.dispatchEvent(new CustomEvent('yomika-toast', { detail: { message: data.message, type: 'success' } }));
            } catch (e) {
                this.value = prev;
                this.inputVal = prev;
                window.dispatchEvent(new CustomEvent('yomika-toast', { detail: { message: e.message || 'Update failed', type: 'error' } }));
            } finally {
                this.busy = false;
            }
        },
        async toggleFav() {
            const prev = this.isFavorite;
            this.isFavorite = !prev;
            try {
                const res = await fetch(this.favUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    }
                });
                if (!res.ok) throw new Error('Failed');
            } catch (e) {
                this.isFavorite = prev;
                window.dispatchEvent(new CustomEvent('yomika-toast', { detail: { message: 'Could not update favorite. Try again.', type: 'error' } }));
            }
        }
    };
}

function glassTuner() {
    return {
        cfg: window.yomikaGlass.load(),
        sync() {
            window.yomikaGlass.apply(this.cfg);
        },
        reset() {
            this.cfg = window.yomikaGlass.reset();
            window.dispatchEvent(new CustomEvent('yomika-toast', { detail: { message: 'Glass tuner reset to defaults.', type: 'info' } }));
        }
    };
}

function collectionBoard(cfg) {
    return {
        items: cfg.items,
        reorderUrl: cfg.reorderUrl,
        canEdit: cfg.canEdit,
        dragIndex: null,
        saving: false,
        dragStart(idx) {
            if (!this.canEdit) return;
            this.dragIndex = idx;
        },
        dragOver(idx) {
            if (!this.canEdit || this.dragIndex === null || this.dragIndex === idx) return;
            const moved = this.items.splice(this.dragIndex, 1)[0];
            this.items.splice(idx, 0, moved);
            this.dragIndex = idx;
        },
        drop() {
            if (!this.canEdit) return;
            this.dragIndex = null;
            this.save();
        },
        move(idx, step) {
            const target = idx + step;
            if (!this.canEdit || target < 0 || target >= this.items.length) return;
            const [moved] = this.items.splice(idx, 1);
            this.items.splice(target, 0, moved);
            this.save();
        },
        async save() {
            this.saving = true;
            try {
                const res = await fetch(this.reorderUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({ title_ids: this.items.map(i => i.id) })
                });
                if (!res.ok) throw new Error('Could not save order');
                window.dispatchEvent(new CustomEvent('yomika-toast', { detail: { message: 'Collection order saved.', type: 'success' } }));
            } catch (e) {
                window.dispatchEvent(new CustomEvent('yomika-toast', { detail: { message: e.message, type: 'error' } }));
            } finally {
                this.saving = false;
            }
        }
    };
}

Object.assign(window, { progressWidget, glassTuner, collectionBoard });
