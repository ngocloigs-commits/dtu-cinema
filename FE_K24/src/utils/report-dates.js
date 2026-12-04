export function vietnamToday(now = new Date()) {
    return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Ho_Chi_Minh',
        year: 'numeric', month: '2-digit', day: '2-digit' }).format(now);
}

export function reportDateError(range, today = vietnamToday()) {
    if (!range?.begin || !range?.end) return 'Vui lòng chọn ngày bắt đầu và ngày kết thúc để thống kê.';
    for (const value of [range.begin, range.end]) {
        const date = new Date(`${value}T00:00:00Z`);
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value) || !Number.isFinite(date.getTime())
            || date.toISOString().slice(0, 10) !== value) return 'Vui lòng chọn ngày hợp lệ.';
    }
    if (range.begin > today) return 'Vui lòng chọn ngày hợp lệ. Không được chọn ngày trong tương lai.';
    if (range.end > today) return 'Ngày kết thúc không được vượt quá ngày hiện tại.';
    if (range.end < range.begin) return 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.';
    return '';
}

export function reportServerError(error) {
    const errors = error?.response?.data?.errors;
    return Object.values(errors || {}).flat()[0] || error?.response?.data?.message || 'Không thể tải báo cáo. Bạn thử lại nhé.';
}
