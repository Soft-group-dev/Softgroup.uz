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
