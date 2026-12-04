export function normalizeSearchText(value) {
    return String(value ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'd');
}

function getFieldValue(item, field) {
    if (typeof field === 'function') {
        return field(item);
    }

    return String(field)
        .split('.')
        .reduce((current, key) => current?.[key], item);
}

export function matchesSearch(item, query, fields = []) {
    const keyword = normalizeSearchText(query).trim();
    if (!keyword) {
        return true;
    }

    const values = fields.length ? fields.map((field) => getFieldValue(item, field)) : Object.values(item || {});

    return values.some((value) => normalizeSearchText(value).includes(keyword));
}
