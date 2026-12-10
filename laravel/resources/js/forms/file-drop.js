/**
 * File drop base for <x-forms.file-upload> and <x-forms.image-upload>.
 *
 * The real <input type="file" wire:model="…"> does the uploading; this
 * only helps it:
 *   - dropped files are handed to that input through a DataTransfer, so
 *     Livewire uploads them exactly like picked ones (multiple ones append);
 *   - files that do not match data-accept, are larger than data-max-size
 *     (KB) or go past data-max-files are held back at once, with a message,
 *     before any upload (the server validates again);
 *   - the dragging state survives moving over child elements (depth count);
 *   - Livewire's upload events drive the progress bar, the cancel button
 *     and an announcement when the upload is done.
 */
import { announce } from '../components/live-announcer';
import { extend } from '../core/floating';
import { choice } from '../core/i18n';

function hasFiles(event) {
    return [...(event.dataTransfer?.types ?? [])].includes('Files');
}

function humanSize(kilobytes) {
    return kilobytes >= 1024 ? `${Math.round((kilobytes / 1024) * 10) / 10} MB` : `${kilobytes} KB`;
}

export function fileDrop(component) {
    const base = {
        dragging: false,
        depth: 0,
        uploading: false,
        progress: 0,
        rejected: [],
        failed: false,
        accept: [],
        maxSize: 0,
        maxFiles: Infinity,
        model: null,
        inputEl: null,
        handingOver: false,

        init() {
            const { accept, maxSize, maxFiles, model } = this.$el.dataset;
            this.accept = (accept ?? '')
                .split(',')
                .map((token) => token.trim().toLowerCase())
                .filter(Boolean);
            this.maxSize = Number(maxSize) || 0;
            this.maxFiles = Number(maxFiles) || Infinity;
            this.model = model ?? null;
            // Kept here: methods called from list items must not depend on the element that called.
            this.inputEl = this.$el.querySelector('input[type="file"]');
            this.setup?.();
        },

        dragEnter(event) {
            if (!hasFiles(event)) return;
            this.depth++;
            this.dragging = true;
        },

        dragLeave() {
            this.depth = Math.max(0, this.depth - 1);
            if (this.depth === 0) this.dragging = false;
        },

        dragOver(event) {
            if (!hasFiles(event)) return;
            event.preventDefault();
            event.dataTransfer.dropEffect = 'copy';
        },

        drop(event) {
            if (!hasFiles(event)) return;
            event.preventDefault();
            this.depth = 0;
            this.dragging = false;
            if (this.inputEl.disabled) return;

            const accepted = this.check([...event.dataTransfer.files]);
            if (!accepted.length) return;

            const transfer = new DataTransfer();
            accepted.forEach((file) => transfer.items.add(file));
            this.inputEl.files = transfer.files;

            this.handingOver = true;
            this.inputEl.dispatchEvent(new Event('change', { bubbles: true }));
            this.handingOver = false;
        },

        /** Capture phase on the root: runs before Livewire's own change listener on the input. */
        filterPicked(event) {
            if (event.target !== this.inputEl || this.handingOver) return;

            const picked = [...event.target.files];
            const accepted = this.check(picked);
            if (accepted.length === picked.length) return;

            if (!accepted.length) {
                event.stopPropagation();
                event.target.value = '';
                return;
            }

            const transfer = new DataTransfer();
            accepted.forEach((file) => transfer.items.add(file));
            event.target.files = transfer.files;
        },

        /** The files that may be uploaded; the others are listed in `rejected`. */
        check(files) {
            const texts = this.$root.dataset;
            const multiple = this.inputEl.multiple;
            const present = Number(this.$root.dataset.count ?? 0);
            const room = multiple ? Math.max(0, this.maxFiles - present) : 1;
            const accepted = [];
            this.rejected = [];
            this.failed = false;

            for (const file of multiple ? files : files.slice(0, 1)) {
                if (this.accept.length && !this.matches(file)) {
                    this.rejected.push(texts.wrongType.replace(':name', file.name));
                } else if (this.maxSize && file.size > this.maxSize * 1024) {
                    this.rejected.push(
                        texts.tooLarge.replace(':name', file.name).replace(':size', humanSize(this.maxSize)),
                    );
                } else if (accepted.length >= room) {
                    this.rejected.push(choice(texts.tooMany, room));
                    break;
                } else {
                    accepted.push(file);
                }
            }

            return accepted;
        },

        matches(file) {
            const name = file.name.toLowerCase();
            const type = (file.type || '').toLowerCase();

            return this.accept.some((token) => {
                if (token.startsWith('.')) return name.endsWith(token);
                if (token.endsWith('/*')) return type.startsWith(token.slice(0, -1));
                return type === token;
            });
        },

        uploadStarted() {
            this.uploading = true;
            this.progress = 0;
            this.failed = false;
        },

        uploadProgress(event) {
            this.progress = event.detail.progress;
        },

        uploadFinished() {
            this.uploading = false;
            this.progress = 100;
            this.onUploaded?.();
            announce(this.$root.dataset.uploaded);
        },

        uploadFailed() {
            this.uploading = false;
            this.failed = true;
            this.onUploadEnded?.();
        },

        uploadCancelled() {
            this.uploading = false;
            this.onUploadEnded?.();
        },

        cancel() {
            this.$wire.$cancelUpload(this.model);
        },

        /** A file uploaded in this session (temporary): Livewire removes it from the model. */
        removeTemporary(event) {
            this.$wire.$removeUpload(this.model, event.currentTarget.dataset.file);
        },

        /** A file stored earlier: the component's own method (the `remove` prop) decides. */
        removeStored(event) {
            this.$wire.call(this.$root.dataset.remove, event.currentTarget.dataset.file);
        },

        browse() {
            this.inputEl.click();
        },

        get draggingAttr() {
            return this.dragging ? '' : null;
        },

        get progressStyle() {
            return { width: `${this.progress}%` };
        },

        get progressLabel() {
            return `${this.progress}%`;
        },
    };

    return extend(base, component);
}

/** `x-data="fileUpload"` — <x-forms.file-upload>. */
export default () => fileDrop({});
