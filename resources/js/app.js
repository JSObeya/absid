import './bootstrap';
import Chart from 'chart.js/auto';
import { createIcons, icons } from 'lucide';

window.Chart = Chart;
window.renderLucideIcons = () => {
    createIcons({ icons });
};

window.toggleAbsidTheme = () => {
    const html = document.documentElement;
    const next = html.classList.contains('dark') ? 'light' : 'dark';
    html.classList.toggle('dark', next === 'dark');
    localStorage.setItem('absid-theme', next);
};

document.addEventListener('DOMContentLoaded', () => {
    window.renderLucideIcons();
});

document.addEventListener('livewire:navigated', () => {
    window.renderLucideIcons();
});

function attachContentEditors() {
    for (const field of document.querySelectorAll('textarea[data-rich-editor]')) {
        if (field.dataset.ready) continue;
        field.dataset.ready = 'true';
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'underline text-sm py-2';
        button.textContent = 'Open formatting tools';
        field.before(button);
        button.addEventListener('click', async () => {
            button.disabled = true;
            try {
                const { mount } = await import('./editor');
                mount(field);
                button.remove();
            } catch {
                button.textContent = 'Retry formatting tools';
                button.disabled = false;
            }
        });
    }
}
document.addEventListener('DOMContentLoaded', attachContentEditors);
document.addEventListener('livewire:navigated', attachContentEditors);

window.absidApplicationWizard = (config) => ({
    step: Number(config.initialStep || 1),
    lastFocusedField: config.lastFocusedField || '',
    canEdit: Boolean(config.canEdit),
    autosaveUrl: config.autosaveUrl || '',
    storageKey: config.storageKey || '',
    serverSavedAtMs: config.serverSavedAtIso ? Date.parse(config.serverSavedAtIso) : 0,
    lastSavedText: config.initialSavedText || '',
    stepLabels: config.stepLabels || {},
    saveStatus: config.initialSavedText ? 'saved' : 'idle',
    resumedBanner: Boolean(config.initialSavedText && config.canEdit),
    resumedFromOffline: false,
    dirty: false,
    debounceTimer: null,
    saving: false,

    init() {
        if (!this.canEdit) {
            if (this.storageKey) {
                try { localStorage.removeItem(this.storageKey); } catch {}
            }
            return;
        }

        const restoredOffline = this.restoreOfflineIfNewer();
        if (restoredOffline) {
            this.resumedBanner = true;
            this.resumedFromOffline = true;
            this.dirty = true;
            this.saveStatus = 'offline';
        }

        this.syncUrlStep(this.step);

        this.$nextTick(() => {
            this.focusResumedField();
            if (restoredOffline) {
                this.saveToServer();
            }
        });

        window.addEventListener('pagehide', () => {
            this.saveLocal();
            if (this.dirty) {
                this.beaconSave();
            }
        });
    },

    currentStepLabel() {
        return this.stepLabels[this.step] || `Step ${this.step}`;
    },

    syncUrlStep(stepNum) {
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('step', String(stepNum));
            window.history.replaceState({}, '', url.toString());
        } catch {}
    },

    goToStep(nextStep) {
        const target = Math.min(5, Math.max(1, Number(nextStep)));
        this.step = target;
        this.syncUrlStep(target);
        if (this.canEdit) {
            this.dirty = true;
            this.saveLocal();
            this.saveToServer();
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    },

    trackFocus(event) {
        if (!this.canEdit || !event?.target?.name) return;
        const name = String(event.target.name);
        if (['_token', '_official_form_fields', 'photo', 'last_step', 'last_focused_field'].includes(name)) {
            return;
        }
        this.lastFocusedField = name;
        this.saveLocal();
    },

    onFieldChange(event) {
        if (!this.canEdit) return;
        if (event?.target?.name && event.target.name !== 'photo') {
            this.trackFocus(event);
        }
        this.dirty = true;
        this.saveStatus = 'saving';
        this.saveLocal();
        clearTimeout(this.debounceTimer);
        this.debounceTimer = setTimeout(() => this.saveToServer(), 1200);
    },

    collectFormPayload() {
        const form = this.$refs.draftForm;
        const fields = {};
        if (!form) return fields;

        const fd = new FormData(form);
        for (const [key, value] of fd.entries()) {
            if (key === '_token' || key === 'photo' || value instanceof File) continue;
            if (key.endsWith('[]')) {
                if (!Array.isArray(fields[key])) fields[key] = [];
                fields[key].push(value);
            } else {
                fields[key] = value;
            }
        }
        fields.last_step = String(this.step);
        fields.last_focused_field = this.lastFocusedField || '';
        return fields;
    },

    saveLocal() {
        if (!this.canEdit || !this.storageKey) return;
        try {
            const snapshot = {
                step: this.step,
                lastFocusedField: this.lastFocusedField,
                savedAtMs: Date.now(),
                fields: this.collectFormPayload(),
            };
            localStorage.setItem(this.storageKey, JSON.stringify(snapshot));
        } catch {}
    },

    restoreOfflineIfNewer() {
        if (!this.storageKey || !this.$refs.draftForm) return false;
        try {
            const raw = localStorage.getItem(this.storageKey);
            if (!raw) return false;
            const snapshot = JSON.parse(raw);
            if (!snapshot || !snapshot.savedAtMs || snapshot.savedAtMs <= this.serverSavedAtMs + 2000) {
                return false;
            }

            const form = this.$refs.draftForm;
            const fields = snapshot.fields || {};

            // Reset checkbox groups first so unchecked boxes stay unchecked
            form.querySelectorAll('input[type="checkbox"][name$="[]"]').forEach((cb) => {
                cb.checked = false;
            });

            for (const [name, val] of Object.entries(fields)) {
                if (['_token', '_official_form_fields', 'last_step', 'last_focused_field', 'photo'].includes(name)) continue;
                const matches = form.querySelectorAll(`[name="${CSS.escape(name)}"]`);
                if (!matches.length) continue;

                if (Array.isArray(val)) {
                    matches.forEach((el) => {
                        if (el.type === 'checkbox') el.checked = val.includes(el.value);
                    });
                } else {
                    matches.forEach((el) => {
                        if (el.type === 'radio') {
                            el.checked = el.value === String(val);
                        } else if (el.type !== 'file' && el.type !== 'checkbox') {
                            el.value = String(val);
                        }
                    });
                }
            }

            const params = new URLSearchParams(window.location.search);
            if (!params.has('step') && snapshot.step >= 1 && snapshot.step <= 5) {
                this.step = Number(snapshot.step);
            }
            if (snapshot.lastFocusedField) {
                this.lastFocusedField = String(snapshot.lastFocusedField);
            }
            return true;
        } catch {
            return false;
        }
    },

    focusResumedField() {
        if (!this.canEdit || !this.lastFocusedField) return;
        try {
            const form = this.$refs.draftForm;
            if (!form) return;
            const el = form.querySelector(`[name="${CSS.escape(this.lastFocusedField)}"]`);
            if (!el || el.offsetParent === null) return;
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            el.focus({ preventScroll: true });
            el.classList.add('ring-2', 'ring-[#16A34A]', 'ring-offset-2');
            setTimeout(() => el.classList.remove('ring-2', 'ring-[#16A34A]', 'ring-offset-2'), 2200);
        } catch {}
    },

    buildFormData() {
        const form = this.$refs.draftForm;
        const fd = new FormData();
        if (form) {
            for (const [key, value] of new FormData(form).entries()) {
                if (key === 'photo' || value instanceof File) continue;
                fd.append(key, value);
            }
        }
        fd.set('last_step', String(this.step));
        fd.set('last_focused_field', this.lastFocusedField || '');
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (token) fd.set('_token', token);
        return fd;
    },

    async saveToServer() {
        if (!this.canEdit || !this.autosaveUrl || this.saving) return;
        this.saving = true;
        this.saveStatus = 'saving';
        try {
            const resp = await fetch(this.autosaveUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: this.buildFormData(),
                credentials: 'same-origin',
            });
            if (resp.ok) {
                const data = await resp.json();
                this.dirty = false;
                this.saveStatus = 'saved';
                this.lastSavedText = data.saved_at || this.lastSavedText;
                if (data.saved_at_iso) {
                    this.serverSavedAtMs = Date.parse(data.saved_at_iso);
                }
                this.resumedFromOffline = false;
            } else {
                this.saveStatus = 'offline';
            }
        } catch {
            this.saveStatus = 'offline';
        } finally {
            this.saving = false;
        }
    },

    beaconSave() {
        if (!this.canEdit || !this.autosaveUrl || typeof navigator.sendBeacon !== 'function') return;
        try {
            navigator.sendBeacon(this.autosaveUrl, this.buildFormData());
        } catch {}
    },

    clearLocalDraft() {
        if (!this.storageKey) return;
        try { localStorage.removeItem(this.storageKey); } catch {}
    },
});
