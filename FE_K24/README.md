# DTUCinema — Frontend

Giao diện khách hàng và quản trị của hệ thống quản lý rạp chiếu phim DTUCinema. Frontend sử dụng Vue 3, Vue Router, Vite, Bootstrap và Axios; backend Laravel nằm trong thư mục `../BE_K24`.

## Chức năng

- Khách hàng: xem phim, tra cứu lịch chiếu, chọn ghế và dịch vụ, đặt vé, xem thanh toán và lịch sử đơn hàng.
- Tài khoản: đăng ký, đăng nhập, khôi phục mật khẩu, quản lý hồ sơ và đăng nhập Google.
- Chatbot: hỏi phim, lịch chiếu, giá vé và hỏi tiếp theo ngữ cảnh. Backend xử lý yêu cầu, gọi mô hình khi được bật và truy vấn dữ liệu hệ thống.
- Quản trị: quản lý phim, phòng, ghế, suất chiếu, vé, đơn hàng, dịch vụ, voucher, nội dung, nhân viên, phân quyền và báo cáo.

## Chạy trên máy phát triển

Cần Node.js và npm. Chạy các lệnh trong thư mục `FE_K24`:

```powershell
npm ci
```

Tạo `.env.local` từ `.env.example` nếu chưa có. Giữ nguyên file cấu hình đang dùng khi tiếp tục một môi trường đã thiết lập.

```dotenv
VITE_API_BASE_URL=http://127.0.0.1:8000/api
VITE_GOOGLE_CLIENT_ID=
```

`VITE_API_BASE_URL` là địa chỉ backend, bao gồm `/api`. Nếu không đặt biến này, frontend dùng địa chỉ trong `src/config/tenant.json`. Client ID của Google là giá trị công khai; không đặt Client Secret hoặc khóa API chatbot vào biến `VITE_...`.

Khởi động backend theo [hướng dẫn backend](../BE_K24/README.md), rồi chạy:

```powershell
npm run dev -- --host 127.0.0.1 --port 5173
```

Mở địa chỉ Vite in ra trong terminal. Khi dùng Google, origin phải khớp cấu hình Google Cloud và backend. Dùng cùng hostname cho hai phía, ví dụ `127.0.0.1:5173` và `127.0.0.1:8000`.

## Kiểm thử và build

```powershell
node --test
npm run build
```

Các bài kiểm thử nằm trong `src/utils/__tests__`, bao gồm tài khoản, phiên đăng nhập, Google, điều hướng chatbot, dữ liệu quản trị và báo cáo. Kiểm thử tự động không thay thế việc đăng nhập Google thật hoặc xác nhận giao dịch thanh toán trong môi trường triển khai.

Build tạo thư mục `dist/`. Xem thử bản build:

```powershell
npm run preview
```

## Cấu trúc chính

| Thư mục | Vai trò |
|---|---|
| `src/components/Client` | Trang dành cho khách hàng |
| `src/components/Admin` | Trang quản trị |
| `src/layout` | Bố cục, menu, footer và chatbot |
| `src/router` | Route và kiểm tra phiên theo khu vực |
| `src/services` | Luồng gọi API Google |
| `src/utils` | Địa chỉ API, phiên khách hàng, kiểm tra dữ liệu và tiện ích |
| `src/assets` | CSS, JavaScript và hình ảnh giao diện |
| `public` | Tài nguyên tĩnh được phục vụ trực tiếp |

Frontend gửi yêu cầu đến Laravel qua Axios. Chatbot gửi tin nhắn và context đến `/client/chatbot/message`; backend trả nội dung và dữ liệu hiển thị. Khóa của nhà cung cấp AI chỉ nằm ở backend. Google dùng callback nhận ID token rồi gửi token đến backend để xác minh; xem [cấu hình Google](docs/GOOGLE_AUTH.md).

## Triển khai

Đặt `VITE_API_BASE_URL` và `VITE_GOOGLE_CLIENT_ID` phù hợp trước khi chạy `npm run build`. Những biến này được đưa vào bản build, nên thay đổi chúng cần build lại. Máy chủ web phục vụ `dist/` và chuyển các đường dẫn Vue Router về `index.html`.

Kiểm tra origin Google, CORS, cookie và HTTPS của backend trước khi dùng môi trường thật. Script `scripts/deploy-flashpanel.sh` có sẵn địa chỉ backend và thao tác cập nhật Git; đọc và điều chỉnh theo môi trường trước khi chạy.

Không đưa `.env.local`, log phát triển hoặc dữ liệu riêng vào gói bàn giao. Giữ `package-lock.json` để cài đặt đúng phiên bản dependency.

## Tài liệu liên quan

- [Đăng nhập Google](docs/GOOGLE_AUTH.md)
- [Backend Laravel](../BE_K24/README.md)
- [Luồng chatbot và API AI](../BE_K24/docs/CHATBOT_API_DIRECTION.md)
