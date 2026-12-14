import assert from 'node:assert/strict';
import test from 'node:test';
import {
    parseProject,
    template,
} from '../../resources/js/project-translations.js';

const locales = ['uz', 'en', 'ru'];
const fields = {
    name: 'text',
    about: 'rich',
    category: 'text',
    role: 'rich-inline',
    problem: 'rich',
    solution: 'rich',
    architecture: 'lines',
    challenges: 'lines',
    outcomes: 'lines',
    docs: 'rich',
};

function sample() {
    const data = template(locales, fields);
    for (const row of Object.values(data.translations)) row.name = 'Softgroup';
    return data;
}

test('maps all translations, preserving paragraphs and list boundaries', () => {
    const data = sample();
    data.translations.uz.about = 'Birinchi\n\nIkkinchi';
    data.translations.ru.outcomes = ['Раз', 'Два'];
    const result = parseProject(data, locales, fields);
    assert.equal(result.size, 30);
    assert.equal(result.get('translations-uz-about'), 'Birinchi\n\nIkkinchi');
    assert.equal(result.get('translations-ru-outcomes'), 'Раз\nДва');
});

test('rejects incomplete or invalid files and shared fields', () => {
    for (const change of [
        (data) => delete data.translations.en,
        (data) => delete data.translations.ru.docs,
        (data) => (data.slug = 'test'),
        (data) => (data.translations.uz.name = ' '),
        (data) => (data.translations.en.architecture = ['A\nB']),
        (data) => (data.translations.ru.docs = 'x'.repeat(10001)),
    ]) {
        const data = sample();
        change(data);
        assert.throws(() => parseProject(data, locales, fields));
    }
});
