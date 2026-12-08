# Chatbot DTUCinema: tích hợp API và ngữ cảnh

Chatbot kết hợp phân tích ngôn ngữ bằng API với nghiệp vụ trong Laravel. Model mặc định là `gpt-5.6-terra`, qua giao thức tương thích OpenAI. Model nhận diện yêu cầu; backend quyết định truy vấn dữ liệu và câu trả lời cuối cùng.

## Luồng một câu hỏi

1. Frontend gửi `POST /api/client/chatbot/message` với `message` và `context` từ câu trả lời trước, nếu có. Giới hạn là 1.000 ký tự cho câu hỏi, 4.096 ký tự cho token ngữ cảnh.
2. `ChatbotController` xác định khách hàng từ phiên Sanctum. `CinemaChatConversation` kiểm tra ngữ cảnh, lọc đầu vào và phân tích những thông tin rõ ràng trong câu hỏi.
3. Nếu bật chế độ live, `LiveChatIntentProvider` gửi câu hỏi hợp lệ, các trường ngữ cảnh công khai, ngày tham chiếu và múi giờ đến API. Lịch sử tin nhắn thô, token ngữ cảnh, tài khoản và bản ghi database không được gửi kèm.
4. API trả về JSON mô tả ý định. `ChatIntentPlan` và lớp hội thoại kiểm tra JSON trước khi sử dụng. Tên phim, ngày giờ hoặc loại ghế được nêu rõ trong câu hỏi được ưu tiên khi có xung đột với đề xuất từ model.
5. `CinemaChatDataService` đọc phim, suất chiếu và vé còn bán trong database. Câu hỏi hướng dẫn đặt vé, thanh toán, voucher hoặc tài khoản được chuyển đến `ChatbotSupportService`.
6. Backend trả câu trả lời, dữ liệu hiển thị và token ngữ cảnh mới. Frontend hiển thị kết quả và các thao tác liên quan.

Một số yêu cầu đã xác định rõ, câu hỏi ngoài phạm vi hoặc đề xuất phim theo quy tắc có thể được xử lý trực tiếp trong backend. Không phải mọi phản hồi thành công đều tương ứng với một lần gọi model.

## Yêu cầu gửi đến API

Backend gọi `POST /v1/chat/completions` bằng JSON và xác thực `Authorization: Bearer ...`. Payload có:

- `model`: tên model từ cấu hình.
- `messages`: một chỉ dẫn hệ thống và một nội dung người dùng chứa câu hỏi, ngữ cảnh đã lọc, ngày tham chiếu, múi giờ.
- `stream: false`.
- `response_format`: JSON Schema nghiêm ngặt.
- `max_completion_tokens`: giới hạn đầu ra trong khoảng 128–1.024 token.

Schema gồm 12 trường: `intent`, `movie_query`, `genre`, `date_from`, `date_to`, `date_offset`, `time_from`, `time_to`, `ticket_count`, `seat_type`, `mode`, `needs_clarification`. Các chế độ ngữ cảnh là `replace`, `continue` và `reset`.

Backend đọc `choices[0].message.content`, giải mã và kiểm tra đủ trường, kiểu dữ liệu, ngày giờ, số vé và giá trị cho phép. Kết quả thừa trường, JSON lỗi, tool call hoặc dữ liệu không hợp lệ bị loại bỏ. HTTP response tối đa 16 KiB, nội dung JSON kế hoạch tối đa 4 KiB.

## Cấu hình

`config/chatbot_api.php` đặt mặc định API ở trạng thái tắt. Khi không chạy test, cấu hình riêng trong `.runtime/chatbot-api-private.json` ghi đè các trường được hỗ trợ. File này không đưa lên Git và không trả về qua API.

| Trường | Ý nghĩa |
| --- | --- |
| `enabled`, `intent_enabled` | Cùng bằng `true` để bật phân tích qua API |
| `mode` | `live` để gọi dịch vụ thực, `disabled` để dùng xử lý nội bộ |
| `provider` | `openai-compatible` cho gateway hiện có hoặc `groq` cho Groq |
| `endpoint`, `approved_origin` | Cùng origin HTTPS của dịch vụ, không kèm đường dẫn `/v1` |
| `model` | Tên model do dịch vụ cung cấp |
| `api_key` | Khóa bí mật chỉ dùng ở backend |
| `timeout_seconds` | Giới hạn chờ phản hồi, 1–30 giây |
| `connect_timeout_seconds` | Giới hạn kết nối, 1–5 giây |
| `intent_max_completion_tokens` | Giới hạn token cho phân tích ý định |

Với `openai-compatible`, `LiveChatIntentProvider` tự nối `/v1/chat/completions`. Nó yêu cầu HTTPS, xác minh chứng chỉ TLS, kiểm tra origin đã cấu hình và không theo chuyển hướng. URL có thông tin đăng nhập, query, fragment hoặc đường dẫn tùy ý không được chấp nhận. Nếu dùng tunnel tạm thời, dịch vụ phụ thuộc tunnel còn hoạt động và cấu hình phải cập nhật khi origin thay đổi.

### Bật Groq trên Render

Đặt các biến sau tại **Environment** của Web Service, rồi deploy lại để nạp cấu hình. Dùng API key của tài khoản Groq Free với model được hỗ trợ. [Structured Outputs](https://console.groq.com/docs/structured-outputs) · [Hạn mức Free](https://console.groq.com/docs/rate-limits)

```dotenv
CHATBOT_API_ENABLED=true
CHATBOT_API_INTENT_ENABLED=true
CHATBOT_API_MODE=live
CHATBOT_API_PROVIDER=groq
CHATBOT_API_ENDPOINT=https://api.groq.com
CHATBOT_API_APPROVED_ORIGIN=https://api.groq.com
CHATBOT_API_MODEL=openai/gpt-oss-20b
CHATBOT_API_KEY=<khóa Groq, nhập trực tiếp trên Render>
```

Chế độ `groq` chỉ chấp nhận origin và model trên. Backend dùng đường dẫn cố định `/openai/v1/chat/completions`, yêu cầu JSON Schema nghiêm ngặt và kiểm tra lại mọi trường bằng bộ kiểm tra của dự án. Với `openai-compatible`, dùng cùng các biến, nhưng chọn tên model do gateway cung cấp và đặt cả hai origin bằng origin HTTPS của gateway.

Render đọc các biến cấu hình từ môi trường lúc khởi động. Khi chạy local, trường nào có trong `.runtime/chatbot-api-private.json` vẫn ghi đè biến môi trường tương ứng. File riêng này được bỏ qua trong bộ test và không nằm trong Docker image.

Hạn mức chung mặc định là 5 lần gọi bên ngoài mỗi phút và 100 lần mỗi 24 giờ, kể cả lỗi từ upstream. Có thể chỉnh qua `CHATBOT_API_RATE_LIMIT_PER_MINUTE` và `CHATBOT_API_RATE_LIMIT_PER_DAY`. Render dùng cache database để lưu bộ đếm. Khi hết lượt hoặc dịch vụ model không phản hồi, chatbot dùng trình phân tích nội bộ.

Bật `CHATBOT_API_LOG_EVENTS=true` để xem log `Chatbot upstream`. `accepted` cho biết Laravel đã nhận và kiểm tra được một kế hoạch hợp lệ từ upstream. Log chỉ có tên nhà cung cấp, loại kết quả và HTTP status nếu có.

Sau khi thay đổi cấu hình có cache, chạy `php artisan config:clear` hoặc tạo lại cache trong quy trình triển khai. Không đặt khóa API trong biến `VITE_...`, source frontend, log hay tài liệu.

## Dữ liệu và quyền thao tác

Model chỉ phân tích ý định và các trường tìm kiếm. Giá vé, ngày chiếu, phòng, ghế và số chỗ còn lại do backend truy vấn. Model không nhận quyền chạy SQL, tạo đơn, giữ ghế, thay đổi tài khoản hoặc thanh toán. Các thao tác đặt vé vẫn đi qua API nghiệp vụ và bước xác nhận của người dùng.

`ChatInputGuard` chặn một số mẫu thông tin nhạy cảm và yêu cầu vượt phạm vi trước khi gọi API. Đây là bộ lọc theo mẫu, không phải cơ chế nhận diện đầy đủ mọi dạng dữ liệu cá nhân. Các API đơn hàng và tài khoản vẫn kiểm tra phiên đăng nhập riêng.

## Ghi nhớ ngữ cảnh

`ChatConversationContext` mã hóa các trường tìm kiếm đã kiểm tra, phiên bản, thời hạn và mã ràng buộc chủ thể. Token hết hạn sau 30 phút; khách đã đăng nhập được ràng buộc với tài khoản, còn khách chưa đăng nhập dùng phạm vi công khai.

Frontend giữ token trong bộ nhớ, xóa khi đổi danh tính hoặc chọn trực tiếp phim/lịch/đặt vé. Đóng rồi mở lại khung chat trong cùng trang có thể giữ ngữ cảnh; tải lại trang chưa khôi phục lịch sử. Mỗi câu hỏi tiếp đều đọc lại dữ liệu rạp hiện tại.

Nếu giờ yêu cầu không có suất phù hợp, backend có thể gợi ý suất trong vòng 90 phút cùng ngày và ghi rõ là lựa chọn thay thế. Các yêu cầu giờ chính xác hoặc khoảng trước/sau không bị tự nới rộng.

## Lỗi dịch vụ và kiểm thử

Timeout, lỗi HTTP hoặc kế hoạch không hợp lệ làm chatbot quay về `CinemaChatParser`. Câu hỏi chưa đủ thông tin được yêu cầu làm rõ. Lỗi API không được dùng làm lý do để tự tạo dữ liệu phim, lịch hoặc giá.

`ApiChatIntentProvider` cung cấp hợp đồng giả lập cho test; chế độ live sử dụng lớp kế thừa `LiveChatIntentProvider`. Nhánh `ApiChatResponseProvider`/`GuardedChatResponse` kiểm thử phần mở đầu/kết câu; ngoài test, provider trình bày này bị tắt, nên nó không thực hiện lần gọi model thứ hai.

Bộ test dùng SQLite trong bộ nhớ, chặn HTTP chưa giả lập và bỏ qua file cấu hình riêng. Các nhóm `CinemaChatTest`, `NaturalChatTest`, `LiveChatIntentProviderTest`, `LiveContextRegressionTest` và các bộ câu hỏi tiếng Việt kiểm tra hội thoại, dữ liệu, ngữ cảnh và lỗi tích hợp. Chạy từ `BE_K24`:

```powershell
php vendor/bin/phpunit --do-not-cache-result
```

Test giả lập không đo được độ chính xác hoặc độ sẵn sàng của nhà cung cấp thực tế. Khi kiểm tra live, đối chiếu thêm request đã gửi, phản hồi API và kết quả từ database; không chỉ dựa vào việc chatbot có trả lời.
