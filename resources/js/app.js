import './bootstrap';
import Chart from 'chart.js/auto';
import { createIcons, icons } from 'lucide';

window.Chart = Chart;
window.renderLucideIcons = () => {
    createIcons({ icons });
};

const syncThemeToggleButtons = () => {
    const isDark = document.documentElement.classList.contains('dark');
    for (const btn of document.querySelectorAll('[data-theme-toggle]')) {
        btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    }
};

window.toggleAbsidTheme = () => {
    const html = document.documentElement;
    const next = html.classList.contains('dark') ? 'light' : 'dark';
    html.classList.toggle('dark', next === 'dark');
    localStorage.setItem('absid-theme', next);
    syncThemeToggleButtons();
};

document.addEventListener('DOMContentLoaded', () => {
    window.renderLucideIcons();
    syncThemeToggleButtons();
});

document.addEventListener('livewire:navigated', () => {
    window.renderLucideIcons();
    syncThemeToggleButtons();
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

function formatFileSize(bytes) {
    if (!Number.isFinite(bytes) || bytes <= 0) return '0 KB';
    if (bytes < 1024 * 1024) return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function enhanceFileInputs() {
    for (const input of document.querySelectorAll('input[type="file"]')) {
        if (input.dataset.absidFileEnhanced || input.disabled) continue;
        input.dataset.absidFileEnhanced = 'true';

        const wrap = document.createElement('div');
        wrap.className = 'absid-file-wrap';

        const dropzone = document.createElement('div');
        dropzone.className = 'absid-file-dropzone';
        dropzone.setAttribute('role', 'button');
        dropzone.setAttribute('tabindex', '0');
        dropzone.setAttribute('aria-label', 'Choose file or drag and drop');

        const btn = document.createElement('span');
        btn.className = 'absid-file-btn';
        btn.textContent = input.multiple ? 'Choose Files' : 'Choose File';

        const thumb = document.createElement('img');
        thumb.className = 'absid-file-thumb hidden';
        thumb.alt = 'Selected file preview';

        const status = document.createElement('span');
        status.className = 'absid-file-status';
        const idleText = input.multiple ? 'or drag & drop files here' : 'or drag & drop file here';
        status.textContent = idleText;

        const clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.className = 'absid-file-clear hidden';
        clearBtn.textContent = 'Clear';

        dropzone.append(btn, thumb, status, clearBtn);
        input.parentNode.insertBefore(wrap, input);
        wrap.append(input, dropzone);
        input.classList.add('sr-only');

        let objectUrl = null;
        let openingTimer = null;

        const resetOpeningState = () => {
            clearTimeout(openingTimer);
            btn.textContent = input.multiple ? 'Choose Files' : 'Choose File';
            if (!input.files || input.files.length === 0) {
                status.textContent = idleText;
                status.classList.remove('has-file');
            }
        };

        const renderSelection = () => {
            clearTimeout(openingTimer);
            btn.textContent = input.multiple ? 'Change Files' : 'Change File';

            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = null;
            }

            const files = input.files;
            if (!files || files.length === 0) {
                btn.textContent = input.multiple ? 'Choose Files' : 'Choose File';
                status.textContent = idleText;
                status.classList.remove('has-file');
                thumb.classList.add('hidden');
                clearBtn.classList.add('hidden');
                return;
            }

            if (files.length === 1) {
                const f = files[0];
                status.textContent = `${f.name} (${formatFileSize(f.size)})`;
                if (f.type && f.type.startsWith('image/')) {
                    objectUrl = URL.createObjectURL(f);
                    thumb.src = objectUrl;
                    thumb.classList.remove('hidden');
                } else {
                    thumb.classList.add('hidden');
                }
            } else {
                const totalBytes = Array.from(files).reduce((sum, f) => sum + (f.size || 0), 0);
                status.textContent = `${files.length} files selected (${formatFileSize(totalBytes)})`;
                thumb.classList.add('hidden');
            }

            status.classList.add('has-file');
            clearBtn.classList.remove('hidden');
        };

        const openPicker = (event) => {
            event.preventDefault();
            event.stopPropagation();

            btn.innerHTML = '<span class="absid-spinner" aria-hidden="true"></span> Opening…';
            if (!input.files || input.files.length === 0) {
                status.textContent = 'Opening file explorer…';
            }

            const onWindowFocus = () => {
                window.removeEventListener('focus', onWindowFocus);
                openingTimer = setTimeout(() => {
                    if (!input.files || input.files.length === 0) {
                        resetOpeningState();
                    } else {
                        renderSelection();
                    }
                }, 350);
            };
            window.addEventListener('focus', onWindowFocus, { once: true });

            requestAnimationFrame(() => input.click());
        };

        dropzone.addEventListener('click', (event) => {
            if (event.target === clearBtn) return;
            openPicker(event);
        });

        dropzone.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                openPicker(event);
            }
        });

        clearBtn.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            input.value = '';
            renderSelection();
        });

        input.addEventListener('change', renderSelection);
        input.addEventListener('cancel', resetOpeningState);

        dropzone.addEventListener('dragover', (event) => {
            event.preventDefault();
            dropzone.classList.add('is-dragover');
        });
        dropzone.addEventListener('dragleave', () => {
            dropzone.classList.remove('is-dragover');
        });
        dropzone.addEventListener('drop', (event) => {
            event.preventDefault();
            dropzone.classList.remove('is-dragover');
            const dropped = event.dataTransfer?.files;
            if (!dropped || dropped.length === 0) return;

            try {
                const dt = new DataTransfer();
                const limit = input.multiple ? dropped.length : 1;
                for (let i = 0; i < limit; i++) {
                    dt.items.add(dropped[i]);
                }
                input.files = dt.files;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            } catch {
                // Fallback if browser blocks programmatic DataTransfer assignment
            }
        });
    }
}

function initAbsidActivityIndicators() {
    if (window.__absidActivityInitialized) return;
    window.__absidActivityInitialized = true;

    let activeCount = 0;
    let barTimer = null;
    let pillTimer = null;
    let safetyTimer = null;
    let currentWidth = 0;

    const getElements = () => ({
        bar: document.getElementById('absid-progress-bar'),
        pill: document.getElementById('absid-activity-pill'),
        label: document.getElementById('absid-activity-label'),
    });

    const resetDisabledButtons = () => {
        for (const btn of document.querySelectorAll('button[data-absid-original-html]')) {
            btn.innerHTML = btn.dataset.absidOriginalHtml;
            delete btn.dataset.absidOriginalHtml;
            btn.disabled = false;
            btn.classList.remove('opacity-75', 'cursor-wait');
        }
        for (const form of document.querySelectorAll('form[data-absid-submitting="true"]')) {
            delete form.dataset.absidSubmitting;
        }
    };

    const start = (message = 'Loading…', { immediatePill = false } = {}) => {
        activeCount += 1;
        const { bar, pill, label } = getElements();

        if (label && message) {
            label.textContent = message;
        }

        if (bar) {
            clearInterval(barTimer);
            currentWidth = Math.max(currentWidth, 22);
            bar.classList.add('is-active');
            bar.style.width = `${currentWidth}%`;
            barTimer = setInterval(() => {
                currentWidth = Math.min(88, currentWidth + (90 - currentWidth) * 0.14);
                bar.style.width = `${currentWidth}%`;
            }, 220);
        }

        if (pill) {
            clearTimeout(pillTimer);
            if (immediatePill) {
                pill.classList.add('is-visible');
            } else {
                pillTimer = setTimeout(() => {
                    if (activeCount > 0) {
                        pill.classList.add('is-visible');
                    }
                }, 140);
            }
        }

        clearTimeout(safetyTimer);
        safetyTimer = setTimeout(() => {
            done(true);
        }, 18000);
    };

    const done = (force = false) => {
        activeCount = force ? 0 : Math.max(0, activeCount - 1);
        if (activeCount > 0) return;

        clearInterval(barTimer);
        clearTimeout(pillTimer);
        clearTimeout(safetyTimer);

        const { bar, pill } = getElements();
        if (bar && bar.classList.contains('is-active')) {
            bar.style.width = '100%';
            setTimeout(() => {
                bar.classList.remove('is-active');
                setTimeout(() => {
                    if (activeCount === 0) {
                        currentWidth = 0;
                        bar.style.width = '0%';
                    }
                }, 200);
            }, 140);
        } else {
            currentWidth = 0;
        }

        if (pill) {
            pill.classList.remove('is-visible');
        }

        if (force) {
            resetDisabledButtons();
        }
    };

    window.AbsidActivity = { start, done };

    const isDownloadOrExternalLink = (anchor) => {
        if (!anchor || anchor.hasAttribute('download') || anchor.hasAttribute('data-no-spinner')) return true;
        const target = (anchor.getAttribute('target') || '').toLowerCase();
        if (target && target !== '_self') return true;

        const rawHref = (anchor.getAttribute('href') || '').trim();
        if (!rawHref || rawHref.startsWith('#') || /^(mailto:|tel:|javascript:)/i.test(rawHref)) return true;

        try {
            const url = new URL(anchor.href, window.location.origin);
            if (url.origin !== window.location.origin) return true;
            if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return true;
            if (/\.(pdf|csv|svg|zip|docx|xlsx)$/i.test(url.pathname)) return true;
            if (/\/(download|export|preview)(\/|$)/i.test(url.pathname)) return true;
            return false;
        } catch {
            return true;
        }
    };

    // 1. Page navigation clicks on internal links
    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        const anchor = event.target?.closest?.('a[href]');
        if (!anchor || isDownloadOrExternalLink(anchor)) return;

        start('Loading page…', { immediatePill: false });
    });

    // 2. All form submissions (GET filters, POST actions, and file uploads)
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;
        if (form.hasAttribute('data-no-spinner')) return;

        const target = (form.getAttribute('target') || '').toLowerCase();
        if (target && target !== '_self') return;

        const actionUrl = (form.getAttribute('action') || '').trim();
        if (/\.(pdf|csv|svg|zip|docx|xlsx)(\?|$)/i.test(actionUrl)) return;

        if (form.dataset.absidSubmitting === 'true') {
            event.preventDefault();
            return;
        }
        form.dataset.absidSubmitting = 'true';

        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        const hasFiles = Array.from(form.querySelectorAll('input[type="file"]'))
            .some((el) => el.files && el.files.length > 0);

        const activityLabel = hasFiles
            ? 'Uploading & saving…'
            : (method === 'GET' ? 'Loading results…' : 'Processing request…');

        const submitBtn = (event.submitter instanceof HTMLButtonElement)
            ? event.submitter
            : form.querySelector('button[type="submit"]:not([disabled]), button:not([type]):not([disabled])');

        if (submitBtn && !submitBtn.dataset.absidOriginalHtml) {
            const btnLabel = submitBtn.dataset.loadingText || (hasFiles
                ? 'Uploading & saving…'
                : (method === 'GET' ? 'Loading…' : 'Processing…'));

            submitBtn.dataset.absidOriginalHtml = submitBtn.innerHTML;
            submitBtn.classList.add('opacity-75', 'cursor-wait');
            submitBtn.textContent = '';
            const spinEl = document.createElement('span');
            spinEl.className = 'absid-spinner';
            spinEl.setAttribute('aria-hidden', 'true');
            const txtEl = document.createElement('span');
            txtEl.textContent = ` ${btnLabel}`;
            submitBtn.append(spinEl, txtEl);

            // Defer disabling by 1 tick so the browser still submits button[name][value] pairs
            setTimeout(() => {
                submitBtn.disabled = true;
            }, 0);
        }

        start(activityLabel, { immediatePill: method !== 'GET' || hasFiles });
    });

    // 3. Reset cleanly on browser Back/Forward cache restores & Livewire transitions
    window.addEventListener('pageshow', () => {
        done(true);
        resetDisabledButtons();
    });

    document.addEventListener('livewire:navigate', () => start('Loading page…'));
    document.addEventListener('livewire:navigated', () => {
        done(true);
        resetDisabledButtons();
    });

    document.addEventListener('livewire:init', () => {
        if (window.Livewire && typeof window.Livewire.hook === 'function') {
            window.Livewire.hook('commit', ({ respond }) => {
                start('Updating…', { immediatePill: false });
                respond(() => done());
            });
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    enhanceFileInputs();
    initAbsidActivityIndicators();
});
document.addEventListener('livewire:navigated', () => {
    enhanceFileInputs();
    initAbsidActivityIndicators();
});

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
