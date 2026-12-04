export function dateInputValue(value) {
    return /^\d{4}-\d{2}-\d{2}/.test(String(value || '')) ? String(value).slice(0, 10) : '';
}

export function voucherEditPayload(edited, original) {
    const payload = { ...edited };
    for (const field of ['thoi_gian_bat_dau', 'thoi_gian_ket_thuc']) {
        if (original?.[field] && edited[field] === dateInputValue(original[field])) {
            payload[field] = original[field];
        }
    }
    return payload;
}

export function youtubeEmbedUrl(value) {
    try {
        const url = new URL(value);
        if (!['http:', 'https:'].includes(url.protocol)) return '';
        const host = url.hostname.toLowerCase();
        if (!['youtu.be', 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'].includes(host)) return '';
        const id = host === 'youtu.be' ? url.pathname.slice(1)
            : url.searchParams.get('v') || url.pathname.match(/^\/(?:embed|shorts)\/([\w-]{11})$/)?.[1];
        return /^[\w-]{11}$/.test(id || '') ? `https://www.youtube-nocookie.com/embed/${id}` : '';
    } catch { return ''; }
}

export function posterUrl(value, apiBase) {
    if (!String(value || '').startsWith('/uploads/')) return value;
    try { return new URL(value, apiBase).href; } catch { return value; }
}

export function moviePayload(movie, file) {
    if (!file) return movie;
    const form = new FormData();
    for (const [key, value] of Object.entries(movie)) form.append(key, value ?? '');
    form.append('hinh_anh_file', file);
    return form;
}

export function closeAdminModal(id) {
    const element = document.getElementById(id);
    if (!element) return;
    const namespace = window.bootstrap || window.Bootstrap;
    namespace?.Modal?.getInstance(element)?.hide();
}

export function adminValidationErrors(error) {
    return error?.response?.data?.errors || { form: [error?.response?.data?.message || 'Có lỗi xảy ra, vui lòng thử lại.'] };
}
