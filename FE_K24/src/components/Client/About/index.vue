<template>
    <section class="bg-dark text-white py-5">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold text-light">Về DTUCinema</h1>
                    <p class="lead mb-4">Tìm phim, chọn suất chiếu và đặt vé trực tuyến trong cùng một hệ thống.</p>
                    <router-link to="/client/phim/dang-chieu" class="btn btn-danger btn-lg">
                        Khám phá phim đang chiếu
                    </router-link>
                </div>
                <div class="col-md-4 text-center">
                    <img src="/logo.png" alt="DTUCinema" class="img-fluid about-logo">
                </div>
            </div>
        </div>
    </section>

    <main>
        <section class="py-5">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-9 text-center">
                        <h2 class="fw-bold mb-3">Chủ động lên lịch xem phim</h2>
                        <p class="mb-0">DTUCinema cung cấp thông tin phim, lịch chiếu và tình trạng ghế để bạn lựa chọn.
                            Sau khi đăng nhập, bạn có thể đặt vé, chọn dịch vụ đi kèm và theo dõi đơn hàng của mình.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="bg-light py-5">
            <div class="container">
                <h2 class="fw-bold text-center mb-4">Các tiện ích trên hệ thống</h2>
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="text-center p-4 bg-white rounded shadow-sm h-100">
                            <i class="fa-solid fa-film text-danger fs-1 mb-3" aria-hidden="true"></i>
                            <h3 class="h4">Phim và lịch chiếu</h3>
                            <p class="mb-0">Xem nội dung, trailer và lịch chiếu của phim; chọn ngày và suất phù hợp.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center p-4 bg-white rounded shadow-sm h-100">
                            <i class="fa-solid fa-ticket text-danger fs-1 mb-3" aria-hidden="true"></i>
                            <h3 class="h4">Đặt vé và chọn dịch vụ</h3>
                            <p class="mb-0">Chọn ghế còn trống, thêm combo bắp nước và sử dụng voucher đủ điều kiện trước khi thanh toán.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center p-4 bg-white rounded shadow-sm h-100">
                            <i class="fa-solid fa-receipt text-danger fs-1 mb-3" aria-hidden="true"></i>
                            <h3 class="h4">Theo dõi đơn hàng</h3>
                            <p class="mb-0">Kiểm tra vé đã đặt, trạng thái thanh toán và lịch sử đơn hàng trong tài khoản cá nhân.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-5">
            <div class="container">
                <div class="row g-5">
                    <div class="col-lg-7">
                        <h2 class="fw-bold mb-4">Đặt vé trên DTUCinema</h2>
                        <ol class="ps-4 mb-0">
                            <li class="mb-3">Chọn phim và xem lịch chiếu theo ngày.</li>
                            <li class="mb-3">Đăng nhập, chọn suất chiếu và ghế còn trống.</li>
                            <li class="mb-3">Thêm dịch vụ, kiểm tra tổng tiền và xác nhận đặt vé.</li>
                            <li>Thanh toán theo hướng dẫn và kiểm tra trạng thái đơn hàng.</li>
                        </ol>
                    </div>
                    <div class="col-lg-5">
                        <div class="border rounded p-4 h-100">
                            <i class="fa-solid fa-comments text-danger fs-2 mb-3" aria-hidden="true"></i>
                            <h2 class="h4 fw-bold">Tra cứu cùng chatbot</h2>
                            <p>Mở khung hỗ trợ ở góc màn hình để hỏi về phim, lịch chiếu và giá vé. Bạn có thể hỏi tiếp dựa trên lựa chọn vừa trao đổi.</p>
                            <p class="mb-0">Thông tin suất chiếu và ghế được lấy từ hệ thống. Hãy kiểm tra lựa chọn và tổng tiền trước khi xác nhận đặt vé.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</template>

<style scoped>
.about-logo {
    max-width: 220px;
}
</style>
