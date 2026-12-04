# Bổ sung lịch chiếu vào chỗ trống

`cinema:varied-schedule --from=2026-11-15 --to=2027-01-01 --dry-run` lập lịch thử và rollback. Bỏ `--dry-run` để lưu. Ngày cuối được tính trọn ngày; khoảng tối đa 101 ngày. Command không đồng bộ lại catalog, không xóa hoặc sửa suất, vé, ghế, phim hiện có.

Service chọn phim công khai có ngày phát hành trong khoảng, chỉ tạo suất từ ngày phát hành. Không dùng thời điểm kết thúc đợt chiếu cũ để loại bỏ phim, vì mục đích là bổ sung lịch demo tới mốc yêu cầu. Phim thiếu thời lượng dùng `scheduling_runtime_minutes` trong catalog hoặc 180 phút dự phòng, không ghi thời lượng giả vào bản ghi phim.

Giờ bắt đầu trong khoảng 09:00–23:00. Suất 23:00 có thể kết thúc sau nửa đêm; khoảng kết thúc nhỏ hơn giờ bắt đầu biểu thị ngày kế tiếp theo schema hiện tại. Mọi kiểm tra xung đột tính cả ngày trước/sau và 15 phút chuyển suất. Lịch ưu tiên phim chưa có suất, sau đó cân bằng số lần xuất hiện và luân phiên phòng/phim/độ lệch phút giữa các ngày. Không bảo đảm mỗi phim chiếu mỗi ngày nếu phòng đã kín.

Chỉ phòng đang hoạt động được dùng. Ghế thiếu được bổ sung đúng sơ đồ hiện có (hàng cuối dùng ghế đôi, nửa số cột); ghế hiện có không bị đổi loại/giá/trạng thái. Suất mới nhận vé cho tất cả ghế hoạt động hợp lệ, giá theo ghế +5.000đ từ 14:00, +10.000đ từ 19:00. Không sửa vé cũ hoặc kích hoạt lại ghế tắt.

Đợt 15/11/2026: đã bổ sung 929 suất, 73.256 vé cho 43 phim đủ ngày phát hành tới 01/01/2027; sơ đồ đã đủ nên không thêm ghế. Bốn phim phát hành sau mốc cuối không được xếp sớm. Dữ liệu cũ giữ nguyên, kể cả lịch sau 01/01. Không đổi trạng thái phim; các phim còn trạng thái “sắp chiếu” vẫn chịu quy tắc hiển thị/đặt vé hiện có của ứng dụng.

Bằng chứng ngoài repository tại `outputs/varied-schedule-20261115`: backup `before.sqlite`, kết quả `applied.json`, đối chiếu `applied-verification.json`, script kiểm tra chỉ đọc `verify_schedule.py`, báo cáo test và ảnh chatbot đọc suất mới.
