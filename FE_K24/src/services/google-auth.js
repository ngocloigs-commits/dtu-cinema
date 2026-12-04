const sdkLoads = new WeakMap();
const SDK_URL = 'https://accounts.google.com/gsi/client?hl=vi';

// Load the hosted SDK so Google can deliver compatibility and security updates.
// https://developers.google.com/identity/gsi/web/guides/get-google-api-clientid
export function loadGoogleIdentity({ win = window, doc = document, timeoutMs = 15000 } = {}) {
    if (win.google?.accounts?.id) return Promise.resolve(win.google.accounts.id);
    if (sdkLoads.has(win)) return sdkLoads.get(win);
    const promise = new Promise((resolve, reject) => {
        const script = doc.createElement('script');
        script.src = SDK_URL;
        script.async = true;
        let timer;
        const finish = (error) => {
            clearTimeout(timer);
            script.onload = script.onerror = null;
            if (error) {
                sdkLoads.delete(win);
                script.remove();
                reject(error);
            } else resolve(win.google.accounts.id);
        };
        script.onload = () => finish(win.google?.accounts?.id ? null : new Error('Không thể khởi tạo đăng nhập Google.'));
        script.onerror = () => finish(new Error('Không tải được đăng nhập Google. Vui lòng kiểm tra kết nối và thử lại.'));
        timer = setTimeout(() => finish(new Error('Kết nối Google quá lâu. Vui lòng thử lại.')), timeoutMs);
        doc.head.appendChild(script);
    });
    sdkLoads.set(win, promise);
    return promise;
}

export function createGoogleAuthClient({ http, resolveUrl }) {
    const options = () => ({ withCredentials: true, timeout: 20000, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    return {
        async challenge() {
            const { data } = await http.get(resolveUrl('client/auth/google/challenge'), options());
            if (typeof data?.nonce !== 'string' || !data.nonce) throw new Error('Chưa thể bắt đầu đăng nhập Google.');
            return data;
        },
        async authenticate(credential) {
            try {
                return (await http.post(resolveUrl('client/auth/google'), { credential }, options())).data;
            } catch (error) {
                if (error?.response?.status === 409 && error.response.data?.next === 'link') return error.response.data;
                throw error;
            }
        },
        async register(flowToken, profile) {
            const body = { flow_token: flowToken, ...normalizeGoogleProfile(profile) };
            return (await http.post(resolveUrl('client/auth/google/register'), body, options())).data;
        },
        async link(flowToken, password) {
            return (await http.post(resolveUrl('client/auth/google/link'), { flow_token: flowToken, password }, options())).data;
        },
        async confirmSession(expectedEmail) {
            try {
                const config = options();
                // Do not let an existing password token mask a blocked Google session cookie.
                config.headers.Authorization = undefined;
                const { data } = await http.get(resolveUrl('client/check-token'), config);
                if (data?.status !== true || data.email !== expectedEmail) throw new Error('Session unavailable');
                return data;
            } catch {
                throw Object.assign(new Error('Trình duyệt chưa lưu được phiên đăng nhập. Vui lòng cho phép cookie cho trang này và bắt đầu lại.'), { restart: true });
            }
        },
    };
}

export function normalizeGoogleProfile(profile) {
    return {
        ho_va_ten: String(profile.ho_va_ten || '').trim().replace(/ +/g, ' '),
        so_dien_thoai: String(profile.so_dien_thoai || '').trim(),
        cccd: String(profile.cccd || '').trim(),
        ngay_sinh: String(profile.ngay_sinh || ''),
        dong_y_dieu_khoan: profile.dong_y_dieu_khoan === true,
    };
}

export function googleProfileErrors(input, today = new Date()) {
    const value = normalizeGoogleProfile(input);
    const errors = {};
    if (!/^[\p{L}\p{M}]+(?: +[\p{L}\p{M}]+)*$/u.test(value.ho_va_ten) || value.ho_va_ten.length > 255) errors.ho_va_ten = 'Họ và tên chỉ được chứa chữ cái và khoảng trắng (tối đa 255 ký tự).';
    if (!/^\d{10}$/.test(value.so_dien_thoai)) errors.so_dien_thoai = 'Số điện thoại phải có 10 chữ số.';
    if (!/^\d{12}$/.test(value.cccd)) errors.cccd = 'CCCD phải có 12 chữ số.';
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value.ngay_sinh);
    const birthday = match ? new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3])) : null;
    if (!birthday || birthday.getFullYear() !== Number(match[1]) || birthday.getMonth() !== Number(match[2]) - 1 || birthday.getDate() !== Number(match[3])) {
        errors.ngay_sinh = 'Vui lòng nhập ngày sinh hợp lệ.';
    } else {
        let age = today.getFullYear() - birthday.getFullYear();
        if (today.getMonth() < birthday.getMonth() || (today.getMonth() === birthday.getMonth() && today.getDate() < birthday.getDate())) age--;
        if (age < 16) errors.ngay_sinh = 'Bạn phải đủ 16 tuổi.';
    }
    if (!value.dong_y_dieu_khoan) errors.dong_y_dieu_khoan = 'Vui lòng đồng ý Điều khoản và Chính sách.';
    return errors;
}

export function googleAuthError(error) {
    return error?.response?.data?.message || error?.message || 'Không thể đăng nhập bằng Google. Vui lòng thử lại.';
}
