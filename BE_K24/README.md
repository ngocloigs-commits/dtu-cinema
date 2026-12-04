# DTUCinema — Backend

API Laravel cho hệ thống quản lý rạp chiếu phim DTUCinema. Backend phục vụ website Vue trong `FE_K24` và ứng dụng di động, xử lý tài khoản, phân quyền, phim, phòng chiếu, ghế, lịch chiếu, đặt vé, dịch vụ, voucher và đối soát thanh toán.

## Công nghệ và cấu trúc

- PHP 8.2 trở lên, Laravel 12, Laravel Sanctum.
- MySQL theo cấu hình mặc định; bản chạy thử có thể dùng SQLite.
- Google Identity Services cho đăng nhập khách hàng bằng Google.
- API tương thích OpenAI để chatbot phân tích câu hỏi; model mặc định `gpt-5.6-terra`.
- Swagger UI tại `/api/documentation`.

| Thư mục | Nội dung |
| --- | --- |
| `app/Http/Controllers` | API và xử lý yêu cầu |
| `app/Services` | Nghiệp vụ đặt vé, thanh toán, chatbot, dữ liệu rạp |
| `app/Console/Commands` | Tác vụ lịch chiếu, nhập dữ liệu và thanh toán |
| `database/migrations` | Cấu trúc database |
| `database/seeders`, `database/data` | Dữ liệu khởi tạo và dữ liệu chạy thử |
| `routes/api.php` | Route API khách hàng và quản trị |
| `tests/Feature` | Kiểm thử tự động |
| `.runtime` | Cấu hình riêng, database local và bản sao lưu; không đưa lên Git |

## Chạy local

Chạy các lệnh sau tại thư mục `BE_K24` bằng PowerShell:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Sửa `.env` theo database của máy, đặc biệt `DB_CONNECTION`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `APP_URL` và cấu hình email. Database mặc định trong `.env.example` là `k24_be` trên MySQL.

Với môi trường mới chưa có `APP_KEY`, chạy `php artisan key:generate`. Giữ nguyên khóa ở môi trường đã có dữ liệu vì khóa dùng cho cookie và ngữ cảnh chatbot.

Nếu dùng database mới, tạo database rồi chạy `php artisan migrate`. Với database có sẵn, sao lưu và kiểm tra `php artisan migrate:status` trước khi áp dụng migration còn thiếu. Không chạy `migrate:fresh`, `db:wipe` hoặc seeder lên dữ liệu đang sử dụng.

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Backend chạy tại `http://127.0.0.1:8000`, API có tiền tố `/api`. Cấu hình frontend trỏ đến `http://127.0.0.1:8000/api`. Nếu dùng `localhost`, dùng cùng hostname cho cả frontend và backend để phiên đăng nhập Google hoạt động nhất quán.

Bản chạy thử SQLite đã có có thể được chọn bằng biến môi trường của tiến trình:

```powershell
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = (Resolve-Path '.runtime/cinema-preview.sqlite').Path
php artisan serve --host=127.0.0.1 --port=8000
```

Lệnh trên sử dụng file hiện có, không tạo lại dữ liệu. Không xóa toàn bộ `.runtime` khi dọn file local.

## Đăng nhập Google

Frontend nhận ID token từ Google rồi gửi backend xác minh. Backend kiểm tra chữ ký, audience, thời hạn và challenge; phiên đăng nhập khách hàng dùng cookie HttpOnly. Tài khoản đã có cùng email phải xác nhận mật khẩu trước khi liên kết. Luồng này không thay đổi đăng nhập quản trị.

Đặt `GOOGLE_CLIENT_ID` trong backend và cùng giá trị tại `VITE_GOOGLE_CLIENT_ID` của frontend. Khai báo đúng origin trong Google Cloud và `GOOGLE_ALLOWED_ORIGINS`. Luồng popup hiện tại không dùng client secret hay redirect URI. Xem [hướng dẫn Google](docs/GOOGLE_CUSTOMER_AUTH.md).

## Chatbot

`POST /api/client/chatbot/message` nhận câu hỏi và token ngữ cảnh. Khi bật API, model phân tích ý định, tên phim, ngày giờ, số vé và loại ghế. Backend kiểm tra kết quả, đọc dữ liệu rạp rồi tạo câu trả lời. Giá vé, suất chiếu và trạng thái ghế lấy từ database; model không tạo đơn hay thực hiện thanh toán.

Khi API lỗi hoặc không bật, bộ phân tích trong backend vẫn xử lý các câu hỏi được hỗ trợ. Ngữ cảnh được mã hóa, hết hạn sau 30 phút và giữ trong bộ nhớ trình duyệt; tải lại trang chưa khôi phục lịch sử chat. Xem [cấu hình và luồng API chatbot](docs/CHATBOT_API_DIRECTION.md).

## Kiểm thử

```powershell
php vendor/bin/phpunit --do-not-cache-result
```

`tests/bootstrap.php` bắt buộc dùng SQLite `:memory:` trước khi Laravel khởi tạo. Bộ test giả lập email, hàng đợi và yêu cầu HTTP bên ngoài; không dùng database local hoặc cấu hình API riêng. Các test chatbot và Google xác minh hợp đồng xử lý, không thay thế việc kiểm tra dịch vụ bên ngoài bằng cấu hình thực tế.

Có thể chạy riêng nhóm đăng nhập Google:

```powershell
php vendor/bin/phpunit --do-not-cache-result tests/Feature/GoogleCustomerAuthTest.php tests/Feature/GoogleIdTokenVerifierTest.php
```

## Tác vụ nền và triển khai

- Chạy `php artisan queue:work` nếu dùng hàng đợi database để gửi email.
- Lập lịch `php artisan schedule:run` mỗi phút để xử lý đơn quá hạn, dọn suất hủy và cập nhật trạng thái phim theo múi giờ `Asia/Ho_Chi_Minh`.
- Đặt `SEPAY_API_TOKEN`, `SEPAY_ACCOUNT_NUMBER` và `SEPAY_BANK_BRAND_NAME` trong `.env` từ tài khoản đã liên kết với SePay. Dùng `SEPAY_API_BASE_URL=https://userapi-sandbox.sepay.vn` với token và tài khoản của SePay Test Mode.
- Chạy `php artisan auto:giaodich` để quét một lần hoặc `php artisan auto:giaodich --loop` để quét liên tục. Tiến trình gọi ra SePay và có thể chạy song song với Laravel local. Nếu thay cấu hình, khởi động lại tiến trình để nhận giá trị mới.
- Production phục vụ từ thư mục `public`, đặt `APP_ENV=production`, `APP_DEBUG=false`, HTTPS và cookie Google `Secure`.
- Giữ `.env`, cấu hình API, database và backup ngoài gói source công khai.

`scripts/deploy-flashpanel.sh` có bước cập nhật catalog và lịch chiếu, ngoài cài dependency và migration. Đọc script và sao lưu trước khi triển khai lên hệ thống có dữ liệu. Hướng dẫn tác vụ: [cập nhật phim](docs/REFRESH_MOVIES_FLASHPanel.md), [bổ sung lịch chiếu](docs/VARIED_SCHEDULE.md).
