<template>
    <section id="carouselExample" class="carousel slide cinema-hero-carousel" data-bs-ride="carousel">
        <div class="carousel-inner" v-if="list_slide.length">
            <template v-for="(value, index) in list_slide" :key="index">
                <div class="carousel-item" :class="{ active: index === 0 }">
                    <img :src="value.hinh_anh" class="d-block w-100" :alt="value.tieu_de || 'DTUCinema banner'">
                    <div class="cinema-hero-caption">
                        <p>Khám phá lịch chiếu mới nhất, chọn ghế yêu thích và tận hưởng trải nghiệm rạp chiếu hiện đại.</p>
                        <div class="cinema-hero-actions">
                            <router-link to="/client/phim/dang-chieu" class="btn btn-warning btn-lg">
                                <i class="fa-solid fa-ticket me-2"></i>Đặt vé ngay
                            </router-link>
                            <router-link to="/client/phim/sap-chieu" class="btn btn-outline-light btn-lg">
                                Phim sắp chiếu
                            </router-link>
                        </div>
                    </div>
                </div>
            </template>
        </div>
        <div class="carousel-inner" v-else>
            <div class="carousel-item active">
                <div class="cinema-hero-fallback"></div>
                <div class="cinema-hero-caption">
                    <span class="cinema-eyebrow"><i class="fa-solid fa-star"></i> Premium cinema</span>
                    <h1>Trải nghiệm điện ảnh đỉnh cao</h1>
                    <p>DTUCinema giúp bạn đặt vé, chọn ghế, mua combo và quản lý vé chỉ trong vài thao tác.</p>
                    <div class="cinema-hero-actions">
                        <router-link to="/client/phim/dang-chieu" class="btn btn-warning btn-lg">
                            <i class="fa-solid fa-ticket me-2"></i>Đặt vé ngay
                        </router-link>
                        <router-link to="/client/bai-viet" class="btn btn-outline-light btn-lg">
                            Tin điện ảnh
                        </router-link>
                    </div>
                </div>
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#carouselExample" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#carouselExample" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
        </button>
    </section>

    <main class="container cinema-home-page">
        <section class="cinema-section pb-4">
            <div class="cinema-section-title">
                <div>
                    <span class="cinema-eyebrow text-dark bg-white"><i class="fa-solid fa-wand-magic-sparkles"></i> Dịch vụ</span>
                    <h2 class="mt-3">DỊCH VỤ TẠI <span class="cinema-gradient-text">DTUCinema</span></h2>
                    <p>Gọn hơn, nhanh hơn và đúng chất trải nghiệm rạp chiếu thế hệ mới.</p>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-6 col-md-6 col-xl-3">
                    <div class="cinema-service-card">
                        <div class="cinema-service-icon"><i class="fa fa-ticket"></i></div>
                        <h5 class="fw-bold">Đặt vé nhanh</h5>
                        <p class="mb-0">Chọn ghế trực tuyến, giữ vé tức thì và giảm thời gian xếp hàng.</p>
                    </div>
                </div>
                <div class="col-6 col-md-6 col-xl-3">
                    <div class="cinema-service-card">
                        <div class="cinema-service-icon"><i class="fa fa-film"></i></div>
                        <h5 class="fw-bold">Kho phim đa dạng</h5>
                        <p class="mb-0">Bom tấn, phim Việt, hoạt hình và nhiều thể loại cập nhật liên tục.</p>
                    </div>
                </div>
                <div class="col-6 col-md-6 col-xl-3">
                    <div class="cinema-service-card">
                        <div class="cinema-service-icon"><i class="fa fa-clock"></i></div>
                        <h5 class="fw-bold">Lịch chiếu linh hoạt</h5>
                        <p class="mb-0">Nhiều khung giờ trong ngày, dễ chọn suất phù hợp lịch cá nhân.</p>
                    </div>
                </div>
                <div class="col-6 col-md-6 col-xl-3">
                    <div class="cinema-service-card">
                        <div class="cinema-service-icon"><i class="fa fa-burger"></i></div>
                        <h5 class="fw-bold">Combo ưu đãi</h5>
                        <p class="mb-0">Bắp nước, voucher và ưu đãi riêng cho thành viên thân thiết.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="cinema-section pt-4">
            <div class="cinema-section-title">
                <div>
                    <span class="cinema-eyebrow text-dark bg-white"><i class="fa-solid fa-fire"></i> Hot tickets</span>
                    <h2 class="mt-3">PHIM ĐANG CHIẾU</h2>
                </div>
                <router-link to="/client/phim/dang-chieu" class="btn btn-outline-danger">Xem thêm phim</router-link>
            </div>
            <div class="row g-4">
                <template v-for="(value, index) in nowShowingMovies" :key="index">
                    <div class="col-6 col-md-6 col-lg-3">
                        <MovieCard
                            :movie="value"
                            primary-label="Đặt vé"
                            primary-icon-class="fa-solid fa-ticket me-2"
                            primary-button-class="btn-warning"
                        />
                    </div>
                </template>
            </div>
        </section>

        <section class="cinema-section pt-0">
            <div class="cinema-about-panel">
                <div class="row align-items-center g-5">
                    <div class="col-lg-7">
                        <span class="cinema-eyebrow"><i class="fa-solid fa-clapperboard"></i> Về chúng tôi</span>
                        <h2 class="display-5 fw-bold mt-3 mb-3 cinema-about-title">Mua vé xem phim online trên DTUCinema</h2>
                        <p class="fs-5 mb-4">Trải nghiệm mua vé trực tuyến dễ dàng, nhiều ưu đãi hấp dẫn và kết nối với hệ thống rạp hiện đại.</p>
                        <div class="row g-3">
                            <div class="col-sm-6" v-for="item in aboutPoints" :key="item">
                                <div class="d-flex align-items-start gap-3">
                                    <i class="fa fa-check-circle text-warning mt-1"></i>
                                    <span>{{ item }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5 text-center">
                        <img src="../../../assets/img/faq.svg" alt="Đặt vé online" class="img-fluid">
                    </div>
                </div>
            </div>
        </section>

        <section class="cinema-section pt-0">
            <div class="cinema-section-title">
                <div>
                    <span class="cinema-eyebrow text-dark bg-white"><i class="fa-solid fa-calendar-days"></i> Coming soon</span>
                    <h2 class="mt-3">PHIM SẮP CHIẾU</h2>
                </div>
                <router-link to="/client/phim/sap-chieu" class="btn btn-outline-danger">Xem tất cả</router-link>
            </div>
            <div class="row g-4">
                <template v-for="(value, index) in upcomingMovies" :key="index">
                    <div class="col-6 col-md-6 col-xl-3">
                        <MovieCard
                            :movie="value"
                            :badge-text="value.ngay_phat_hanh"
                            primary-label="Chi tiết"
                            primary-icon-class="fa-solid fa-circle-info me-2"
                            primary-button-class="btn-outline-light"
                        />
                    </div>
                </template>
            </div>
        </section>

        <section class="cinema-section pt-0">
            <div class="cinema-section-title">
                <div>
                    <span class="cinema-eyebrow text-dark bg-white"><i class="fa-solid fa-newspaper"></i> Blog</span>
                    <h2 class="mt-3">BÀI VIẾT MỚI</h2>
                </div>
                <router-link to="/client/bai-viet" class="btn btn-outline-danger">Xem bài viết</router-link>
            </div>
            <div class="row g-4">
                <template v-for="(value, index) in list_bv.slice(0, 6)" :key="index">
                    <div class="col-md-6 col-lg-4">
                        <router-link :to="`/client/chi-tiet-bai-viet/${value.id}`" class="text-decoration-none">
                            <article class="card h-100 cinema-news-card">
                                <img :src="value.hinh_anh" class="card-img-top" :alt="value.tieu_de">
                                <div class="card-body">
                                    <span class="badge bg-danger mb-2">Tin điện ảnh</span>
                                    <h5 class="card-title text-truncate">{{ value.tieu_de }}</h5>
                                    <p class="card-text text-muted">{{ value.mo_ta_ngan }}</p>
                                </div>
                            </article>
                        </router-link>
                    </div>
                </template>
            </div>
        </section>

    </main>
</template>

<script>
import axios from 'axios'
import apiUrl from '../../../utils/api'
import MovieCard from '../shared/MovieCard.vue'
export default {
    components: {
        MovieCard,
    },
    data() {
        return {
            list_phim: [],
            list_bv: [],
            list_slide: [],
            aboutPoints: [
                'Mua vé online, trải nghiệm phim hay',
                'Đặt vé an toàn, tiện lợi trong vài bước',
                'Tự do chọn chỗ ngồi và combo bắp nước',
                'Lưu lịch sử đặt vé, quản lý vé dễ dàng',
            ],
        }
    },
    computed: {
        nowShowingMovies() {
            return this.list_phim.filter(x => x.tinh_trang === 2).slice(0, 4);
        },
        upcomingMovies() {
            return this.list_phim.filter(x => x.tinh_trang === 1).slice(0, 4);
        },
    },
    mounted() {
        this.loadData();
    },
    methods: {
        loadData() {
            axios
                .get(apiUrl('client/trang-chu/get-data'))
                .then((res) => {
                    this.list_phim = res.data.data_phim || [];
                    this.list_bv = res.data.data_bv || [];
                    this.list_slide = res.data.data_slide || [];
                })
        }
    }
}
</script>

<style></style>
