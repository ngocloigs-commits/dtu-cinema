# Đăng nhập và đăng ký Google cho khách hàng

Tính năng chỉ xuất hiện tại `/client/dang-nhap` và `/client/dang-ky`. Trang đăng nhập Admin giữ nguyên.

## Cấu hình Google

1. Mở [Google Cloud Console](https://console.cloud.google.com/), chọn hoặc tạo project.
2. Trong Google Auth Platform, cấu hình Branding và Audience cho ứng dụng.
3. Tạo OAuth Client ID loại **Web application**.
4. Thêm chính xác frontend origin vào **Authorized JavaScript origins**, bao gồm giao thức và cổng, không có đường dẫn. Ví dụ: `http://localhost`, `http://localhost:5173`, và tên miền HTTPS thật của frontend.
5. Sao chép Client ID vào hai cấu hình bên dưới. Luồng popup này không cần Client Secret và không dùng redirect URI.

Tài liệu chính thức: [Google setup](https://developers.google.com/identity/gsi/web/guides/get-google-api-clientid), [nút đăng nhập](https://developers.google.com/identity/gsi/web/guides/display-button), [xác minh ID token](https://developers.google.com/identity/gsi/web/guides/verify-google-id-token).

## Chạy local

Frontend `FE_K24/.env.local`:

```dotenv
VITE_API_BASE_URL=http://localhost:8000/api
VITE_GOOGLE_CLIENT_ID=YOUR_WEB_CLIENT_ID.apps.googleusercontent.com
```

Backend `BE_K24/.env`:

```dotenv
GOOGLE_CLIENT_ID=YOUR_WEB_CLIENT_ID.apps.googleusercontent.com
GOOGLE_ALLOWED_ORIGINS=http://localhost:5173
GOOGLE_COOKIE_SECURE=false
GOOGLE_COOKIE_SAME_SITE=lax
```

Giữ cùng hostname cho frontend và backend: dùng `localhost` cho cả hai, hoặc `127.0.0.1` cho cả hai. Không ghép frontend `localhost` với backend `127.0.0.1`, vì cookie SameSite sẽ không đi cùng yêu cầu. Origin còn phải đúng cổng thực tế của Vite; nếu Vite đổi sang cổng khác, cập nhật cả Google Console và `GOOGLE_ALLOWED_ORIGINS`.

Chạy migration thêm `google_id` trong backend bằng `php artisan migrate` sau khi đã kiểm tra kết nối đúng cơ sở dữ liệu. Sau khi thay đổi biến môi trường, khởi động lại Vite và chạy `php artisan config:clear` ở backend. Không sửa/xóa các biến môi trường khác.

Nếu `VITE_GOOGLE_CLIENT_ID` để trống, frontend hiển thị nút không khả dụng và thông báo “Đăng nhập Google chưa được bật.”, không gọi Google hoặc API Google auth.

## Triển khai

- Dùng HTTPS, đặt `GOOGLE_COOKIE_SECURE=true`.
- `GOOGLE_ALLOWED_ORIGINS` chứa danh sách frontend origin được phép, phân cách bằng dấu phẩy; không dùng `*`.
- Ưu tiên frontend và API dưới cùng miền gốc. Với hai site khác nhau, cookie cần `GOOGLE_COOKIE_SAME_SITE=none` cùng `Secure=true`; trình duyệt có thể vẫn chặn cookie bên thứ ba, nên triển khai cùng site ổn định hơn.
- Client ID là giá trị công khai và phải giống nhau ở frontend/backend. Không thêm Client Secret vào bất kỳ biến `VITE_...` nào.
- Cần build lại frontend sau khi đổi biến `VITE_...`.

## Hành vi

- Vue tải SDK chính thức trực tiếp từ Google và nhận ID token bằng callback popup. Mỗi lượt có nonce do backend cấp; backend xác minh chữ ký, client ID, hạn dùng và nonce.
- Tài khoản Google đã liên kết: đăng nhập nếu tài khoản khách hàng đang hoạt động và không bị khóa.
- Email chưa có tài khoản: bổ sung họ tên, điện thoại, CCCD, ngày sinh và đồng ý điều khoản. Người đăng ký phải đủ 16 tuổi. Không yêu cầu tạo mật khẩu cho tài khoản Google.
- Email đã có tài khoản thường: nhập đúng mật khẩu DTUCinema hiện tại để xác nhận liên kết. Không tự động gộp chỉ vì trùng email.
- Phiên đăng nhập Google được giữ trong cookie HttpOnly của API. Frontend chỉ giữ dấu hiệu đăng nhập không bí mật, không lưu Google ID token hay token phiên Google vào localStorage.
- Sau khi API xác thực thành công, frontend kiểm tra lại phiên cookie và đúng email trước khi báo đăng nhập thành công. Nếu trình duyệt chặn cookie, màn hình yêu cầu cho phép cookie và bắt đầu lại.
- Luồng chờ hoàn thiện/liên kết hết hạn sau 10 phút. Người dùng có thể bắt đầu lại. Lỗi tải Google/API có nút thử lại.

## Kiểm thử

```powershell
node --test src/utils/__tests__/google-auth.test.js src/utils/__tests__/google-sign-in.test.js src/utils/__tests__/account-validation.test.js
npm run build
```

Các kiểm thử tự động dùng SDK/API giả lập để kiểm tra trạng thái thành công, cần hồ sơ, liên kết sai mật khẩu, hết hạn và callback cũ. Chúng không thay thế kiểm thử bằng tài khoản Google thật sau khi có Client ID và đúng cấu hình origin.
