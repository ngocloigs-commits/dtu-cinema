<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BaiVietSeeder extends Seeder
{
    public function run(): void
    {
        $articles = [
            $this->article(
                'Lịch chiếu cuối tháng 5/2026: phim gia đình, kinh dị và hoạt hình cùng lên rạp',
                'DTUCinema cập nhật nhóm phim đang chiếu và sắp chiếu nổi bật để khán giả dễ chọn suất phù hợp.',
                '<p>Cuối tháng 5/2026, lịch chiếu tại DTUCinema có nhiều lựa chọn khác nhau: phim gia đình, hoạt hình, kinh dị châu Á và các tựa hành động quốc tế. Sự đa dạng này giúp khán giả chọn phim theo tâm trạng thay vì chỉ chạy theo một dòng phim duy nhất.</p><p>Nếu đi cùng gia đình, các phim hoạt hình và phiêu lưu là lựa chọn dễ xem. Với nhóm bạn thích cảm giác mạnh, các phim kinh dị, bí ẩn và giật gân đang có nhiều khung giờ tối. Khán giả muốn đặt vé nhanh có thể xem trailer, đọc tóm tắt nội dung, kiểm tra đánh giá trung bình rồi chọn suất chiếu ngay trên trang chi tiết phim.</p>',
                'https://cdn.moveek.com/storage/media/cache/tall/69fee9bf698e8359696270.jpg',
                'lịch chiếu, phim mới, tháng 5 2026',
                0
            ),
            $this->article(
                'Kinh dị châu Á phủ sóng mùa hè: xem sao cho trọn cảm giác rạp',
                'Các tựa kinh dị Việt Nam, Thái Lan, Hàn Quốc, Nhật Bản và Indonesia đang tạo nhiều lựa chọn cho fan thể loại này.',
                '<p>Dòng phim kinh dị châu Á thường mạnh ở không khí, âm thanh và cảm giác căng thẳng kéo dài. Khi xem tại rạp, những yếu tố này rõ hơn nhờ màn hình lớn, âm thanh vòm và không gian tối.</p><p>Khán giả nên xem trailer trước để chọn mức độ phù hợp. Nếu dễ bị ảnh hưởng bởi jumpscare, hãy ưu tiên suất chiều hoặc đi theo nhóm. Với những phim bí ẩn, việc đọc đánh giá từ người đã xem cũng giúp bạn biết phim thiên về hù dọa, điều tra hay tâm lý.</p>',
                'https://cdn.moveek.com/storage/media/cache/tall/69d4908c16db9598942516.jpg',
                'kinh dị, bí ẩn, châu Á',
                1
            ),
            $this->article(
                'Phim Việt tháng 6/2026: kinh dị và tâm lý sẵn sàng ra rạp',
                'Nhóm phim Việt sắp chiếu tiếp tục khai thác đề tài tâm lý, gia đình và truyền thuyết dân gian.',
                '<p>Tháng 6/2026, danh sách phim Việt tại DTUCinema có thêm nhiều tựa phim mới với màu sắc rõ ràng: kinh dị, tâm lý và bí ẩn. Đây là nhóm thể loại phù hợp với khán giả muốn tìm câu chuyện gần gũi nhưng vẫn có yếu tố rạp chiếu mạnh.</p><p>Điểm đáng chú ý là nhiều phim chọn bối cảnh Việt Nam, khai thác truyền thuyết, gia đình và các mối quan hệ cá nhân. Khi dữ liệu lịch chiếu được cập nhật, khán giả có thể theo dõi từng ngày, từng suất và đặt vé trực tiếp.</p>',
                'https://cdn.moveek.com/storage/media/cache/tall/6a0540a9329ad851349027.jpg',
                'phim Việt, tháng 6 2026, sắp chiếu',
                2
            ),
            $this->article(
                'Doraemon và Shin: sức hút bền bỉ của phim hoạt hình gia đình',
                'Hoạt hình Nhật Bản vẫn là lựa chọn an toàn cho nhóm bạn, gia đình và khán giả nhỏ tuổi.',
                '<p>Những thương hiệu hoạt hình quen thuộc như Doraemon và Shin vẫn giữ sức hút nhờ câu chuyện dễ xem, hình ảnh sáng và tinh thần phiêu lưu. Đây là nhóm phim phù hợp với suất cuối tuần hoặc các khung giờ sớm.</p><p>Khi chọn phim hoạt hình cho gia đình, khán giả nên kiểm tra ngôn ngữ hiển thị, phiên bản lồng tiếng hay phụ đề và thời lượng phim. Những thông tin này đã được đặt ngay trên trang chi tiết để việc đặt vé ít phải suy nghĩ hơn.</p>',
                'https://cdn.moveek.com/storage/media/cache/tall/69d9ea2689556333971331.jpg',
                'hoạt hình, gia đình, Nhật Bản',
                3
            ),
            $this->article(
                'Đặt vé online: chọn suất chiếu, ghế và combo nhanh hơn',
                'Một flow đặt vé rõ ràng giúp khán giả hạn chế chờ đợi và dễ kiểm soát chi phí trước khi đến rạp.',
                '<p>Đặt vé online không chỉ giúp giữ ghế trước mà còn giúp khán giả chủ động chọn suất chiếu, kiểm tra giá và thêm combo dịch vụ nếu cần. Với những ngày cuối tuần, việc đặt sớm giúp tránh tình trạng hết ghế đẹp.</p><p>Trên DTUCinema, người dùng có thể đi từ trang phim, chọn ngày, chọn giờ, sau đó tiếp tục sang màn đặt vé. Flow này đặc biệt hữu ích khi đi theo nhóm vì mọi người có thể thống nhất giờ chiếu trước khi thanh toán.</p>',
                'https://cdn.moveek.com/storage/media/cache/tall/69e8a80414603761998494.png',
                'đặt vé online, ghế, combo',
                4
            ),
            $this->article(
                'Trước khi mua vé: đọc trailer, thể loại và đánh giá cộng đồng',
                'Điểm đánh giá trung bình và bình luận thật giúp khán giả chọn phim tự tin hơn.',
                '<p>Một poster đẹp chưa đủ để quyết định mua vé. Khán giả hiện thường xem trailer, đọc thể loại, kiểm tra thời lượng và tham khảo phản hồi từ người đã xem trước khi chọn phim.</p><p>Vì vậy, khu vực đánh giá phim được cập nhật để hiển thị dữ liệu thật. Khi nhiều người gửi điểm số và bình luận, điểm trung bình sẽ phản ánh rõ hơn chất lượng trải nghiệm tại rạp.</p>',
                'https://cdn.moveek.com/storage/media/cache/tall/69f04db4df1ca161839543.jpg',
                'review phim, đánh giá, trailer',
                5
            ),
            $this->article(
                'Mùa phim hè 2026: nhiều lựa chọn cho từng nhóm khán giả',
                'Từ phim hành động đến tâm lý, lịch phim hè có đủ lựa chọn cho người đi một mình, cặp đôi và gia đình.',
                '<p>Mùa phim hè thường là thời điểm khán giả ra rạp nhiều hơn. Những phim có tiết tấu nhanh phù hợp với nhóm bạn, còn các phim tâm lý hoặc gia đình hợp với khán giả muốn một buổi xem nhẹ nhàng.</p><p>Điểm quan trọng là chọn đúng khung giờ. Suất tối phù hợp cho phim kinh dị và hành động, trong khi suất chiều hoặc cuối tuần thường dễ đi với gia đình. Trang chi tiết phim hiện hiển thị lịch chiếu theo ngày để người dùng chọn nhanh hơn.</p>',
                'https://cdn.moveek.com/storage/media/cache/tall/6a0a8124f12e1331583059.jpg',
                'mùa phim hè, phim rạp, lịch chiếu',
                6
            ),
            $this->article(
                'Trải nghiệm cinematic tại DTUCinema: từ màn hình lớn đến đánh giá thật',
                'DTUCinema tiếp tục hoàn thiện giao diện xem phim, bài viết và đánh giá để dữ liệu trên website sát với trải nghiệm rạp hơn.',
                '<p>Một website đặt vé tốt cần cho người dùng đủ thông tin trước khi quyết định: phim đang chiếu, phim sắp chiếu, lịch chiếu, giá vé, bài viết liên quan và đánh giá từ khán giả thật.</p><p>Với phần bài viết được làm mới và khu vực đánh giá phim được kết nối dữ liệu, trải nghiệm trên DTUCinema trở nên liền mạch hơn. Người dùng có thể đọc tin, xem chi tiết phim, gửi đánh giá và xem phản hồi cộng đồng ngay trong cùng một flow.</p>',
                'https://cdn.moveek.com/storage/media/cache/tall/69b7beb4106e9777364973.jpg',
                'DTUCinema, trải nghiệm rạp, đánh giá thật',
                7
            ),
        ];

        DB::table('bai_viets')->truncate();
        DB::table('bai_viets')->insert($articles);
    }

    private function article(
        string $title,
        string $summary,
        string $content,
        string $image,
        string $tags,
        int $daysAgo
    ): array {
        $createdAt = now()->subDays($daysAgo);

        return [
            'tieu_de' => $title,
            'mo_ta_ngan' => $summary,
            'noi_dung' => $content,
            'hinh_anh' => $image,
            'tag' => $tags,
            'tinh_trang' => 1,
            'created_at' => $createdAt,
            'updated_at' => now(),
        ];
    }
}
