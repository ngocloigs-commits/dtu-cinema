<?php

namespace App\Services;

use App\Models\DichVu;
use App\Models\DonHang;
use App\Models\Phim;

class ChatbotSupportService
{
    public function reply(string $message, bool $isLoggedIn = false): array
    {
        $message = trim($message);
        $normalized = $this->normalize($message);

        if ($message === '' || $normalized === '') {
            return $this->unhandled();
        }

        if ($this->isShortGreeting($normalized)) {
            return $this->handled(
                'greeting',
                'Xin chào! Mình có thể hỗ trợ bạn xem phim, lịch chiếu, đặt vé, thanh toán, voucher, ghế ngồi, bắp nước và thông tin liên hệ của DTU Cinema.',
                0.95,
                [
                    $this->action('Lịch hôm nay', 'fa-regular fa-calendar-check', 'showtimes-date'),
                    $this->action('Phim đang chiếu', 'fa-solid fa-film', 'now-showing'),
                    $isLoggedIn
                        ? $this->action('Đặt vé nhanh', 'fa-solid fa-bolt', 'quick-booking')
                        : $this->action('Đăng nhập', 'fa-solid fa-right-to-bracket', 'open-login'),
                ]
            );
        }

        if ($this->matchesAny($normalized, ['nhan vien', 'nguoi that', 'tu van vien', 'gap ai', 'support', 'ho tro truc tiep'])) {
            return $this->humanSupportInfo();
        }

        if ($this->matchesAny($normalized, ['loi', 'khong duoc', 'khong dat duoc', 'khong thanh toan duoc', 'bi tru tien', 'da chuyen khoan', 'chua xac nhan', 'khong nhan ve', 'khong nhan mail', 'khong dang nhap duoc'])) {
            return $this->troubleshootingInfo($isLoggedIn);
        }

        if ($this->matchesAny($normalized, ['con ghe', 'con ve', 'het ghe', 'het ve', 'ghe trong', 've trong', 'kiem tra ghe', 'kiem tra ve'])) {
            return $this->availabilityInfo();
        }

        if ($this->matchesAny($normalized, ['suat toi', 'buoi toi', 'chieu toi', 'toi nay', 'cuoi tuan', 'thu 7', 'chu nhat', 'may gio co suat', 'chieu luc may gio', 'co suat nao'])) {
            return $this->showtimeInfo();
        }

        if ($this->matchesAny($normalized, ['mang do an', 'do an ngoai', 'nuoc ngoai', 'mang bap', 'mang nuoc'])) {
            return $this->outsideFoodInfo();
        }

        if ($this->wantsMovieRecommendation($normalized)) {
            return $this->movieRecommendation($normalized);
        }

        if ($this->matchesAny($normalized, ['bap', 'nuoc', 'combo', 'do an', 'thuc an', 'do uong', 'dich vu', 'popcorn'])) {
            return $this->serviceInfo();
        }

        if ($this->matchesAny($normalized, ['gia ve', 've bao nhieu', 'bao nhieu tien', 'gia ghe', 'gia phim', 'gia xem phim'])) {
            return $this->ticketPriceInfo();
        }

        if ($this->matchesAny($normalized, ['cach dat ve', 'huong dan dat ve', 'dat ve nhu the nao', 'mua ve nhu the nao', 'lam sao dat ve'])) {
            return $this->bookingGuide($isLoggedIn);
        }

        if ($this->matchesAny($normalized, ['thanh toan', 'chuyen khoan', 'qr', 'ma qr', 'ngan hang', 'sepay', 'tra tien', 'chua thanh toan'])) {
            return $this->paymentGuide();
        }

        if ($this->matchesAny($normalized, ['huy ve', 'huy don', 'doi ve', 'doi lich', 'hoan tien', 'qua han', 'giu ve', 'giu ghe', 'bao lau', 'thoi han', 'han thanh toan', 'bao lau thanh toan'])) {
            return $this->cancelAndHoldPolicy();
        }

        if ($this->matchesAny($normalized, ['voucher', 'ma giam gia', 'khuyen mai', 'uu dai', 'sinh nhat', 'diem tich luy', 'thanh vien'])) {
            return $this->voucherInfo($isLoggedIn);
        }

        if ($this->matchesAny($normalized, ['ghe doi', 'ghe vip', 'ghe thuong', 'loai ghe', 'chon ghe', 'so do ghe', 'hang ghe'])) {
            return $this->seatInfo();
        }

        if ($this->matchesAny($normalized, ['dia chi', 'o dau', 'duong nao', 'lien he', 'hotline', 'so dien thoai', 'email', 'fanpage'])) {
            return $this->contactInfo();
        }

        if ($this->matchesAny($normalized, ['gio mo cua', 'may gio mo', 'dong cua', 'hoat dong luc nao', '24/7', 'gio lam viec'])) {
            return $this->openingInfo();
        }

        if ($this->matchesAny($normalized, ['dang ky', 'dang nhap', 'quen mat khau', 'doi mat khau', 'tai khoan', 'profile', 'ho so'])) {
            return $this->accountGuide($isLoggedIn);
        }

        if ($this->matchesAny($normalized, ['cach binh luan', 'cach danh gia', 'danh gia nhu the nao', 'binh luan nhu the nao'])) {
            return $this->reviewGuide();
        }

        if ($this->matchesAny($normalized, ['tre em', 'do tuoi', 'phu hop cho be', 'gia dinh', 'kiem duyet'])) {
            return $this->ageSuitabilityInfo();
        }

        if ($this->looksLikeSupportQuestion($normalized)) {
            return $this->clarifySupport($isLoggedIn);
        }

        return $this->unhandled();
    }

    private function serviceInfo(): array
    {
        try {
            $services = DichVu::where('tinh_trang', 1)
                ->orderBy('ten_dich_vu')
                ->limit(6)
                ->get();
        } catch (\Throwable $exception) {
            return $this->handled(
                'service_info',
                'Bạn có thể chọn bắp nước/combo ở bước dịch vụ sau khi chọn ghế. Hiện mình chưa đọc được danh sách dịch vụ mới nhất, bạn thử lại sau một chút nhé.',
                0.7,
                [$this->action('Đặt vé nhanh', 'fa-solid fa-bolt', 'quick-booking')]
            );
        }

        if ($services->isEmpty()) {
            return $this->handled(
                'service_info',
                'Hiện hệ thống chưa có dịch vụ bắp nước/combo đang mở bán. Khi có dịch vụ, bạn sẽ thấy bước chọn bắp nước sau khi chọn ghế trong luồng đặt vé.',
                0.82,
                [$this->action('Đặt vé nhanh', 'fa-solid fa-bolt', 'quick-booking')]
            );
        }

        $items = $services
            ->map(fn ($service) => '- ' . $service->ten_dich_vu . ': ' . $this->formatCurrency($service->gia))
            ->implode("\n");

        return $this->handled(
            'service_info',
            "Các dịch vụ đang có trên hệ thống:\n{$items}\n\nBạn có thể thêm bắp nước/combo sau bước chọn ghế khi đặt vé.",
            0.9,
            [
                $this->action('Đặt vé nhanh', 'fa-solid fa-bolt', 'quick-booking'),
                $this->action('Phim đang chiếu', 'fa-solid fa-film', 'now-showing'),
            ]
        );
    }

    private function ticketPriceInfo(): array
    {
        $priceText = 'Bạn cho mình biết tên phim, ngày chiếu và loại ghế để tra giá vé hiện tại trong hệ thống.';

        return $this->handled(
            'ticket_price',
            $priceText,
            0.86,
            [
                $this->action('Lịch hôm nay', 'fa-regular fa-calendar-check', 'showtimes-date'),
                $this->action('Đặt vé nhanh', 'fa-solid fa-bolt', 'quick-booking'),
            ]
        );
    }

    private function bookingGuide(bool $isLoggedIn): array
    {
        $loginHint = $isLoggedIn
            ? 'Bạn đã đăng nhập nên có thể đặt vé ngay trong chatbot hoặc ở trang chi tiết phim.'
            : 'Bạn cần đăng nhập trước khi tạo đơn và thanh toán.';

        return $this->handled(
            'booking_guide',
            "Cách đặt vé tại DTU Cinema:\n1. Chọn phim đang chiếu.\n2. Chọn ngày và suất chiếu còn nhận đặt vé.\n3. Chọn ghế trống trên sơ đồ ghế.\n4. Thêm bắp nước/combo nếu muốn.\n5. Kiểm tra đơn, tạo đơn và thanh toán trong thời gian giữ vé.\n\n{$loginHint}",
            0.92,
            [
                $isLoggedIn
                    ? $this->action('Đặt vé nhanh', 'fa-solid fa-bolt', 'quick-booking')
                    : $this->action('Đăng nhập', 'fa-solid fa-right-to-bracket', 'open-login'),
                $this->action('Phim đang chiếu', 'fa-solid fa-film', 'now-showing'),
            ]
        );
    }

    private function paymentGuide(): array
    {
        if (!config('services.sepay.checkout_enabled')) {
            return $this->handled(
                'payment_guide',
                'Thanh toán trực tuyến chưa được bật. Bạn có thể liên hệ rạp để được hỗ trợ.',
                0.9,
                [$this->action('Liên hệ rạp', 'fa-solid fa-phone', 'contact-support')]
            );
        }

        $bankName = config('services.sepay.bank_brand_name') ?: 'MBBank';
        $accountNumber = config('services.sepay.account_number') ?: '2626660666262';

        return $this->handled(
            'payment_guide',
            "Sau khi tạo đơn, hệ thống sẽ mở trang thanh toán với mã QR và nội dung chuyển khoản riêng cho đơn hàng. Bạn chuyển đúng số tiền, đúng nội dung để hệ thống tự đối soát.\n\nNgân hàng mặc định: {$bankName}\nSố tài khoản: {$accountNumber}\n\nNếu đơn chưa được xác nhận sau khi đã chuyển khoản, bạn nên giữ lại ảnh giao dịch và liên hệ rạp để được kiểm tra.",
            0.9,
            [
                $this->action('Đơn hàng của tôi', 'fa-solid fa-receipt', 'my-orders'),
                $this->action('Đặt vé nhanh', 'fa-solid fa-bolt', 'quick-booking'),
            ]
        );
    }

    private function cancelAndHoldPolicy(): array
    {
        $minutes = DonHang::PAYMENT_HOLD_MINUTES;

        return $this->handled(
            'cancel_hold_policy',
            "Đơn chưa thanh toán được giữ trong khoảng {$minutes} phút. Nếu quá hạn hoặc quá giờ chiếu, hệ thống sẽ hủy đơn chưa thanh toán và trả ghế về trạng thái trống.\n\nVới vé đã thanh toán, hệ thống hiện chưa tự đổi vé/hoàn tiền trong chatbot. Bạn nên liên hệ hotline rạp và cung cấp mã đơn để nhân viên kiểm tra.",
            0.9,
            [
                $this->action('Đơn hàng của tôi', 'fa-solid fa-receipt', 'my-orders'),
                $this->action('Liên hệ rạp', 'fa-solid fa-phone', 'contact-support'),
            ]
        );
    }

    private function voucherInfo(bool $isLoggedIn): array
    {
        $profileHint = $isLoggedIn
            ? 'Bạn có thể xem voucher hiện có trong trang hồ sơ và nhập mã ở bước đặt vé.'
            : 'Bạn cần đăng nhập để xem voucher cá nhân và áp mã khi đặt vé.';

        return $this->handled(
            'voucher_info',
            "Voucher được áp dụng ở bước đặt vé/thanh toán nếu mã còn hạn, đang hoạt động và đủ điều kiện đơn hàng. Một số voucher có thể dành riêng cho từng khách hàng hoặc sinh nhật/thành viên.\n\n{$profileHint}",
            0.88,
            [
                $isLoggedIn
                    ? $this->action('Đặt vé nhanh', 'fa-solid fa-bolt', 'quick-booking')
                    : $this->action('Đăng nhập', 'fa-solid fa-right-to-bracket', 'open-login'),
                $this->action('Phim đang chiếu', 'fa-solid fa-film', 'now-showing'),
            ]
        );
    }

    private function seatInfo(): array
    {
        return $this->handled(
            'seat_info',
            "Khi đặt vé, ghế trống, ghế đã chọn và ghế đã bán sẽ được hiển thị trực tiếp trên sơ đồ ghế.\n\nGhế thường là lựa chọn tiêu chuẩn. Ghế VIP thường có giá cao hơn và vị trí xem tốt hơn. Ghế đôi dành cho 2 người, thường chiếm không gian rộng hơn ghế thường. Giá cụ thể hiển thị ngay trên từng ghế trước khi bạn xác nhận đơn.",
            0.88,
            [
                $this->action('Đặt vé nhanh', 'fa-solid fa-bolt', 'quick-booking'),
                $this->action('Lịch hôm nay', 'fa-regular fa-calendar-check', 'showtimes-date'),
            ]
        );
    }

    private function humanSupportInfo(): array
    {
        return $this->handled(
            'human_support',
            "Nếu bạn cần nhân viên hỗ trợ trực tiếp, hãy gọi hotline 0905219948 hoặc gửi email ngocloigs@gmail.com. Với vấn đề đơn hàng, bạn nên chuẩn bị mã đơn, ảnh chuyển khoản và số điện thoại tài khoản để rạp kiểm tra nhanh.",
            0.9,
            [
                $this->action('Đơn hàng của tôi', 'fa-solid fa-receipt', 'my-orders'),
                $this->action('Liên hệ rạp', 'fa-solid fa-phone', 'contact-support'),
            ]
        );
    }

    private function troubleshootingInfo(bool $isLoggedIn): array
    {
        $accountHint = $isLoggedIn
            ? 'Bạn cũng có thể mở danh sách đơn hàng để kiểm tra trạng thái đơn mới nhất.'
            : 'Nếu vấn đề liên quan đơn hàng hoặc thanh toán, bạn cần đăng nhập lại tài khoản đã đặt vé để kiểm tra.';

        return $this->handled(
            'troubleshooting',
            "Mình sẽ khoanh vùng nhanh nhé:\n- Không đặt được vé: kiểm tra phim còn đang chiếu, suất chiếu chưa bắt đầu và ghế còn trống.\n- Đã chuyển khoản nhưng đơn chưa xác nhận: chờ hệ thống đối soát, kiểm tra đúng số tiền và đúng nội dung chuyển khoản.\n- Không đăng nhập được: thử chức năng quên mật khẩu hoặc kiểm tra lại email/số điện thoại.\n- Không nhận mail/vé: kiểm tra chi tiết đơn hàng trong tài khoản trước, sau đó liên hệ rạp nếu vẫn thiếu.\n\n{$accountHint}",
            0.86,
            [
                $this->action('Đơn hàng của tôi', 'fa-solid fa-receipt', 'my-orders'),
                $isLoggedIn
                    ? $this->action('Đặt vé nhanh', 'fa-solid fa-bolt', 'quick-booking')
                    : $this->action('Đăng nhập', 'fa-solid fa-right-to-bracket', 'open-login'),
                $this->action('Liên hệ rạp', 'fa-solid fa-phone', 'contact-support'),
            ]
        );
    }

    private function availabilityInfo(): array
    {
        return $this->handled(
            'availability_info',
            'Tình trạng còn vé/còn ghế thay đổi theo từng suất chiếu. Bạn hãy chọn phim và suất chiếu, hệ thống sẽ mở sơ đồ ghế: ghế trống có thể chọn, ghế đã bán sẽ bị khóa. Nếu một suất hết ghế, bạn có thể đổi sang giờ chiếu khác trong cùng ngày.',
            0.84,
            [
                $this->action('Lịch hôm nay', 'fa-regular fa-calendar-check', 'showtimes-date'),
                $this->action('Đặt vé nhanh', 'fa-solid fa-bolt', 'quick-booking'),
            ]
        );
    }

    private function showtimeInfo(): array
    {
        return $this->handled(
            'showtime_info',
            'Lịch chiếu thay đổi theo ngày. Bạn có thể xem lịch hôm nay trong chatbot, hoặc nhập rõ ngày như “lịch chiếu ngày mai”, “lịch chiếu 02/07” để lọc nhanh. Với suất tối/cuối tuần, hãy chọn ngày trước rồi xem các khung giờ còn nhận đặt vé.',
            0.86,
            [
                $this->action('Lịch hôm nay', 'fa-regular fa-calendar-check', 'showtimes-date'),
                $this->action('Phim đang chiếu', 'fa-solid fa-film', 'now-showing'),
            ]
        );
    }

    private function outsideFoodInfo(): array
    {
        return $this->handled(
            'outside_food_policy',
            'Mình chưa có chính sách chính thức về đồ ăn/nước uống mang từ ngoài vào trong dữ liệu hệ thống. Để chắc chắn trước khi đến rạp, bạn nên liên hệ hotline 0905219948. Trong luồng đặt vé, rạp có sẵn bắp nước/combo để bạn chọn thêm sau bước chọn ghế.',
            0.72,
            [
                $this->action('Liên hệ rạp', 'fa-solid fa-phone', 'contact-support'),
                $this->action('Đặt vé nhanh', 'fa-solid fa-bolt', 'quick-booking'),
            ]
        );
    }

    private function contactInfo(): array
    {
        return $this->handled(
            'contact_info',
            "Thông tin liên hệ DTU Cinema:\nĐịa chỉ: Xuân Diệm, Điện Bàn Bắc, Đà Nẵng\nHotline: 0905219948\nEmail: ngocloigs@gmail.com\n\nKhi cần hỗ trợ đơn hàng, bạn nên gửi kèm mã đơn để rạp kiểm tra nhanh hơn.",
            0.95,
            [$this->action('Đơn hàng của tôi', 'fa-solid fa-receipt', 'my-orders')]
        );
    }

    private function openingInfo(): array
    {
        return $this->handled(
            'opening_info',
            'Website DTU Cinema hỗ trợ xem phim và đặt vé trực tuyến 24/7. Giờ chiếu thực tế phụ thuộc lịch chiếu từng ngày; bạn có thể xem mục lịch chiếu hôm nay hoặc chọn ngày cụ thể trong chatbot.',
            0.84,
            [
                $this->action('Lịch hôm nay', 'fa-regular fa-calendar-check', 'showtimes-date'),
                $this->action('Phim đang chiếu', 'fa-solid fa-film', 'now-showing'),
            ]
        );
    }

    private function accountGuide(bool $isLoggedIn): array
    {
        if ($isLoggedIn) {
            return $this->handled(
                'account_guide',
                'Bạn đã đăng nhập. Bạn có thể vào hồ sơ để cập nhật thông tin cá nhân, đổi mật khẩu, xem đơn hàng và voucher hiện có.',
                0.85,
                [
                    $this->action('Đơn hàng của tôi', 'fa-solid fa-receipt', 'my-orders'),
                    $this->action('Đặt vé nhanh', 'fa-solid fa-bolt', 'quick-booking'),
                ]
            );
        }

        return $this->handled(
            'account_guide',
            'Bạn có thể đăng ký tài khoản mới, đăng nhập tài khoản đã có hoặc dùng chức năng quên mật khẩu nếu không nhớ mật khẩu. Sau khi đăng nhập, hệ thống mới cho tạo đơn đặt vé, xem đơn hàng và áp voucher cá nhân.',
            0.86,
            [$this->action('Đăng nhập', 'fa-solid fa-right-to-bracket', 'open-login')]
        );
    }

    private function reviewGuide(): array
    {
        return $this->handled(
            'review_guide',
            'Bạn có thể xem bình luận và đánh giá trong trang chi tiết phim. Nếu đã đăng nhập, bạn có thể gửi bình luận hoặc đánh giá sao cho phim tùy theo chức năng đang mở trên trang chi tiết.',
            0.82,
            [
                $this->action('Tìm phim', 'fa-solid fa-magnifying-glass', 'search-prompt'),
                $this->action('Phim đang chiếu', 'fa-solid fa-film', 'now-showing'),
            ]
        );
    }

    private function ageSuitabilityInfo(): array
    {
        return $this->handled(
            'age_suitability',
            'Độ phù hợp của phim phụ thuộc nội dung, thể loại và quy định kiểm duyệt từng phim. Bạn nên mở chi tiết phim để xem mô tả, thể loại, trailer và cân nhắc trước khi đặt vé cho trẻ em hoặc gia đình.',
            0.78,
            [
                $this->action('Tìm phim', 'fa-solid fa-magnifying-glass', 'search-prompt'),
                $this->action('Phim đang chiếu', 'fa-solid fa-film', 'now-showing'),
            ]
        );
    }

    private function movieRecommendation(string $normalized): array
    {
        $status = $this->matchesAny($normalized, ['sap chieu', 'sap ra mat'])
            ? Phim::SAP_CHIEU
            : Phim::DANG_CHIEU;

        try {
            $query = Phim::where('tinh_trang', $status);
            $genreTerms = $this->genreTerms($normalized);

            if (!empty($genreTerms)) {
                $query->where(function ($builder) use ($genreTerms) {
                    foreach ($genreTerms as $term) {
                        $builder->orWhere('the_loai', 'like', '%' . $term . '%')
                            ->orWhere('noi_dung', 'like', '%' . $term . '%');
                    }
                });
            }

            if ($this->matchesAny($normalized, ['tre em', 'gia dinh', 'cho be'])) {
                $query->where(function ($builder) {
                    $builder->where('the_loai', 'not like', '%kinh dị%')
                        ->where('the_loai', 'not like', '%18%')
                        ->where('noi_dung', 'not like', '%bạo lực%');
                });
            }

            if ($this->matchesAny($normalized, ['phim ngan', 'duoi 2 tieng', 'duoi 120 phut'])) {
                $query->where('thoi_luong', '<=', 120);
            }

            $movies = $query
                ->orderByDesc('ngay_phat_hanh')
                ->limit(5)
                ->get();

            if ($movies->isEmpty() && !empty($genreTerms)) {
                $movies = Phim::where('tinh_trang', $status)
                    ->orderByDesc('ngay_phat_hanh')
                    ->limit(5)
                    ->get();
            }
        } catch (\Throwable $exception) {
            return $this->handled(
                'movie_recommendation',
                'Mình chưa đọc được dữ liệu phim mới nhất. Bạn có thể thử lại sau hoặc mở danh sách phim đang chiếu để xem trực tiếp.',
                0.65,
                [
                    $this->action('Phim đang chiếu', 'fa-solid fa-film', 'now-showing'),
                    $this->action('Phim sắp chiếu', 'fa-solid fa-calendar-days', 'upcoming'),
                ]
            );
        }

        if ($movies->isEmpty()) {
            return $this->handled(
                'movie_recommendation',
                'Mình chưa tìm thấy phim phù hợp với tiêu chí này trong dữ liệu hiện tại. Bạn có thể thử hỏi theo thể loại như hành động, hài, hoạt hình, kinh dị hoặc xem danh sách phim đang chiếu.',
                0.72,
                [
                    $this->action('Phim đang chiếu', 'fa-solid fa-film', 'now-showing'),
                    $this->action('Phim sắp chiếu', 'fa-solid fa-calendar-days', 'upcoming'),
                ]
            );
        }

        $label = $status === Phim::SAP_CHIEU ? 'sắp chiếu' : 'đang chiếu';

        return $this->handled(
            'movie_recommendation',
            'Mình gợi ý một vài phim ' . $label . ' phù hợp với câu hỏi của bạn:',
            0.84,
            [],
            'movie-list',
            [
                'movies' => $movies->values()->all(),
                'mode' => 'browse',
            ]
        );
    }

    private function wantsMovieRecommendation(string $normalized): bool
    {
        $hasMovieContext = str_contains($normalized, 'phim')
            || $this->matchesAny($normalized, ['co gi hay', 'hom nay co gi', 'nen xem gi', 'di xem gi', 'date', 'nguoi yeu']);

        if (!$hasMovieContext) {
            return false;
        }

        return $this->matchesAny($normalized, [
            'goi y',
            'nen xem',
            'phim nao',
            'phim gi',
            'phu hop',
            'tre em',
            'gia dinh',
            'hanh dong',
            'kinh di',
            'hai',
            'tinh cam',
            'hoat hinh',
            'hot',
            'hay',
            'moi',
            'dang xem',
            'cap doi',
            'nguoi yeu',
            'date',
            'duoi 2 tieng',
            'phim ngan',
            'co gi hay',
            'hom nay co gi',
            'nen xem gi',
            'di xem gi',
        ]);
    }

    private function genreTerms(string $normalized): array
    {
        $map = [
            'hanh dong' => 'hành động',
            'kinh di' => 'kinh dị',
            'hai' => 'hài',
            'tinh cam' => 'tình cảm',
            'hoat hinh' => 'hoạt hình',
            'gia dinh' => 'gia đình',
            'phieu luu' => 'phiêu lưu',
            'vien tuong' => 'viễn tưởng',
            'tam ly' => 'tâm lý',
            'cap doi' => 'tình cảm',
            'nguoi yeu' => 'tình cảm',
            'date' => 'tình cảm',
        ];

        $terms = [];
        foreach ($map as $keyword => $term) {
            if (str_contains($normalized, $keyword)) {
                $terms[] = $term;
            }
        }

        return array_values(array_unique($terms));
    }

    private function isShortGreeting(string $normalized): bool
    {
        if (strlen($normalized) > 32) {
            return false;
        }

        return (bool) preg_match('/^(xin chao|chao|hello|hi|chao bot|alo|hey)( ban| bot| nhe)?$/', $normalized);
    }

    private function matchesAny(string $normalized, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (str_contains($normalized, $this->normalize($keyword))) {
                return true;
            }
        }

        return false;
    }

    private function looksLikeSupportQuestion(string $normalized): bool
    {
        if (strlen($normalized) < 12) {
            return false;
        }

        return $this->matchesAny($normalized, [
            'khong',
            'duoc khong',
            'co khong',
            'tai sao',
            'vi sao',
            'the nao',
            'nhu nao',
            'bao lau',
            'may gio',
            'o dau',
            'can gi',
            'lam gi',
            'giup',
            'ho tro',
        ]);
    }

    private function clarifySupport(bool $isLoggedIn): array
    {
        return $this->handled(
            'clarify_support',
            'Mình chưa chắc 100% ý bạn muốn hỏi mục nào, nhưng mình có thể hỗ trợ nhanh các nhóm: lịch chiếu, đặt vé, thanh toán, đơn hàng, voucher, ghế ngồi, bắp nước/combo và liên hệ rạp. Bạn có thể hỏi cụ thể hơn, ví dụ “thanh toán QR thế nào”, “giữ vé bao lâu”, “còn ghế không”, hoặc chọn một nút bên dưới.',
            0.55,
            [
                $this->action('Lịch hôm nay', 'fa-regular fa-calendar-check', 'showtimes-date'),
                $isLoggedIn
                    ? $this->action('Đơn hàng của tôi', 'fa-solid fa-receipt', 'my-orders')
                    : $this->action('Đăng nhập', 'fa-solid fa-right-to-bracket', 'open-login'),
                $this->action('Liên hệ rạp', 'fa-solid fa-phone', 'contact-support'),
            ]
        );
    }

    private function handled(
        string $intent,
        string $reply,
        float $confidence,
        array $actions = [],
        ?string $type = null,
        array $data = []
    ): array {
        return [
            'status' => true,
            'handled' => true,
            'intent' => $intent,
            'confidence' => $confidence,
            'reply' => $reply,
            'type' => $type,
            'data' => $data,
            'actions' => $actions,
        ];
    }

    private function unhandled(): array
    {
        return [
            'status' => true,
            'handled' => false,
            'intent' => 'unknown',
            'confidence' => 0,
            'reply' => '',
            'type' => null,
            'data' => [],
            'actions' => [],
        ];
    }

    private function action(string $label, string $icon, string $action): array
    {
        return compact('label', 'icon', 'action');
    }

    private function formatCurrency($value): string
    {
        return number_format((float) $value, 0, ',', '.') . 'đ';
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower($value, 'UTF-8');
        $value = strtr($value, [
            'à' => 'a', 'á' => 'a', 'ạ' => 'a', 'ả' => 'a', 'ã' => 'a',
            'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ậ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a',
            'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ặ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a',
            'è' => 'e', 'é' => 'e', 'ẹ' => 'e', 'ẻ' => 'e', 'ẽ' => 'e',
            'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ệ' => 'e', 'ể' => 'e', 'ễ' => 'e',
            'ì' => 'i', 'í' => 'i', 'ị' => 'i', 'ỉ' => 'i', 'ĩ' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ọ' => 'o', 'ỏ' => 'o', 'õ' => 'o',
            'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ộ' => 'o', 'ổ' => 'o', 'ỗ' => 'o',
            'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ợ' => 'o', 'ở' => 'o', 'ỡ' => 'o',
            'ù' => 'u', 'ú' => 'u', 'ụ' => 'u', 'ủ' => 'u', 'ũ' => 'u',
            'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ự' => 'u', 'ử' => 'u', 'ữ' => 'u',
            'ỳ' => 'y', 'ý' => 'y', 'ỵ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y',
            'đ' => 'd',
        ]);

        $value = preg_replace('/[^a-z0-9\s\/:-]/u', ' ', $value) ?? $value;

        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }
}
