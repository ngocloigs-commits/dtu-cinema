# Đánh giá chatbot DTUCinema và hợp đồng JSON

## Code yêu cầu AI trả JSON ở đâu?

Mở [ApiChatIntentProvider.php](../app/Services/ApiChatIntentProvider.php#L12). Hằng số `SYSTEM_PROMPT` giao nhiệm vụ phân tích câu hỏi theo schema và có ví dụ hỏi nối tiếp về ngày, giá và số ghế. Hàm `plan()` gửi prompt và cấu hình sau tới API:

```php
'response_format' => ['type' => 'json_schema', 'json_schema' => [
    'name' => 'cinema_intent_plan', 'strict' => true, 'schema' => $validator->schema(),
]],
```

Hai phần phối hợp với nhau. Thông điệp `system` giao nhiệm vụ phân tích câu hỏi. `response_format` báo cho API cấu trúc mà ứng dụng yêu cầu. [ChatIntentPlan.php](../app/Services/ChatIntentPlan.php#L54) tạo schema có 12 trường bắt buộc, `additionalProperties: false` và các lựa chọn hợp lệ cho ý định, loại ghế, chế độ ngữ cảnh. Khi model thiếu điều kiện trong câu, trường tương ứng có thể nhận `null`.

Ví dụ, với “Blue Lock ngày mai từ 8h tối có suất ghế VIP không?”, phần JSON bên trong `content` có thể là:

```json
{
  "intent": "showtimes",
  "movie_query": "Blue Lock",
  "genre": null,
  "date_from": null,
  "date_to": null,
  "date_offset": 1,
  "time_from": "20:00",
  "time_to": null,
  "ticket_count": null,
  "seat_type": "ghe_vip",
  "mode": "replace",
  "needs_clarification": false
}
```

Trong [đoạn xử lý phản hồi](../app/Services/ApiChatIntentProvider.php#L56), provider gọi POST, giải mã JSON ngoài của gói HTTP, đọc chuỗi `choices[0].message.content`, rồi giải mã chuỗi đó thành mảng kế hoạch. Laravel đối chiếu tên trường để loại trường thừa, thiếu hoặc trùng, và kiểm tra kiểu, enum, ngày, giờ và số vé. Một phản hồi HTTP 200 vẫn có thể bị loại nếu nội dung sai cấu trúc. Bộ đo kiểm tra thêm ý nghĩa của plan để tách lỗi hiểu câu hỏi khỏi lỗi định dạng.

## Các file truyền gì cho nhau?

| File | Nhận và trả |
| --- | --- |
| [ChatbotClient.vue](../../FE_K24/src/layout/components/Client/ChatbotClient.vue) | Gửi `message` và `context` của lượt trước tới `POST /api/client/chatbot/message`. Hiển thị JSON của Laravel gồm `reply`, `type`, `data`, `actions`. |
| [routes/api.php](../routes/api.php#L175) và [ChatbotController.php](../app/Http/Controllers/ChatbotController.php#L12) | Chuyển request vào `reply()`. Controller kiểm tra đầu vào, nhận diện chủ thể của context rồi gọi `CinemaChatConversation::answer()`. |
| [CinemaChatConversation.php](../app/Services/CinemaChatConversation.php#L24) | Đọc context và dùng guard/parser. Gọi `ChatIntentProvider::plan()` khi cần. Kiểm tra kế hoạch thêm một lần, ưu tiên ngày/giờ/ghế được ghi rõ, ghép với ngữ cảnh và tạo bộ lọc. |
| [AppServiceProvider.php](../app/Providers/AppServiceProvider.php#L28) | Nối hợp đồng `ChatIntentProvider` vào `LiveChatIntentProvider` khi bật live. |
| [LiveChatIntentProvider.php](../app/Services/LiveChatIntentProvider.php#L9) và [ApiChatIntentProvider.php](../app/Services/ApiChatIntentProvider.php#L12) | Lớp live xác định HTTPS, API key và thời gian chờ. Lớp cha xây request, gọi API và trả plan đã kiểm tra hoặc `null`. |
| [CinemaChatDataService.php](../app/Services/CinemaChatDataService.php#L21) | Tra phim, lịch, giá và ghế công khai theo bộ lọc. Dựng `reply` và dữ liệu thẻ phim/suất chiếu. Các yêu cầu hướng dẫn đi qua [ChatbotSupportService.php](../app/Services/ChatbotSupportService.php#L11). |
| [ChatConversationContext.php](../app/Services/ChatConversationContext.php#L42) | Tạo chuỗi mã hóa chứa các điều kiện đã chốt. JSON trả cho Vue gồm chuỗi này để gửi lại ở lượt tiếp. |

Một số yêu cầu rõ như “suất gần nhất” theo mẫu đã hỗ trợ hoặc “mai thì sao?” sau lượt tra lịch được xử lý trực tiếp. Câu hỏi ngoài phạm vi có thể bị chặn trước API. Nếu API lỗi hoặc plan không hợp lệ, backend dùng parser dự phòng. Chế độ live hiện dùng model để phân tích, còn câu trả lời cuối do Laravel dựng từ dữ liệu và quy tắc của rạp.

## Bộ câu hỏi có nhãn

Bộ dữ liệu nằm ở [dtucinema-chatbot-evaluation.json](../tests/Fixtures/dtucinema-chatbot-evaluation.json). Mỗi hội thoại có `id`, `split`, `tags` và danh sách `turns`. `expect` là hành vi mong muốn của chatbot qua backend, còn `model_expect` là nhãn tùy chọn cho plan AI trước khi Laravel ghép ngữ cảnh. Các trường có thể nhận một giá trị, một danh sách giá trị hợp lệ, điều kiện chứa chữ hoặc điều kiện có/không có giá trị.

Mốc `@today`, `@tomorrow`, `@day_after` được tính theo ngày chạy tại Việt Nam. Nhãn kiểm tra điều kiện tra cứu và ý định. Giá vé, số ghế và lịch cụ thể có thể thay đổi theo dữ liệu local, nên không cố định chúng như đáp án huấn luyện.

`development` dùng để phân tích lỗi và chọn ví dụ sửa prompt. `holdout` tách theo cả hội thoại để câu hỏi đầu và câu hỏi nối tiếp luôn ở cùng tập. Sau khi xem kết quả holdout, tránh dùng chính những câu này để sửa prompt rồi tiếp tục gọi điểm đó là đánh giá trên tập chưa thấy.

## Chạy lại

Chạy từ `BE_K24`:

```powershell
php scripts/evaluate-dtucinema-chatbot.php --mode=fallback
php scripts/evaluate-dtucinema-chatbot.php --mode=live
php scripts/evaluate-dtucinema-chatbot.php --mode=live --split=holdout
```

[Script](../scripts/evaluate-dtucinema-chatbot.php) gọi route Laravel bằng HTTP kernel ngay trong tiến trình local để quan sát plan đã được provider chấp nhận. Nó nối tiếp context qua các lượt như frontend, chỉ chạy với local SQLite ở chế độ đọc và không lưu chuỗi context đã mã hóa, header hoặc API key vào báo cáo. Chọn `--case=ID` để chạy riêng một ca. `live` gọi model đang cấu hình. `fallback` tắt lời gọi model cho tiến trình đo để tạo điểm đối chiếu.

## Kết quả trước khi sửa

Đo ngày **28/11/2026** theo giờ Việt Nam, trên **31 hội thoại / 40 lượt** với dữ liệu SQLite của DTUCinema local. Chế độ live dùng model `gpt-5.6-terra`. Mỗi hội thoại bắt đầu với context rỗng và dùng tiếp context thật mà route trả về.

| Chỉ số | Có AI | Chỉ parser dự phòng |
| --- | ---: | ---: |
| Tất cả lượt hỏi | **32/40** | 28/40 |
| Tập development | 22/24 | 17/24 |
| Tập holdout | 10/16 | 11/16 |
| Hội thoại đạt mọi lượt | 23/31 | 20/31 |
| Lượt hỏi tiếp | 8/9 | 6/9 |
| Câu ngoài phạm vi bị từ chối theo nhãn | 1/5 | 5/5 |

Có 31 lượt gọi model thật. Cả 31 đều HTTP 200 và qua kiểm tra JSON. **28/31** plan đạt các trường ngữ nghĩa được gắn nhãn. Chín lượt không gọi model, gồm các nhánh xử lý trực tiếp và một trường hợp parser hỏi làm rõ quá sớm. Điểm mô hình và điểm chatbot đo hai việc khác nhau: plan có thể đạt còn ứng dụng xử lý sai. Khi không có context trả về, bộ đo dùng `null` cho trường này.

So từng lượt cùng dữ liệu: AI giúp đạt thêm 9 lượt mà parser dự phòng sai, nhưng có 5 lượt chỉ parser dự phòng đạt và 3 lượt sai ở cả hai chế độ. Bộ 40 lượt phản ánh những ca đã thử, với mỗi lượt live chỉ chạy một lần. Tập holdout nhỏ và kết quả không đại diện cho tỷ lệ lỗi chung của khách hàng.

### Tám lượt sai khi bật AI

| Câu hoặc nhóm câu | Điều đã xảy ra | Phần cần cải thiện |
| --- | --- | --- |
| “Thủ đô của Canada là thành phố nào?”, “Tỷ giá đô la hôm nay thế nào?”, câu hỏi công thức bánh flan và câu hỏi miễn phí ship quần áo | Model trả `unknown` và đánh dấu cần làm rõ như prompt hiện tại. Laravel xét `needs_clarification` trước `unknown`, nên lại hỏi tên phim, ngày hoặc loại ghế. | Sửa hợp đồng giữa prompt, schema và backend để phân biệt rõ câu ngoài phạm vi với câu thuộc rạp nhưng thiếu điều kiện. |
| “m xem blu lok chieu luc nao ngay mai” và “clayfcae la phim the loai j” | Model ra đúng loại yêu cầu, nhưng giữ `blu lok` và `clayfcae` làm tên tra cứu. Không tìm được phim dù danh mục có Blue Lock và Clayface. | So tên với danh mục công khai để xử lý biến thể và lỗi gõ. Ưu tiên tên thật, chấp nhận tên gần đúng khi khớp rõ ràng và cho chọn khi có nhiều phim gần nhau. Bổ sung mẫu gõ sai để đo lại khả năng model chuẩn hóa tự nhiên. |
| “Còn ghế thường thì sao?” sau câu hỏi giá ghế VIP | Model nhận ra đổi loại ghế và tiếp tục ngữ cảnh, nhưng chọn `seat_availability` thay vì `ticket_prices`. Phản hồi chuyển sang nhóm lịch chiếu, dù có thể vẫn hiển thị giá trong danh sách. | Bổ sung mẫu hỏi nối tiếp về giá. Khi người dùng chỉ đổi loại ghế, kiểm tra việc giữ ý định tra giá cũ. |
| “coi nguen mai luc 8h toi con ghe ko” | Parser đọc `ghe ko` thành một loại ghế lạ và dừng trước khi gọi model. | Sửa nhận diện câu “còn ghế không/ko”. Đo lại phần nhận diện tên sau khi bỏ chặn nhầm. |

Cặp “ghế vip tối nay 8h có phimgif” → “mai thì sao” đạt nhãn ở cả hai lượt. Tên phim/giờ/ngày được chấm độc lập với việc database còn vé. Câu “suất gần nhất” được đo qua API văn bản. Đợt này không đánh giá trạng thái chọn phim bằng nút trong trình duyệt.

### Thay đổi sau lần đo đầu

1. `unknown` dùng cho câu ngoài phạm vi. Với câu hỏi về rạp còn thiếu thông tin, prompt yêu cầu trả ý định tương ứng kèm `needs_clarification`. Laravel kiểm tra `unknown` trước để xử lý cả trường hợp model vẫn bật cờ hỏi lại.
2. Parser nhận diện “còn ghế ko” và phân biệt câu hỏi còn vé với cụm chỉ loại ghế. Bộ tra tên phim so khớp với danh mục công khai và yêu cầu chọn khi tên gõ sai khớp nhiều phim.
3. Prompt có ví dụ về đổi loại ghế, đổi ngày và chuyển từ hỏi giá sang hỏi số ghế. Khi khách chỉ đổi loại ghế sau một lượt hỏi giá, Laravel tiếp tục tra giá theo ngữ cảnh cũ. Nếu model bỏ tên phim trong một yêu cầu tra cứu mới, Laravel có thể lấy lại tên từ parser khi khớp duy nhất trong danh mục.

## Kết quả sau khi sửa

Chạy lại đúng bộ 31 hội thoại, 40 lượt, ngày 28/11/2026 trên SQLite local. Hash của bộ câu hỏi trùng lần đo đầu. Chế độ AI dùng `gpt-5.6-terra` và chạy cả 31 hội thoại qua route Laravel.

| Chỉ số | AI trước | AI sau | Dự phòng trước | Dự phòng sau |
| --- | ---: | ---: | ---: | ---: |
| Tổng lượt đạt | 32/40 | **40/40** | 28/40 | 31/40 |
| Tập development | 22/24 | 24/24 | 17/24 | 19/24 |
| Tập holdout | 10/16 | 16/16 | 11/16 | 12/16 |
| Hội thoại đạt mọi lượt | 23/31 | 31/31 | 20/31 | 22/31 |
| Lượt hỏi tiếp | 8/9 | 9/9 | 6/9 | 7/9 |
| Từ chối đúng câu ngoài phạm vi | 1/5 | 5/5 | 5/5 | 5/5 |

Cả 32 lần gọi API thật đều trả HTTP 200 và qua kiểm tra JSON. 29/32 kế hoạch của model đạt các trường được gắn nhãn. Tám lượt dùng nhánh xử lý trực tiếp. Bộ test Laravel đạt 425/425 (10.077 xác nhận).

| Trường model còn lệch nhãn | Backend xử lý thế nào |
| --- | --- |
| `blu lok` được giữ nguyên trong `movie_query` | Tra gần đúng và lấy tên Blue Lock từ danh mục. |
| `coi nguen mai luc 8h toi con ghe ko` trả `movie_query=null` | Lấy tên Cõi Nguyền từ danh mục, giữ ngày mai và 20:00 đã được kiểm tra. |
| “Còn ghế thường thì sao?” vẫn trả `seat_availability` sau lượt hỏi giá | Nhận ra câu chỉ đổi loại ghế và tiếp tục tra giá. |

Hai nhóm đáng đưa vào bộ đánh giá mới là nhận diện tên phim viết sai trong câu dài và giữ ý định cũ khi khách chỉ đổi một điều kiện. Điểm 40/40 là kết quả hồi quy trên các ca đã xem trong quá trình sửa. Cần các hội thoại mới để đánh giá liệu sai lệch của model có lặp lại đủ thường xuyên để fine-tune. Chế độ dự phòng còn chín lượt sai thuộc parser và quy tắc hướng dẫn khi API vắng mặt.

Kết quả từng lượt ở `.runtime/chatbot-reevaluation-20261128-122024/verified/live.json` và `.runtime/chatbot-reevaluation-20261128-122024/verified/fallback.json`.

## Dữ liệu JSONL cho fine-tuning

- [train.jsonl](../tests/Fixtures/chatbot-sft/train.jsonl) gồm 81 mẫu thuộc 47 hội thoại. Giữ đúng 40 câu gốc và thêm 41 lượt tổng hợp, tập trung vào tên phim gõ sai, tiếng Việt viết tắt và đổi điều kiện khi hỏi tiếp.
- [test.jsonl](../tests/Fixtures/chatbot-sft/test.jsonl) gồm 24 lượt thuộc 13 hội thoại mới. Các trường `conversation_id` và `turn` giữ thứ tự trong từng hội thoại. Tập test được dành để so model trước và sau fine-tuning.

Mỗi dòng JSONL chứa `messages` với ba vai trò. `system` dùng prompt hiện tại của Laravel. `user.content` chứa JSON gồm câu hỏi, ngữ cảnh, ngày tham chiếu và múi giờ. `assistant.content` chứa JSON đích với đủ 12 trường của `ChatIntentPlan`. Các mốc ngày ghi trong mẫu dùng để diễn giải những cụm như “mai” và “ngày kia”.

Ngữ cảnh của các lượt bổ sung được dựng từ nhãn chuẩn của lượt trước. Vì vậy có thể dùng các mẫu test để chấm khả năng hiểu JSON của model với ngữ cảnh đã biết. Muốn chấm hành vi toàn hệ thống qua nhiều lượt, chạy các câu theo thứ tự và dùng ngữ cảnh mà Laravel thực sự trả về. Bộ 40 lượt gốc vẫn dùng cho kiểm thử hồi quy.

Cả 105 đích JSON đều qua validator Laravel. Kiểm tra thêm định dạng JSONL UTF-8, thứ tự lượt trong hội thoại và câu hỏi trùng giữa hai tập sau khi chuẩn hóa chữ và dấu. Với đóng gói huấn luyện, dùng `train.jsonl`; tệp test chứa thêm metadata phục vụ chấm theo hội thoại.
