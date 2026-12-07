<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Thông tin đặt vé DTU Cinema</title>
</head>

<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <div style="max-width:760px;margin:0 auto;padding:24px;">
        <div style="background:#111827;color:#ffffff;padding:22px 26px;border-radius:12px 12px 0 0;">
            <h1 style="margin:0;font-size:24px;">DTU Cinema</h1>
            <p style="margin:8px 0 0;color:#d1d5db;">Thông tin đặt vé của bạn</p>
        </div>

        <div style="background:#ffffff;padding:26px;border:1px solid #e5e7eb;border-top:0;">
            <p style="margin:0 0 12px;">Xin chào <strong>{{ $data['khach_hang']['ho_va_ten'] ?? 'quý khách' }}</strong>,</p>
            <p style="margin:0 0 18px;">DTU Cinema đã ghi nhận đơn đặt vé của bạn. Thông tin vé và trạng thái thanh toán nằm bên dưới.</p>

            <table style="width:100%;border-collapse:collapse;margin-bottom:22px;">
                <tr>
                    <td style="padding:10px;border:1px solid #e5e7eb;background:#f9fafb;width:38%;">Mã đơn hàng</td>
                    <td style="padding:10px;border:1px solid #e5e7eb;"><strong>{{ $data['don_hang']['ma_don_hang'] }}</strong></td>
                </tr>
                <tr>
                    <td style="padding:10px;border:1px solid #e5e7eb;background:#f9fafb;">Ngày đặt</td>
                    <td style="padding:10px;border:1px solid #e5e7eb;">{{ $data['don_hang']['ngay_dat'] }}</td>
                </tr>
                <tr>
                    <td style="padding:10px;border:1px solid #e5e7eb;background:#f9fafb;">Tình trạng thanh toán</td>
                    <td style="padding:10px;border:1px solid #e5e7eb;">
                        <strong style="color:{{ ($data['don_hang']['is_thanh_toan'] ?? 0) == 1 ? '#16a34a' : '#dc2626' }};">
                            {{ $data['trang_thai_thanh_toan'] }}
                        </strong>
                    </td>
                </tr>
                @if (!empty($data['phim']))
                    <tr>
                        <td style="padding:10px;border:1px solid #e5e7eb;background:#f9fafb;">Phim</td>
                        <td style="padding:10px;border:1px solid #e5e7eb;">{{ $data['phim']['ten_phim'] }}</td>
                    </tr>
                    <tr>
                        <td style="padding:10px;border:1px solid #e5e7eb;background:#f9fafb;">Suat chieu</td>
                        <td style="padding:10px;border:1px solid #e5e7eb;">
                            {{ $data['phim']['ngay_chieu'] }} - {{ $data['phim']['thoi_gian_bat_dau'] }}
                            @if (!empty($data['phim']['thoi_gian_ket_thuc']))
                                den {{ $data['phim']['thoi_gian_ket_thuc'] }}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:10px;border:1px solid #e5e7eb;background:#f9fafb;">Phong chieu</td>
                        <td style="padding:10px;border:1px solid #e5e7eb;">{{ $data['phim']['ten_phong'] }}</td>
                    </tr>
                @endif
            </table>

            <h2 style="font-size:18px;margin:0 0 10px;">Danh sách vé</h2>
            <table style="width:100%;border-collapse:collapse;margin-bottom:22px;">
                <thead>
                    <tr>
                        <th style="padding:10px;border:1px solid #e5e7eb;background:#111827;color:#ffffff;text-align:left;">Mã vé</th>
                        <th style="padding:10px;border:1px solid #e5e7eb;background:#111827;color:#ffffff;text-align:left;">Ghế</th>
                        <th style="padding:10px;border:1px solid #e5e7eb;background:#111827;color:#ffffff;text-align:left;">Trạng thái</th>
                        <th style="padding:10px;border:1px solid #e5e7eb;background:#111827;color:#ffffff;text-align:right;">Giá vé</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data['ve'] as $ve)
                        <tr>
                            <td style="padding:10px;border:1px solid #e5e7eb;">{{ $ve['ma_ve'] }}</td>
                            <td style="padding:10px;border:1px solid #e5e7eb;">{{ $ve['ten_ghe'] }}</td>
                            <td style="padding:10px;border:1px solid #e5e7eb;">{{ $ve['tinh_trang'] }}</td>
                            <td style="padding:10px;border:1px solid #e5e7eb;text-align:right;">{{ number_format($ve['gia_ve']) }} VND</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if (!empty($data['dich_vu']) && count($data['dich_vu']) > 0)
                <h2 style="font-size:18px;margin:0 0 10px;">Dịch vụ đi kèm</h2>
                <table style="width:100%;border-collapse:collapse;margin-bottom:22px;">
                    <thead>
                        <tr>
                            <th style="padding:10px;border:1px solid #e5e7eb;background:#111827;color:#ffffff;text-align:left;">Dịch vụ</th>
                            <th style="padding:10px;border:1px solid #e5e7eb;background:#111827;color:#ffffff;text-align:center;">SL</th>
                            <th style="padding:10px;border:1px solid #e5e7eb;background:#111827;color:#ffffff;text-align:right;">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['dich_vu'] as $dichVu)
                            <tr>
                                <td style="padding:10px;border:1px solid #e5e7eb;">{{ $dichVu['ten_dich_vu'] }}</td>
                                <td style="padding:10px;border:1px solid #e5e7eb;text-align:center;">{{ $dichVu['so_luong'] }}</td>
                                <td style="padding:10px;border:1px solid #e5e7eb;text-align:right;">{{ number_format($dichVu['thanh_tien']) }} VND</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <table style="width:100%;border-collapse:collapse;margin-bottom:22px;">
                <tr>
                    <td style="padding:10px;border:1px solid #e5e7eb;background:#f9fafb;">Tiền vé</td>
                    <td style="padding:10px;border:1px solid #e5e7eb;text-align:right;">{{ number_format($data['summary']['tong_tien_ve']) }} VND</td>
                </tr>
                <tr>
                    <td style="padding:10px;border:1px solid #e5e7eb;background:#f9fafb;">Dịch vụ</td>
                    <td style="padding:10px;border:1px solid #e5e7eb;text-align:right;">{{ number_format($data['summary']['tong_tien_dich_vu']) }} VND</td>
                </tr>
                <tr>
                    <td style="padding:10px;border:1px solid #e5e7eb;background:#f9fafb;">Giảm giá</td>
                    <td style="padding:10px;border:1px solid #e5e7eb;text-align:right;">{{ number_format($data['summary']['giam_gia']) }} VND</td>
                </tr>
                <tr>
                    <td style="padding:12px;border:1px solid #e5e7eb;background:#f9fafb;"><strong>Tổng thanh toán</strong></td>
                    <td style="padding:12px;border:1px solid #e5e7eb;text-align:right;"><strong>{{ number_format($data['summary']['tong_thanh_toan']) }} VND</strong></td>
                </tr>
            </table>

            @if (($data['don_hang']['is_thanh_toan'] ?? 0) == 0 && !empty($data['thanh_toan']))
                <div style="background:#fff7ed;border:1px solid #fed7aa;padding:14px;border-radius:10px;margin-bottom:18px;">
                    <strong>Thông tin chuyển khoản:</strong><br>
                    Ngân hàng: {{ $data['thanh_toan']['ngan_hang'] }}<br>
                    Số tài khoản: {{ $data['thanh_toan']['so_tai_khoan'] }}<br>
                    Nội dung: <strong>{{ $data['thanh_toan']['noi_dung'] }}</strong><br>
                    Số tiền: <strong>{{ number_format($data['summary']['tong_thanh_toan']) }} VND</strong>
                </div>
                <div style="background:#fef2f2;border:1px solid #fecaca;padding:14px;border-radius:10px;margin-bottom:18px;color:#991b1b;">
                    Đơn hàng sẽ được giữ trong 30 phút kể từ lúc đặt vé. Nếu chưa thanh toán trước
                    <strong>{{ $data['don_hang']['han_thanh_toan'] ?? '30 phut' }}</strong>, hệ thống sẽ tự động hủy vé.
                </div>`
            @else
                <div style="background:#ecfdf5;border:1px solid #bbf7d0;padding:14px;border-radius:10px;margin-bottom:18px;">
                    Vé của bạn đã được thanh toán. Vui lòng giữ email này để đối chiếu khi cần.
                </div>
            @endif

            <p style="margin:0;color:#6b7280;font-size:13px; text-align: center;">Cảm ơn bạn đã sử dụng dịch vụ của DTU Cinema.</p>
        </div>
    </div>
</body>

</html>
