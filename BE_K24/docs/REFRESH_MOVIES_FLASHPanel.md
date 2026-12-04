# Cập nhật phim và triển khai FlashPanel

Ngày thực hiện: 02/11/2026. Lịch yêu cầu: 02/11/2026–20/02/2027, bao gồm ngày cuối.

## Dữ liệu và quy tắc

- `database/data/movie-catalog-2026-2027.json`: 18 phim, từ phim tháng 10 còn chiếu đến CoComelon ngày 19/02/2027; 17 poster, 4 banner ngang đã đối chiếu đúng tên phim.
- Mỗi phim có `source_url`, `release_scope`, nguồn ảnh và `rights_status=unverified`. Ngày quốc tế chưa xác nhận tại Việt Nam được ghi rõ trong mô tả phim. Lịch suất là lịch tự tạo cho ứng dụng, không phải lịch bán vé của các rạp nguồn.
- Thời lượng chưa công bố giữ `thoi_luong=null`; dùng `scheduling_runtime_minutes=180` dự phòng xếp lịch. Khi có thời lượng chính thức, sửa manifest và chạy lại lệnh để thay suất chưa có người đặt. Không hiểu 180 là thời lượng thật.
- Mỗi phim được xếp lịch từ ngày phát hành đến tối đa 56 ngày sau đó; có thể đặt `scheduling_until` để thay đổi. Phim mới được luân phiên giữa các phòng; nghỉ 15 phút giữa hai suất; không tạo suất qua nửa đêm hoặc đã bắt đầu.
- Giữ nguyên ID phim cũ, lịch sử đặt vé, ghế hiện có và vé đã gắn đơn hàng/đã thanh toán/check-in. Phim cũ chuyển ngừng chiếu; chỉ thay suất tương lai không có đặt vé. Suất có đặt vé được bảo vệ và có thể tiếp tục chiếm phòng.
- Chỉ bổ sung phòng mẫu nếu chưa có phòng; bổ sung ghế còn thiếu theo kích thước phòng. Ghế thường/VIP/đôi mẫu: 65.000/75.000/85.000 đồng; phụ thu 5.000 sau 14h, 10.000 sau 19h. Không đổi giá vé đã tồn tại.
- Chạy lại lệnh trên cùng dữ liệu không tạo trùng suất/ghế/vé. Bản `--dry-run` rollback mọi thay đổi; vẫn có thể giữ khóa database trong thời gian mô phỏng.
- Banner phim cũ được ẩn; banner quảng cáo không trùng tên phim vẫn giữ nguyên. Poster chưa xác minh dùng ảnh chờ công bố trong `public/images`.

Nguồn: [Galaxy Cinema](https://www.galaxycine.vn/phim-sap-chieu/), [Cinestar](https://www.cinestar.com.vn/), [Paramount](https://www.paramount.com/movies), [Universal](https://www.universalpictures.com/movies/), [Disney Hexed](https://movies.disney.com/hexed), [Disney Ice Age](https://movies.disney.com/ice-age-boiling-point). URL theo từng phim/ảnh nằm trong manifest. Các ngày sắp chiếu có thể thay đổi.

## Git trên máy Windows

Hai thư mục là **hai repo riêng**, cùng nhánh `main`. Chạy PowerShell tại thư mục `CDIO4`:

```powershell
git -C BE_K24 status --short
git -C BE_K24 add .
git -C BE_K24 commit -m "feat: refresh movie catalog and schedules through February 2027"
git -C BE_K24 push origin main

git -C FE_K24 status --short
git -C FE_K24 add .
git -C FE_K24 commit -m "chore: configure API override and FlashPanel deployment"
git -C FE_K24 push origin main
```

Backend origin: `git@gitlab.com:ngocloigs/cinema_be.git`; frontend origin: `git@gitlab.com:ngocloigs/cinema_fe.git`. `.env`, `.runtime`, backup SQL và `dist` không đưa lên Git. Chỉ triển khai sau khi push thành công.

## FlashPanel backend — becinemadtu.deloydz.io.vn

Trong **Câu Lệnh** hoặc SSH của website backend, chạy từ thư mục repo có `artisan`. Lệnh tự tìm Git root từ thư mục hiện tại, nên chạy từ `public` bên trong repo cũng được. Không đoán đường dẫn `/home/...`; dùng `pwd` và `git rev-parse --show-toplevel` để xác định nếu panel mở ở nơi khác.

```bash
set -eu
cd "$(git rev-parse --show-toplevel)"
test -f artisan
git pull --ff-only origin main
bash scripts/deploy-flashpanel.sh main
```

Script kiểm tra nhánh và thay đổi chưa commit, bật maintenance, sao lưu toàn bộ MySQL, cài dependency theo lockfile, migrate, dry-run rồi cập nhật phim/phòng/ghế/suất/vé, đồng bộ trạng thái và cache, mở lại website và kiểm tra `/up`. Không dùng `migrate:fresh`, `db:wipe` hoặc `DatabaseSeeder` trên server đang có dữ liệu.

Backup lưu ngoài web root ở `storage/app/backups/cinema-YYYYMMDD-HHMMSS.sql` và bị loại khỏi Git. Script dừng nếu backup thất bại. Cần `mysqldump` hoặc đặt `MYSQLDUMP_BINARY=/đường/dẫn/mariadb-dump`. Tài khoản database cần quyền đọc đủ database; credentials lấy từ cấu hình Laravel, không nhập mật khẩu trong lệnh. Kiểm tra `APP_URL=https://becinemadtu.deloydz.io.vn` để ảnh chờ công bố có URL đúng.

PHP-FPM/Nginx phục vụ backend từ `<repo-backend>/public`. Không chạy `php artisan serve` cho website production.

Trong FlashPanel **CronJob**, giữ/thêm tác vụ mỗi phút, chạy bằng user của website:

```cron
* * * * * cd /DUONG_DAN_REPO_BACKEND && php artisan schedule:run >> /dev/null 2>&1
```

Thay đường dẫn bằng Git root đã xác định. Scheduler chuyển trạng thái phim lúc 00:01 theo `Asia/Ho_Chi_Minh` và chạy các tác vụ hủy đơn hết hạn có sẵn. Nếu đã có CronJob tương đương, dùng lại.

## FlashPanel frontend — dtucinema.deloydz.io.vn

Trong **Câu Lệnh**/SSH của frontend, từ repo chứa `package.json` và `src/config/tenant.json`:

```bash
set -eu
cd "$(git rev-parse --show-toplevel)"
test -f src/config/tenant.json
git pull --ff-only origin main
bash scripts/deploy-flashpanel.sh main
```

Script `npm ci --include=dev` để có Vite ngay cả khi server đặt `NODE_ENV=production`, rồi build với `VITE_API_BASE_URL=https://becinemadtu.deloydz.io.vn/api`. Nginx Document Root phải là `<repo-frontend>/dist`, có `try_files $uri $uri/ /index.html;` cho Vue Router. Không cần giữ `npm run dev` trong terminal production.

Kiểm tra sau triển khai:

```bash
curl -fsS https://becinemadtu.deloydz.io.vn/up
curl -fsS https://becinemadtu.deloydz.io.vn/api/client/phim-dang-chieu/get-data
curl -fsS https://becinemadtu.deloydz.io.vn/api/client/phim-sap-chieu/get-data
curl -I https://dtucinema.deloydz.io.vn
```

Mở frontend, kiểm tra phim đang/sắp chiếu, trailer, ngày 20/02/2027 và sơ đồ ghế. Không cần tạo đơn hoặc thanh toán để kiểm tra dữ liệu.

## Local và khôi phục

Frontend đọc API production theo `src/config/tenant.json` nếu không override. Để chạy local, sao chép `.env.example` frontend thành `.env.local`, sửa `VITE_API_BASE_URL` rồi khởi động Vite. File `.env.local` không đưa lên Git.

MySQL local hiện từ chối tài khoản trong `.env` (`Access denied`), nên chưa cập nhật database MySQL đó. Database kiểm tra độc lập ở `.runtime/cinema-preview.sqlite` được tạo bằng migration và lệnh refresh, không dùng thông tin khách hàng thật.

Kết quả trên database kiểm tra: 18 phim, 10 phòng, 786 ghế, 4.205 suất, 330.236 vé ghế, 4 banner; đủ 111 ngày. Không có suất trước ngày phát hành, trùng ghế hoặc thiếu khoảng nghỉ 15 phút. Dry-run lần hai tạo 0 suất/0 vé. Số lượng trên server có thể khác nếu có phòng hoặc vé đã đặt được giữ nguyên. Backend qua 47 tests/271 assertions; frontend production build thành công. Tranh chấp đặt vé được kiểm thử bằng mô phỏng giao dịch xen kẽ, chưa chạy concurrency trên MySQL thật. Chưa thao tác triển khai trên FlashPanel vì công cụ trình duyệt dừng do không xác định chắc URL hiện tại trên Windows.

Nếu cần rollback production, bật maintenance và dùng bản backup đã kiểm tra; khôi phục database toàn bộ chỉ trong cửa sổ bảo trì không có giao dịch mới. Rollback code riêng không hoàn tác dữ liệu catalog đã cập nhật. Không tự khôi phục database trong khi khách hàng vẫn đặt vé.

Mẫu framework đã đối chiếu: [Laravel transactions](https://laravel.com/docs/12.x/database#database-transactions), [query locking](https://laravel.com/docs/12.x/queries#pessimistic-locking), [Artisan commands](https://laravel.com/docs/12.x/artisan#writing-commands), [scheduler cron](https://laravel.com/docs/12.x/scheduling#running-the-scheduler), [Vite 4 environment variables](https://v4.vitejs.dev/guide/env-and-mode.html#env-variables).
