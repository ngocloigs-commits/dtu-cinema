// Only a non-secret login marker is stored for Google. Authentication stays in
// the API's HttpOnly cookie; existing password tokens remain backward compatible.
const GOOGLE_MARKER = 'cinema_google_session';
export const CLIENT_SESSION_EVENT = 'cinema-client-session-change';

const browserStorage = {
    getItem: (key) => typeof window === 'undefined' ? null : window.localStorage.getItem(key),
    setItem: (key, value) => window.localStorage.setItem(key, value),
    removeItem: (key) => { if (typeof window !== 'undefined') window.localStorage.removeItem(key); },
};

export function createClientSession({ storage = browserStorage,
    createId = () => globalThis.crypto.randomUUID(),
    onChange = () => {
        if (typeof window !== 'undefined') window.dispatchEvent(new Event(CLIENT_SESSION_EVENT));
    },
} = {}) {
    const read = (key) => {
        try { return storage.getItem(key); } catch { return null; }
    };
    const isGoogleSession = () => Boolean(read(GOOGLE_MARKER));
    const clearClientSession = () => {
        for (const key of [GOOGLE_MARKER, 'key_client', 'ho_va_ten', 'email_kh', 'check_kh']) {
            storage.removeItem(key);
        }
        onChange();
    };
    return {
        isGoogleSession,
        hasClientSession: () => Boolean(isGoogleSession() || read('key_client')),
        clientSessionIdentity: () => isGoogleSession()
            ? `cookie:${read(GOOGLE_MARKER)}` : (read('key_client') ? `bearer:${read('key_client')}` : null),
        clearClientSession,
        markGoogleSession(user = {}) {
            storage.removeItem('key_client');
            storage.setItem(GOOGLE_MARKER, createId());
            storage.setItem('ho_va_ten', user.ho_va_ten || 'Thành viên');
            storage.setItem('email_kh', user.email || '');
            storage.setItem('check_kh', 'true');
            onChange();
        },
        markPasswordSession(token) {
            if (typeof token !== 'string' || !token) throw new Error('Phiên đăng nhập không hợp lệ.');
            storage.removeItem(GOOGLE_MARKER);
            storage.setItem('key_client', token);
            onChange();
        },
    };
}

const clientSession = createClientSession();
export const { isGoogleSession, hasClientSession, clientSessionIdentity,
    clearClientSession, markGoogleSession, markPasswordSession } = clientSession;

export function createClientRequestInterceptor({ clientApiUrl, session = clientSession }) {
    const clientUrl = new URL(clientApiUrl, typeof window === 'undefined' ? 'http://localhost' : window.location.origin);
    const clientPath = clientUrl.pathname.replace(/\/+$/, '');
    return (config) => {
        const rawUrl = config.baseURL && !/^[a-z][a-z\d+.-]*:/i.test(config.url || '')
            ? `${config.baseURL.replace(/\/+$/, '')}/${String(config.url || '').replace(/^\/+/, '')}`
            : config.url;
        const target = new URL(rawUrl, clientUrl.origin);
        if (target.origin !== clientUrl.origin ||
            (target.pathname !== clientPath && !target.pathname.startsWith(`${clientPath}/`))) return config;

        const googleRequest = target.pathname === `${clientPath}/auth/google` ||
            target.pathname.startsWith(`${clientPath}/auth/google/`);
        const cookieSession = session.isGoogleSession();
        if (cookieSession || googleRequest) config.withCredentials = true;
        config.headers ||= {};
        if (cookieSession || googleRequest) config.headers['X-Requested-With'] = 'XMLHttpRequest';
        for (const key of Object.keys(config.headers)) {
            if (key.toLowerCase() === 'authorization' && (cookieSession ||
                /^Bearer\s*(?:null|undefined)?\s*$/i.test(String(config.headers[key])))) {
                delete config.headers[key];
            }
        }
        return config;
    };
}
