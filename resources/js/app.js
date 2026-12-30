import './bootstrap';

// registers the <cropper-*> web components of cropper.js
import 'cropperjs';

document.addEventListener('alpine:init', () => {
    // The dark band at the top of the start page: while scrolling, its
    // background (x-ref="background") lags behind, so the title and the
    // filters move over it. Off for those who prefer reduced motion.
    Alpine.data('parallax', () => ({
        scroller: null,
        frame: null,
        onScroll: null,
        init() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            // the content scrolls within <main>, see layouts.app
            this.scroller = this.$el.closest('main') ?? window;
            this.onScroll = () => {
                if (this.frame) {
                    return;
                }
                this.frame = requestAnimationFrame(() => {
                    this.frame = null;
                    const y = this.scroller === window ? window.scrollY : this.scroller.scrollTop;
                    this.$refs.background.style.transform = `translateY(${Math.round(Math.min(Math.max(y, 0), 420) * 0.25)}px)`;
                });
            };
            this.scroller.addEventListener('scroll', this.onScroll, { passive: true });
        },
        destroy() {
            this.scroller?.removeEventListener('scroll', this.onScroll);
            if (this.frame) {
                cancelAnimationFrame(this.frame);
            }
        },
    }));

    // The map of the place of a job offer on its page. Loaded from the map
    // service only after consent - once, or always (kept in this browser).
    Alpine.data('jobMap', (options) => ({
        map: null,
        loaded: false,
        always: false,
        init() {
            try {
                this.always = localStorage.getItem('jobs.maps') === 'always';
            } catch (e) {
                // no storage: asked every time
            }
            if (this.always) {
                this.load();
            }
        },
        async load() {
            if (this.always) {
                try {
                    localStorage.setItem('jobs.maps', 'always');
                } catch (e) {
                    // no storage: asked every time
                }
            }
            this.loaded = true;
            await this.$nextTick();
            const { createMap } = await import('./map.js');
            this.map = createMap(this.$refs.map, options);
        },
        forget() {
            this.always = false;
            try {
                localStorage.removeItem('jobs.maps');
            } catch (e) {
                // nothing kept
            }
        },
        destroy() {
            this.map?.remove();
        },
    }));

    // The ALTCHA widget (x-ref="widget"). It solves its challenge when the form
    // is sent - by itself only the first time: after an error, or once the
    // solution has expired, it has to be reset before.
    Alpine.data('captcha', () => ({
        init() {
            import('./captcha.js');
        },
        renew(event) {
            if (event.target.contains(this.$el) && ['error', 'expired'].includes(this.$refs.widget.getState?.())) {
                this.reset();
            }
        },
        reset() {
            this.$refs.widget.reset?.();
        },
    }));

    // Square crop of an uploaded logo: keeps the selection on the image and
    // sends its position in the pixels of the original image to Livewire,
    // which crops the uploaded file itself (see App\Livewire\Profile\Logo)
    Alpine.data('logoCropper', () => ({
        saving: false,
        initCropper() {
            const selection = this.$refs.selection;
            let clamping = false;

            // cropper.js 2 has no built-in way to keep the selection on the image
            selection.addEventListener('change', (event) => {
                if (clamping) {
                    return;
                }

                const imageRect = this.$refs.canvas.querySelector('cropper-image').getBoundingClientRect();
                const canvasRect = this.$refs.canvas.getBoundingClientRect();

                if (imageRect.width === 0 || imageRect.height === 0) {
                    return;
                }

                const minX = imageRect.left - canvasRect.left;
                const minY = imageRect.top - canvasRect.top;
                let { x, y, width, height } = event.detail;

                // shrink both sides alike, so the selection stays square
                const scale = Math.min(1, imageRect.width / width, imageRect.height / height);
                width *= scale;
                height *= scale;
                x = Math.min(Math.max(x, minX), minX + imageRect.width - width);
                y = Math.min(Math.max(y, minY), minY + imageRect.height - height);

                if (x !== event.detail.x || y !== event.detail.y || width !== event.detail.width || height !== event.detail.height) {
                    event.preventDefault();
                    clamping = true;
                    selection.$change(x, y, width, height);
                    clamping = false;
                }
            });
        },
        save() {
            if (this.saving) {
                return;
            }
            this.saving = true;

            const selection = this.$refs.selection;
            const image = this.$refs.canvas.querySelector('cropper-image');
            const imageRect = image.getBoundingClientRect();
            const canvasRect = this.$refs.canvas.getBoundingClientRect();
            const scale = image.$image.naturalWidth / imageRect.width;

            this.$wire.saveLogo(
                Math.max(0, Math.round((selection.x - (imageRect.left - canvasRect.left)) * scale)),
                Math.max(0, Math.round((selection.y - (imageRect.top - canvasRect.top)) * scale)),
                Math.round(selection.width * scale),
            ).finally(() => {
                this.saving = false;
            });
        },
    }));
});

// Flux leaves the editable area of its rich text editor without a name:
// give it the one of the field's visible label (or the editor's aria-label)
let labelling = false;
function labelEditors() {
    labelling = false;
    document.querySelectorAll('ui-editor').forEach((editor) => {
        const area = editor.querySelector('.ProseMirror[contenteditable]');
        if (!area || area.hasAttribute('aria-labelledby') || area.hasAttribute('aria-label')) {
            return;
        }

        const label = editor.closest('[data-flux-field]')?.querySelector('[data-flux-label]');
        if (label) {
            label.id ||= `editor-label-${Math.random().toString(36).slice(2)}`;
            area.setAttribute('aria-labelledby', label.id);
        } else if (editor.getAttribute('aria-label')) {
            area.setAttribute('aria-label', editor.getAttribute('aria-label'));
        }
    });
}
new MutationObserver(() => {
    if (!labelling) {
        labelling = true;
        requestAnimationFrame(labelEditors);
    }
}).observe(document.documentElement, { childList: true, subtree: true });

// A pasted address loses the part shown in front of its input right away -
// like App\Support\Links::strip(), which does the same on the server
function stripLinkPrefix(prefix, value) {
    const path = prefix.replace(/^https:\/\/(www\.)?/i, '');
    const escaped = path.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const pattern = new RegExp(`^(https?://)?${path === '' ? '' : `(www\\.)?${escaped}`}`, 'i');
    const stripped = value.trim().replace(pattern, '');

    // a handle needs no trailing slash
    return path === '' ? stripped : stripped.replace(/\/+$/, '');
}

document.addEventListener('paste', (event) => {
    const input = event.target.closest?.('input[data-link-prefix]');
    const text = event.clipboardData?.getData('text');
    if (!input || !text) {
        return;
    }

    event.preventDefault();
    const stripped = stripLinkPrefix(input.dataset.linkPrefix, text);
    // replace the selection, like a normal paste would
    input.setRangeText(stripped, input.selectionStart ?? input.value.length, input.selectionEnd ?? input.value.length, 'end');
    input.dispatchEvent(new Event('input', { bubbles: true }));
});

