import { parseProject, template } from './project-translations.js';
const transliteration = {
    а: 'a',
    б: 'b',
    в: 'v',
    г: 'g',
    д: 'd',
    е: 'e',
    ё: 'e',
    ж: 'z',
    з: 'z',
    и: 'i',
    й: 'i',
    к: 'k',
    л: 'l',
    м: 'm',
    н: 'n',
    о: 'o',
    п: 'p',
    р: 'r',
    с: 's',
    т: 't',
    у: 'u',
    ф: 'f',
    х: 'x',
    ц: 'c',
    ч: 'c',
    ш: 's',
    щ: 'shh',
    ъ: 'ie',
    ы: 'y',
    ь: '',
    э: 'e',
    ю: 'iu',
    я: 'ia',
    ў: '',
    қ: 'q',
    ғ: 'g',
    ҳ: '',
    ß: 'ss',
    ł: 'l',
    æ: 'ae',
    ø: 'o',
    đ: 'd',
    ı: 'i',
};

function slugFromTitle(title) {
    return title
        .toLowerCase()
        .replace(/[а-яёўқғҳßłæøđı]/g, (letter) => transliteration[letter])
        .normalize('NFKD')
        .replace(/@/g, ' at ')
        .replace(/[^a-z0-9\s_-]/g, '')
        .replace(/[\s_-]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 100)
        .replace(/-+$/, '');
}

const slug = document.querySelector('#slug');
if (slug?.form) {
    const titles = [
        ...slug.form.querySelectorAll(
            'input[id^="translations-"][id$="-name"]',
        ),
    ];
    let automatic = slug.value === '';

    function updateSlug() {
        if (automatic) {
            slug.value =
                titles
                    .map((title) => slugFromTitle(title.value))
                    .find(Boolean) ?? '';
        }
    }

    titles.forEach((title) => title.addEventListener('input', updateSlug));
    slug.addEventListener('input', () => {
        automatic = slug.value === '';
    });
    slug.form.addEventListener('formdata', ({ formData }) => {
        if (automatic) formData.delete(slug.name);
    });

    updateSlug();
}

const upload = document.querySelector('#project-import');
if (upload) {
    const { invalid, success, confirm } = upload.dataset;
    const locales = JSON.parse(upload.dataset.locales);
    const fields = JSON.parse(upload.dataset.fields);
    const status = document.querySelector('#import-status');
    const sample = JSON.stringify(template(locales, fields), null, 2);
    document.querySelector('#project-template').href =
        'data:text/plain;charset=utf-8,' + encodeURIComponent(sample);

    upload.addEventListener('change', async () => {
        const file = upload.files[0];
        if (!file) return;
        upload.value = '';
        upload.disabled = true;
        status.textContent = '';
        status.classList.remove('error');
        try {
            if (!/\.txt$/i.test(file.name) || file.size > 1024 * 1024)
                throw Error();
            const text = new TextDecoder('utf-8', { fatal: true }).decode(
                await file.arrayBuffer(),
            );
            const values = parseProject(JSON.parse(text), locales, fields);
            const changes = Array.from(values, ([id, value]) => [
                document.getElementById(id),
                value,
            ]);
            const occupied = changes.some(
                ([field]) =>
                    field.portfolioEditor?.getData() ?? field.value.trim(),
            );
            if (occupied && !window.confirm(confirm)) return;
            for (const [field, value] of changes) {
                field.removeAttribute('data-ckeditor-html');
                field.value = value;
                field.dispatchEvent(new Event('project-import'));
                field.dispatchEvent(new Event('input', { bubbles: true }));
            }
            upload.required = false;
            document.querySelector('#translation-review').hidden = false;
            status.textContent = file.name + ' — ' + success;
        } catch (error) {
            status.classList.add('error');
            status.textContent =
                invalid +
                (error.constructor === Error && error.message
                    ? ' (' + error.message + ')'
                    : '');
        } finally {
            upload.disabled = false;
        }
    });
}
