export function normalizeRegistration(input) {
    const value = { ...input };
    for (const field of ['ho_va_ten', 'email', 'so_dien_thoai', 'cccd']) {
        value[field] = String(value[field] || '').trim();
    }
    return value;
}

export function registrationErrors(input) {
    const value = normalizeRegistration(input);
    const errors = {};
    if (!/^[\p{L}\p{M}]+(?: +[\p{L}\p{M}]+)*$/u.test(value.ho_va_ten)) errors.ho_va_ten = 'Họ và tên chỉ được chứa chữ cái và khoảng trắng.';
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.email)) errors.email = 'Email không hợp lệ.';
    if (!/^\d{10}$/.test(value.so_dien_thoai)) errors.so_dien_thoai = 'Số điện thoại phải có 10 chữ số.';
    if (!/^\d{12}$/.test(value.cccd)) errors.cccd = 'CCCD phải có 12 chữ số.';
    if (typeof value.password !== 'string' || value.password.length < 6) errors.password = 'Mật khẩu phải có ít nhất 6 ký tự.';
    else if (value.password !== value.password.trim()) errors.password = 'Mật khẩu không được chứa khoảng trắng đầu hoặc cuối.';
    if (value.re_password !== value.password) errors.re_password = 'Xác nhận mật khẩu không khớp.';
    return errors;
}
