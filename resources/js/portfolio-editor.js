import {
    BlockQuote,
    Bold,
    ClassicEditor,
    Code,
    Essentials,
    Heading,
    Italic,
    Link,
    List,
    Paragraph,
} from 'ckeditor5';
import russian from 'ckeditor5/translations/ru.js';
import uzbek from 'ckeditor5/translations/uz.js';
import 'ckeditor5/ckeditor5.css';
import '../css/portfolio-editor.css';

const licenseKey = document.querySelector(
    'meta[name="ckeditor-license-key"]',
)?.content;
const language = document.documentElement.lang;
const translations = [russian, uzbek];

const inlinePlugins = [Bold, Italic, Link, Code];
const inlineTools = ['bold', 'italic', 'link', 'code'];

function asHtml(field) {
    if (field.hasAttribute('data-ckeditor-html')) {
        return field.value;
    }

    const text = document.createElement('span');
    text.textContent = field.value;
    if (field.dataset.ckeditor === 'lines') {
        const items = text.innerHTML
            .split(/\r?\n/)
            .filter((line) => line.trim())
            .map((line) => '<li>' + line + '</li>');

        return items.length ? '<ul>' + items.join('') + '</ul>' : '';
    }

    return '<p>' + text.innerHTML.replace(/\r?\n/g, '<br>') + '</p>';
}

function asLines(html) {
    const template = document.createElement('template');
    template.innerHTML = html;

    return Array.from(template.content.querySelectorAll('li, p'))
        .filter((block) => block.matches('li') || !block.closest('li'))
        .map((block) => {
            const copy = block.cloneNode(true);
            for (const list of copy.querySelectorAll('ul, ol')) {
                list.remove();
            }
            for (const node of copy.querySelectorAll('br')) {
                node.replaceWith('\n');
            }

            return copy.textContent.trim();
        })
        .filter(Boolean)
        .join('\n');
}

async function enhance(field) {
    const type = field.dataset.ckeditor;
    const label = field.labels[0];
    const plugins = [Essentials, Paragraph];
    const items = ['undo', 'redo', '|'];

    if (type === 'lines') {
        plugins.push(List);
        items.push('bulletedList');
    } else {
        plugins.push(...inlinePlugins);
        items.push(...inlineTools);
        if (type === 'rich') {
            plugins.push(Heading, List, BlockQuote);
            items.push(
                '|',
                'heading',
                'bulletedList',
                'numberedList',
                'blockQuote',
            );
        }
    }

    const initialData = asHtml(field);
    const editor = await ClassicEditor.create({
        attachTo: field,
        licenseKey,
        plugins,
        toolbar: { items },
        language: { ui: language, content: field.lang || language },
        translations,
        root: { initialData, label: label?.textContent.trim() },
        link: { defaultProtocol: 'https://' },
        list: { multiBlock: type !== 'lines' },
        heading: {
            options: [
                {
                    model: 'paragraph',
                    title: 'Paragraph',
                    class: 'ck-heading_paragraph',
                },
                {
                    model: 'heading2',
                    view: 'h3',
                    title: 'Heading 2',
                    class: 'ck-heading_heading2',
                },
                {
                    model: 'heading3',
                    view: 'h4',
                    title: 'Heading 3',
                    class: 'ck-heading_heading3',
                },
            ],
        },
    });

    field.portfolioEditor = editor;
    const refresh = () => editor.setData(asHtml(field));
    field.addEventListener('project-import', refresh);
    if (asHtml(field) !== initialData) refresh();

    label?.addEventListener('click', (event) => {
        event.preventDefault();
        editor.editing.view.focus();
    });
    editor.editing.view.change((writer) => {
        const root = editor.editing.view.document.getRoot();
        for (const attribute of ['aria-describedby', 'aria-invalid']) {
            if (field.hasAttribute(attribute)) {
                writer.setAttribute(
                    attribute,
                    field.getAttribute(attribute),
                    root,
                );
            }
        }
    });

    if (type === 'lines') {
        field.form.addEventListener('formdata', ({ formData }) => {
            formData.set(field.name, asLines(editor.getData()));
        });
    } else if (!field.hasAttribute('data-ckeditor-html')) {
        field.name += '[html]';
    }
}

for (const field of document.querySelectorAll('textarea[data-ckeditor]')) {
    enhance(field).catch((error) => {
        console.error('CKEditor failed to start', error);
    });
}
