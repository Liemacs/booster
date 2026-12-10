/**
 * Image upload — `x-data="imageUpload"` (<x-forms.image-upload>).
 *
 * The picked (or dropped) image shows at once from memory
 * (URL.createObjectURL); when Livewire has uploaded it, the server's
 * temporaryUrl() preview has replaced the markup and the local copy is
 * released.
 */
import { fileDrop } from './file-drop';

export default () =>
    fileDrop({
        localUrl: null,

        setup() {
            this.inputEl.addEventListener('change', () => this.showLocal());
        },

        showLocal() {
            const file = this.inputEl.files?.[0];
            if (!file || !file.type.startsWith('image/')) return;

            this.release();
            this.localUrl = URL.createObjectURL(file);
        },

        release() {
            if (this.localUrl) URL.revokeObjectURL(this.localUrl);
            this.localUrl = null;
        },

        onUploaded() {
            this.release();
        },

        onUploadEnded() {
            this.release();
        },

        destroy() {
            this.release();
        },

        /** Remove without a `remove` method: the temporary upload is dropped from the model. */
        clearModel() {
            this.release();
            this.$wire.$set(this.model, null);
        },

        get overlayShown() {
            return this.dragging || this.uploading;
        },

        get hasLocal() {
            return this.localUrl !== null;
        },
    });
