export function template(locales, fields) {
    const translations = {};
    for (const locale of locales) {
        translations[locale] = {};
        for (const [key, type] of Object.entries(fields)) {
            translations[locale][key] = type === 'lines' ? [] : '';
        }
    }
    return { translations };
}

function checkKeys(value, keys, path) {
    if (!value || typeof value !== 'object' || Array.isArray(value))
        throw Error(path);
    const mismatch =
        keys.find((k) => !Object.hasOwn(value, k)) ??
        Object.keys(value).find((k) => !keys.includes(k));
    if (mismatch !== undefined) throw Error(path + '.' + mismatch);
}

export function parseProject(data, locales, fields) {
    checkKeys(data, ['translations'], 'project');
    checkKeys(data.translations, locales, 'translations');
    const values = new Map();
    const singleLine = (s, limit) =>
        typeof s === 'string' &&
        !/[\r\n\v\f\u0085\u2028\u2029]/u.test(s) &&
        [...s].length <= limit;
    for (const locale of locales) {
        const row = data.translations[locale];
        checkKeys(row, Object.keys(fields), locale);
        for (const [key, type] of Object.entries(fields)) {
            const value = row[key];
            const path = locale + '.' + key;
            if (type === 'lines') {
                if (
                    !Array.isArray(value) ||
                    value.length > 30 ||
                    !value.every((item) => singleLine(item, 500) && item.trim())
                )
                    throw Error(path);
            } else if (type === 'rich') {
                if (typeof value !== 'string' || [...value].length > 10000)
                    throw Error(path);
            } else if (
                !singleLine(value, 255) ||
                (key === 'name' && !value.trim())
            )
                throw Error(path);
            values.set(
                'translations-' + locale + '-' + key,
                type === 'lines' ? value.join('\n') : value,
            );
        }
    }
    return values;
}
