/**
 * Rich editor — `x-data="richEditor"` (<x-forms.rich-editor>).
 *
 * Progressive: the real <textarea wire:model> is the field. When the
 * editor has loaded (its own chunk, imported here on demand) the textarea
 * hides and receives the HTML after every change, so wire:model and its
 * modifiers work as for any textarea; a value set by the server is loaded
 * back into the editor. The Tiptap instance lives outside Alpine's
 * reactivity (a closure variable); `tick` counts transactions so the
 * toolbar's pressed / disabled states refresh.
 *
 * Keyboard: Alt+F10 moves to the toolbar (← → Home End inside it, Escape
 * back to the text), Ctrl/⌘+K edits the link, "/" at the start of a line
 * opens the block menu.
 */
import { choice } from '../core/i18n';
import { latinKey } from '../core/keys';
import { normalize } from './listbox';

export default () => {
    let editor = null;
    let commands = {};
    let blocks = [];
    let slashCommand = null;

    return {
        ready: false,
        tick: 0,
        words: 0,
        characters: 0,
        limit: 0,
        labels: {},
        features: [],
        model: null,
        toolIndex: 0,
        linkOpen: false,
        linkUrl: '',
        slashOpen: false,
        slashItems: [],
        slashIndex: 0,
        slashStyle: {},
        imageBusy: false,

        toggleTool: {
            ':aria-pressed'() {
                return String(this.isActive(this.$el.dataset.command));
            },
            ':tabindex'() {
                return this.toolTabindex(this.$el);
            },
            ':disabled'() {
                return !this.canRun(this.$el.dataset.command);
            },
            '@mousedown.prevent'() {},
            '@click'() {
                this.runTool(this.$el.dataset.command, this.$el);
            },
        },

        actionTool: {
            ':tabindex'() {
                return this.toolTabindex(this.$el);
            },
            ':disabled'() {
                return !this.canRun(this.$el.dataset.command);
            },
            '@mousedown.prevent'() {},
            '@click'() {
                this.runTool(this.$el.dataset.command, this.$el);
            },
        },

        async init() {
            const data = this.$el.dataset;
            const schema = JSON.parse(data.schema);
            this.labels = JSON.parse(data.labels);
            this.features = schema.features;
            this.limit = Number(data.max) || 0;
            this.model = data.model || null;

            const textarea = this.$refs.textarea;
            const module = await import('../editor/editor');
            commands = module.COMMANDS;
            blocks = module.BLOCKS;

            editor = module.createEditor({
                element: this.$refs.content,
                content: textarea.value,
                schema,
                placeholder: data.placeholder ?? '',
                limit: this.limit,
                attributes: {
                    role: 'textbox',
                    'aria-multiline': 'true',
                    'aria-label': data.label ?? '',
                    ...(data.describedby ? { 'aria-describedby': data.describedby } : {}),
                    ...('invalid' in data ? { 'aria-invalid': 'true' } : {}),
                    class: 'rich-text min-h-[inherit] px-3.5 py-3 focus:outline-none',
                },
                bubble: this.$refs.bubble,
                slash: this.slashApi(),
                onUpdate: (html) => {
                    textarea.value = html;
                    textarea.dispatchEvent(new Event('input', { bubbles: true }));
                },
                onTransaction: () => {
                    this.tick++;
                    this.count();
                },
            });

            editor.view.dom.addEventListener('keydown', (event) => this.editorKeydown(event));
            this.count();
            this.ready = true;

            // A value set by the server (reset, load) goes back into the editor.
            if (this.model && this.$el.closest('[wire\\:id]')) {
                this.$wire.$watch(this.model, (value) => this.load(value));
            }
        },

        destroy() {
            editor?.destroy();
            editor = null;
        },

        load(value) {
            const html = value ?? '';
            if (editor && html !== (editor.isEmpty ? '' : editor.getHTML())) {
                editor.commands.setContent(html, { emitUpdate: false });
            }
        },

        count() {
            const storage = editor.storage.characterCount;
            this.words = storage.words();
            this.characters = storage.characters();
        },

        has(feature) {
            return feature === null || this.features.includes(feature);
        },

        isActive(command) {
            this.tick;
            if (!editor) return false;
            if (command === 'link') return editor.isActive('link');
            return commands[command]?.active(editor) ?? false;
        },

        canRun(command) {
            this.tick;
            if (!editor) return false;
            if (command === 'undo') return editor.can().undo();
            if (command === 'redo') return editor.can().redo();
            if (command === 'link' || command === 'image') return editor.isEditable && !this.imageBusy;
            return commands[command] ? commands[command].run(editor.can().chain().focus()).run() : true;
        },

        runTool(command) {
            if (command === 'link') return this.openLink();
            if (command === 'image') return this.pickImage();
            commands[command]?.run(editor.chain().focus()).run();
        },

        // Toolbar: one tab stop, arrows between the buttons.
        tools() {
            return [...this.$refs.toolbar.querySelectorAll('[data-command]')];
        },

        toolTabindex(button) {
            return this.tools().indexOf(button) === this.toolIndex ? '0' : '-1';
        },

        focusTool(index) {
            const tools = this.tools().filter((tool) => !tool.disabled);
            const all = this.tools();
            const target = tools[(index + tools.length) % tools.length];
            this.toolIndex = all.indexOf(target);
            target?.focus();
        },

        toolbarKeydown(event) {
            const tools = this.tools().filter((tool) => !tool.disabled);
            const current = tools.indexOf(document.activeElement);
            const moves = { ArrowRight: current + 1, ArrowLeft: current - 1, Home: 0, End: tools.length - 1 };

            if (event.key in moves) {
                event.preventDefault();
                this.focusTool(moves[event.key]);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                editor.commands.focus();
            }
        },

        editorKeydown(event) {
            if (event.altKey && event.key === 'F10') {
                event.preventDefault();
                this.focusTool(
                    Math.max(
                        0,
                        this.tools()
                            .filter((tool) => !tool.disabled)
                            .indexOf(this.tools()[this.toolIndex]),
                    ),
                );
            } else if ((event.ctrlKey || event.metaKey) && latinKey(event) === 'k' && this.has('link')) {
                event.preventDefault();
                this.openLink();
            }
        },

        // Links: a small bar under the toolbar.
        openLink() {
            this.linkUrl = editor.getAttributes('link').href ?? '';
            this.linkOpen = true;
            requestAnimationFrame(() => requestAnimationFrame(() => this.$refs.linkInput.focus()));
        },

        applyLink() {
            let url = this.linkUrl.trim();
            if (url === '') return this.removeLink();
            if (!/^(https?:|mailto:|\/|#)/i.test(url)) url = `https://${url}`;

            const chain = editor.chain().focus();
            if (editor.state.selection.empty && !editor.isActive('link')) {
                chain.insertContent({ type: 'text', text: url, marks: [{ type: 'link', attrs: { href: url } }] }).run();
            } else {
                chain.extendMarkRange('link').setLink({ href: url }).run();
            }
            this.linkOpen = false;
        },

        removeLink() {
            editor.chain().focus().extendMarkRange('link').unsetLink().run();
            this.linkOpen = false;
        },

        closeLink() {
            this.linkOpen = false;
            editor.commands.focus();
        },

        linkKeydown(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                this.applyLink();
            } else if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                this.closeLink();
            }
        },

        // Images: uploaded through Livewire (WithEditorImages), then inserted.
        pickImage() {
            this.$refs.imageInput?.click();
        },

        imagePicked(event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (!file) return;

            this.imageBusy = true;
            this.$wire.$upload(
                'editorImage',
                file,
                async () => {
                    const url = await this.$wire.storeEditorImage();
                    if (url) {
                        editor
                            .chain()
                            .focus()
                            .setImage({ src: url, alt: file.name.replace(/\.[^.]+$/, '') })
                            .run();
                    }
                    this.imageBusy = false;
                },
                () => (this.imageBusy = false),
            );
        },

        // The "/" block menu (drawn here, driven by the editor's suggestion plugin).
        slashApi() {
            return {
                items: (query) =>
                    blocks
                        .filter((id) =>
                            id === 'image'
                                ? this.has('image') && this.$refs.imageInput
                                : this.has(commands[id].feature),
                        )
                        .map((id) => ({ id, label: this.labels.blocks[id] }))
                        .filter((item) => normalize(item.label).includes(normalize(query))),
                show: (props) => {
                    slashCommand = props.command;
                    if (JSON.stringify(props.items) !== JSON.stringify(this.slashItems)) this.slashIndex = 0;
                    this.slashItems = props.items;
                    this.slashOpen = props.items.length > 0;
                    this.placeSlash(props.clientRect?.());
                },
                hide: () => {
                    this.slashOpen = false;
                    slashCommand = null;
                },
                keydown: (event) => {
                    if (!this.slashOpen) return false;
                    const count = this.slashItems.length;
                    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                        this.slashIndex = (this.slashIndex + (event.key === 'ArrowDown' ? 1 : -1) + count) % count;
                        return true;
                    }
                    if (event.key === 'Enter' || event.key === 'Tab') {
                        this.pickSlash(this.slashIndex);
                        return true;
                    }
                    if (event.key === 'Escape') {
                        this.slashOpen = false;
                        return true;
                    }
                    return false;
                },
                choose: (item, instance) => {
                    if (item.id === 'image') this.pickImage();
                    else commands[item.id].run(instance.chain().focus()).run();
                },
            };
        },

        placeSlash(rect) {
            if (!rect) return;
            const box = this.$refs.surface.getBoundingClientRect();
            this.slashStyle = { left: `${rect.left - box.left}px`, top: `${rect.bottom - box.top + 6}px` };
        },

        pickSlash(index) {
            const item = this.slashItems[index];
            if (item && slashCommand) slashCommand(item);
        },

        pickSlashFrom(event) {
            this.pickSlash(Number(event.currentTarget.dataset.index));
        },

        slashItemClass(index) {
            return index === this.slashIndex ? 'bg-subtle' : '';
        },

        get wordsLabel() {
            return choice(this.labels.words, this.words);
        },

        get charactersLabel() {
            return this.limit
                ? choice(this.labels.characters, this.characters, { max: this.limit })
                : '';
        },

        get limitClass() {
            return this.limit > 0 && this.characters >= this.limit * 0.9 ? 'text-danger-ink' : '';
        },
    };
};
