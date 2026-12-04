<template>
    <footer class="cinema-footer text-white">
        <div class="container py-5">
            <div class="row g-4 align-items-start">
                <div class="col-lg-6">
                    <router-link to="/" class="cinema-brand mb-3 text-decoration-none">
                        <span class="cinema-brand-mark"><i class="fa-solid fa-clapperboard"></i></span>
                        <span class="cinema-brand-text"><span>DTU</span>Cinema</span>
                    </router-link>
                    <p class="mt-3 mb-4">
                        Nền tảng đặt vé xem phim trực tuyến với giao diện hiện đại, chọn ghế nhanh và quản lý lịch sử vé tiện lợi.
                    </p>
                    <div class="d-flex gap-2 flex-wrap">
                        <a class="btn btn-outline-light btn-floating" href="https://www.facebook.com/ngoc.loi.s" role="button" target="_blank" rel="noreferrer">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a class="btn btn-outline-light btn-floating" href="https://www.instagram.com/lowsbi56_2" role="button" target="_blank" rel="noreferrer">
                            <i class="fab fa-instagram"></i>
                        </a>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="row g-4">
                        <div class="col-sm-6">
                            <h6 class="fw-bold mb-3 text-light">Điều hướng</h6>
                            <ul class="list-unstyled">
                                <li class="mb-2"><router-link to="/">Trang chủ</router-link></li>
                                <li class="mb-2"><router-link to="/client/phim/dang-chieu">Phim đang chiếu</router-link></li>
                                <li class="mb-2"><router-link to="/client/phim/sap-chieu">Phim sắp chiếu</router-link></li>
                                <li><router-link to="/client/bai-viet">Bài viết</router-link></li>
                            </ul>
                        </div>
                        <div class="col-sm-6">
                            <h6 class="fw-bold mb-3 text-light">Liên hệ</h6>
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fa-solid fa-location-dot me-2 text-warning"></i>Xuân Diệm, Điện Bàn Bắc, Đà Nẵng</li>
                                <li class="mb-2"><i class="fa-solid fa-phone me-2 text-warning"></i>0905219948</li>
                                <li><i class="fa-solid fa-envelope me-2 text-warning"></i>ngocloigs@gmail.com</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center py-3 border-top border-light border-opacity-10">
            © 2026 DTUCinema. All rights reserved.
        </div>
    </footer>
</template>

<script>
export default {};
</script>
