/**
 * The Tiptap editor behind <x-forms.rich-editor>, loaded on demand (its
 * own chunk: `import()` from forms/rich-editor.js). Which extensions exist
 * follows the server's EditorSchema — the same list the server sanitizes
 * against.
 */
import { Editor, Extension } from '@tiptap/core';
import BubbleMenu from '@tiptap/extension-bubble-menu';
import Image from '@tiptap/extension-image';
import { CharacterCount, Placeholder } from '@tiptap/extensions';
import StarterKit from '@tiptap/starter-kit';
import Suggestion from '@tiptap/suggestion';
import { cleanPastedHtml } from './paste';

/** Toolbar and slash-menu commands. `feature`: the schema entry they need. */
export const COMMANDS = {
    bold: { feature: 'bold', run: (c) => c.toggleBold(), active: (e) => e.isActive('bold') },
    italic: { feature: 'italic', run: (c) => c.toggleItalic(), active: (e) => e.isActive('italic') },
    underline: { feature: 'underline', run: (c) => c.toggleUnderline(), active: (e) => e.isActive('underline') },
    code: { feature: 'code', run: (c) => c.toggleCode(), active: (e) => e.isActive('code') },
    paragraph: { feature: null, run: (c) => c.setParagraph(), active: (e) => e.isActive('paragraph') },
    heading2: {
        feature: 'heading',
        run: (c) => c.toggleHeading({ level: 2 }),
        active: (e) => e.isActive('heading', { level: 2 }),
    },
    heading3: {
        feature: 'heading',
        run: (c) => c.toggleHeading({ level: 3 }),
        active: (e) => e.isActive('heading', { level: 3 }),
    },
    bulletList: { feature: 'bulletList', run: (c) => c.toggleBulletList(), active: (e) => e.isActive('bulletList') },
    orderedList: {
        feature: 'orderedList',
        run: (c) => c.toggleOrderedList(),
        active: (e) => e.isActive('orderedList'),
    },
    blockquote: { feature: 'blockquote', run: (c) => c.toggleBlockquote(), active: (e) => e.isActive('blockquote') },
    codeBlock: { feature: 'codeBlock', run: (c) => c.toggleCodeBlock(), active: (e) => e.isActive('codeBlock') },
    horizontalRule: { feature: 'horizontalRule', run: (c) => c.setHorizontalRule(), active: () => false },
    undo: { feature: null, run: (c) => c.undo(), active: () => false },
    redo: { feature: null, run: (c) => c.redo(), active: () => false },
    clear: { feature: null, run: (c) => c.unsetAllMarks().clearNodes(), active: () => false },
};

/** Blocks offered by the "/" menu, in order. */
export const BLOCKS = [
    'paragraph',
    'heading2',
    'heading3',
    'bulletList',
    'orderedList',
    'blockquote',
    'codeBlock',
    'horizontalRule',
    'image',
];

/**
 * "/" at the start of a line opens the block menu. The menu itself is
 * drawn by the Alpine component; `slash` receives its state:
 *   slash({ open, items, command, rect }) and slash.keydown(event) → handled?
 */
function slashCommands(slash) {
    return Extension.create({
        name: 'slashCommands',

        addProseMirrorPlugins() {
            return [
                Suggestion({
                    editor: this.editor,
                    char: '/',
                    startOfLine: true,
                    items: ({ query }) => slash.items(query),
                    command: ({ editor, range, props }) => {
                        editor.chain().focus().deleteRange(range).run();
                        slash.choose(props, editor);
                    },
                    render: () => ({
                        onStart: (props) => slash.show(props),
                        onUpdate: (props) => slash.show(props),
                        onKeyDown: ({ event }) => slash.keydown(event),
                        onExit: () => slash.hide(),
                    }),
                }),
            ];
        },
    });
}

export function createEditor({
    element,
    content,
    schema,
    placeholder,
    limit,
    attributes,
    bubble,
    slash,
    onUpdate,
    onTransaction,
}) {
    const has = (feature) => schema.features.includes(feature);
    const on = (feature, options = {}) => (has(feature) ? options : false);
    const lists = has('bulletList') || has('orderedList');

    const extensions = [
        StarterKit.configure({
            bold: on('bold'),
            italic: on('italic'),
            underline: on('underline'),
            code: on('code'),
            strike: false,
            heading: on('heading', { levels: schema.headings }),
            bulletList: on('bulletList'),
            orderedList: on('orderedList'),
            listItem: lists ? {} : false,
            listKeymap: lists ? {} : false,
            blockquote: on('blockquote'),
            codeBlock: on('codeBlock'),
            horizontalRule: on('horizontalRule'),
            link: on('link', {
                openOnClick: false,
                autolink: true,
                defaultProtocol: 'https',
                HTMLAttributes: { rel: 'noopener noreferrer nofollow', target: null },
            }),
        }),
        Placeholder.configure({ placeholder }),
        CharacterCount.configure({ limit: limit || null }),
        slashCommands(slash),
    ];

    if (has('image')) extensions.push(Image.configure({ inline: false, allowBase64: false }));

    if (bubble) {
        extensions.push(
            BubbleMenu.configure({
                element: bubble,
                shouldShow: ({ editor, state }) =>
                    !state.selection.empty &&
                    editor.isEditable &&
                    !editor.isActive('codeBlock') &&
                    !editor.isActive('image'),
            }),
        );
    }

    return new Editor({
        element,
        content,
        extensions,
        editorProps: { attributes, transformPastedHTML: cleanPastedHtml },
        onUpdate: ({ editor }) => onUpdate(editor.isEmpty ? '' : editor.getHTML()),
        onTransaction,
    });
}
