<template>
    <!-- Trailer Section -->
    <div class="">
        <div class="ratio ratio-16x9 shadow-lg overflow-hidden cinema-trailer-frame">
            <iframe :src="chi_tiet_phim.trailer" title="YouTube video player" allowfullscreen></iframe>
        </div>
    </div>

    <!-- Movie Details Container -->
    <div class="container py-5">
        <div class="row g-4">
            <!-- Poster Section -->
            <div class="col-md-4">
                <img :src="chi_tiet_phim.hinh_anh" alt="Movie Poster" class="movie-poster-vertical movie-poster-detail shadow-lg mb-4">
                <div class="d-grid gap-3">
                    <button
                        class="btn btn-warning py-3 fw-bold cinema-ticket-button"
                        :class="{ 'is-disabled': !canBuyTicket }"
                        :disabled="!canBuyTicket"
                        :data-bs-toggle="canBuyTicket ? 'modal' : null"
                        :data-bs-target="canBuyTicket ? '#buyTicketModal' : null"
                    >
                        <i class="fa-solid fa-ticket"></i>
                        {{ canBuyTicket ? 'Mua Vé' : 'Chưa mở đặt vé' }}
                    </button>
                </div>
            </div>

            <!-- Movie Information Section -->
            <div class="col-md-8">
                <div class="mb-4">
                    <h1 class="fw-bold text-dark mb-3">{{ chi_tiet_phim.ten_phim || 'Thông tin phim' }}</h1>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span v-for="(value, index) in chi_tiet_phim.the_loai?.split(',') || []" :key="index"
                            class="badge bg-primary rounded-pill px-3 py-2">
                            {{ value || 'N/A' }}
                        </span>
                    </div>
                </div>

                <div class="row g-3">
                    <!-- Detailed Information -->
                    <div class="col-lg-6">
                        <h4 class="fw-bold mb-3 border-bottom pb-2">Thông tin chi tiết</h4>
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-2 border-bottom pb-2">
                                    <span class="fw-bold text-dark">Đạo diễn:</span>
                                    <span>{{ chi_tiet_phim.dao_dien || 'N/A' }}</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2 border-bottom pb-2">
                                    <span class="fw-bold text-dark">Quốc gia:</span>
                                    <span>{{ chi_tiet_phim.quoc_gia || 'N/A' }}</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2 border-bottom pb-2">
                                    <span class="fw-bold text-dark">Ngày phát hành:</span>
                                    <span>{{ chi_tiet_phim.ngay_phat_hanh || 'N/A' }}</span>
                                </div>
                                <div class="d-flex justify-content-between mb-2 border-bottom pb-2">
                                    <span class="fw-bold text-dark">Ngôn ngữ:</span>
                                    <span>{{ chi_tiet_phim.ngon_ngu || 'N/A' }}</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="fw-bold text-dark">Thời lượng:</span>
                                    <span>{{ chi_tiet_phim.thoi_luong ? chi_tiet_phim.thoi_luong + ' phút' : 'N/A'
                                        }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cast and Producer -->
                    <div class="col-lg-6">
                        <h4 class="fw-bold mb-3 border-bottom pb-2">Diễn viên chính</h4>
                        <div class="card shadow-sm mb-4">
                            <div class="card-body">
                                <p class="mb-0">{{ chi_tiet_phim.dien_vien || 'N/A' }}</p>
                            </div>
                        </div>
                        <h4 class="fw-bold mb-3 border-bottom pb-2">Nhà sản xuất</h4>
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <p class="mb-0">{{ chi_tiet_phim.nha_san_xuat || 'N/A' }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Synopsis -->
                <div class="mt-4">
                    <h4 class="fw-bold mb-3 border-bottom pb-2">Nội dung phim</h4>
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <p class="fs-7 lh-base text-dark text-justify">
                                {{ chi_tiet_phim.noi_dung || 'Không có mô tả.' }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mt-5">
            <div class="col-lg-8">
                <div class="bg-white rounded shadow-sm p-4 h-100">
                    <h5 class="fs-5 fw-bold mb-4 border-bottom pb-2">Bình Luận</h5>
                    <div class="mb-4">
                        <div class="row g-3 align-items-center">
                            <div class="col-auto">
                                <img src="https://i.pravatar.cc/48?img=1" alt="User Avatar" class="rounded-circle"
                                    width="45" height="45">
                            </div>
                            <div class="col">
                                <textarea id="noidung" v-model="noi_dung_binh_luan" class="form-control" rows="1"
                                    placeholder="Viết bình luận của bạn..." required></textarea>
                            </div>
                            <div class="col-auto">
                                <button @click="binhLuan()"
                                    class="btn btn-danger px-4 py-2 btn-sm fw-semibold">Gửi</button>
                            </div>
                        </div>
                    </div>
                    <div class="border-top pt-4">
                        <template v-for="(value, index) in list_binh_luan" :key="index">
                            <div class="mb-3 mt-2 bg-secondary bg-opacity-10 border border-secondary rounded-3 p-3">
                                <div class="d-flex align-items-start gap-3">
                                    <img :src="value.avatar" alt="User Avatar" class="rounded-circle" width="45"
                                        height="45">
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="fw-bold mb-0">{{ value.ho_va_ten }}</h6>
                                            <small class="text-muted">{{ formatDate(value.created_at) }}</small>
                                        </div>
                                        <p class="mb-0 text-secondary">
                                            {{ value.noi_dung }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="bg-white rounded shadow-sm p-4 h-100">
                    <h5 class="fs-5 fw-bold mb-4 border-bottom pb-2">Đánh Giá Phim</h5>
                    <div class="row g-4">
                        <div class="col-12">
                            <div class="d-flex align-items-center gap-3">
                                <div class="text-center">
                                    <button type="button" class="rating-average-button" @click="toggleAllReviews">
                                        <h3 class="fw-bold text-success mb-0">{{ averageRating }}</h3>
                                    </button>
                                    <p class="text-muted small mb-0">/5 (DTUCinema)</p>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-success" role="progressbar"
                                            :style="{ width: ratingPercent + '%' }" :aria-valuenow="ratingPercent"
                                            aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <p class="text-muted small mt-1">Dựa trên {{ ratingSummary.count }} đánh giá</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <select v-model.number="selectedRating" class="form-select" aria-label="Rating select">
                                    <option value="">Chọn điểm số</option>
                                    <option value="1">1</option>
                                    <option value="2">2</option>
                                    <option value="3">3</option>
                                    <option value="4">4</option>
                                    <option value="5">5</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <textarea v-model="noi_dung_danh_gia" class="form-control" rows="3"
                                    placeholder="Viết đánh giá của bạn..."></textarea>
                            </div>
                        </div>
                        <div class="mt-3 text-end">
                            <button type="button" @click="guiDanhGia"
                                class="btn btn-success px-4 py-2 fw-semibold">Gửi đánh
                                giá</button>
                        </div>
                    </div>
                    <div class="rating-review-list mt-4 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                            <h6 class="fw-bold mb-0">Đánh giá từ khán giả</h6>
                            <button v-if="list_danh_gia.length > 3" type="button"
                                class="btn btn-sm btn-outline-primary" @click="toggleAllReviews">
                                {{ showAllReviews ? 'Thu gọn' : 'Xem tất cả' }}
                            </button>
                        </div>
                        <div v-if="list_danh_gia.length === 0" class="text-muted small">
                            Chưa có đánh giá nào cho phim này.
                        </div>
                        <template v-else>
                            <div v-for="review in displayedReviews" :key="review.id"
                                class="rating-review-item rounded-3 p-3 mb-3">
                                <div class="d-flex align-items-start gap-3">
                                    <img :src="review.avatar || 'https://i.pravatar.cc/48?img=12'" alt="User Avatar"
                                        class="rounded-circle rating-review-avatar">
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <h6 class="fw-bold mb-1">{{ review.ho_va_ten }}</h6>
                                            <small class="text-muted text-nowrap">{{ formatDate(review.created_at) }}</small>
                                        </div>
                                        <div class="rating-stars mb-2">{{ renderStars(review.so_sao) }}</div>
                                        <p class="mb-0 text-secondary">{{ review.noi_dung }}</p>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Other Movies Section -->
        <div class="bg-white rounded shadow-sm p-3 p-md-4 mt-3">
            <h4>Các phim đang chiếu khác</h4>
            <div class="row">
                <template v-for="(value, index) in list_phim_khac" :key="index">
                    <div class="col-6 col-md-4 col-xl-3 rounded mb-3 cinema-catalog-col">
                        <div class="rounded position-relative cinema-catalog-card"
                            style="transition: transform 0.3s ease, box-shadow 0.3s ease; overflow: hidden; height: 100%;"
                            onmouseover="this.style.transform='translateY(-8px)'; this.style.boxShadow='0 8px 16px rgba(0,0,0,0.2)'; this.querySelector('.btn-overlay').style.opacity = '1'"
                            onmouseout="this.style.transform='none'; this.style.boxShadow='none'; this.querySelector('.btn-overlay').style.opacity = '0'">

                            <div class="card-img-top">
                                <img :src="value.hinh_anh" class="movie-poster-vertical" alt="">
                            </div>

                            <div class="btn-overlay text-center position-absolute w-100"
                                style="top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0; transition: opacity 0.3s ease;">
                                <a :href="`/chi-tiet-phim/${value.id}`">
                                    <button class="btn btn-warning p-2 " style="width: 170px;"><i
                                            class="fa-solid fa-ticket"></i>Mua
                                        vé</button>
                                </a>
                                <br>
                                <a :href="`/chi-tiet-phim/${value.id}`">
                                    <button class="btn btn-outline-light p-2 mt-2" style="width: 170px;"><i
                                            class="fa-solid fa-circle-play"></i>Trailer</button>
                                </a>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Modal Ticket (unchanged) -->
    <div class="modal fade" id="buyTicketModal" tabindex="-1" aria-labelledby="movieScheduleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered cinema-schedule-dialog">
            <div class="modal-content cinema-schedule-modal">
                <div class="modal-header border-bottom">
                    <h4 class="modal-title fs-3 fw-bold" id="movieScheduleModalLabel">
                        Lịch chiếu: {{ chi_tiet_phim.ten_phim || 'Thông tin phim' }}
                    </h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-4">
                        <h5 class="fw-semibold mb-3 text-dark">Chọn ngày xem</h5>
                        <div class="d-flex flex-wrap gap-2 overflow-auto pb-2">
                            <button v-for="(value, index) in ngayChieu" :key="index" type="button"
                                class="btn cinema-schedule-pill"
                                :class="{ 'is-selected': selectedDate === value.ngay_chieu }"
                                :aria-pressed="selectedDate === value.ngay_chieu"
                                @click="chonNgay(value.ngay_chieu)">
                                {{ formatDate(value.ngay_chieu) }}
                            </button>
                        </div>
                    </div>
                    <div>
                        <h5 class="fw-semibold mb-3 text-dark">Suất chiếu</h5>
                        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
                            <div class="col" v-for="(value, index) in suatChieuTheoNgay" :key="index">
                                <button type="button" class="btn cinema-schedule-pill cinema-schedule-time w-100"
                                    :class="{ 'is-selected': selectedSuatChieuId === value.id }"
                                    :aria-pressed="selectedSuatChieuId === value.id"
                                    @click="chonSuatChieu(value.id)">
                                    {{ formatTime(value.thoi_gian_bat_dau) }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button v-if="canBuyTicket && selectedSuatChieuId" type="button" class="btn btn-primary" @click="goToDatVe">
                        Tiếp tục đặt vé
                    </button>
                    <button v-else type="button" class="btn btn-primary" disabled>Tiếp tục đặt vé</button>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import axios from 'axios';
import { hasClientSession } from '../../../utils/client-session';
import apiUrl from '../../../utils/api';
export default {
    props: ["id_phim"],
    data() {
        return {
            id_phim: this.$route.params.id_phim,
            chi_tiet_phim: {},
            suat_chieu_phim: [],
            selectedDate: false,
            selectedSuatChieuId: null,

            noi_dung_binh_luan: "",
            list_binh_luan: [],
            list_phim_khac: [],
            selectedRating: "",
            noi_dung_danh_gia: "",
            list_danh_gia: [],
            showAllReviews: false,
            ratingSummary: {
                average: 0,
                count: 0,
                percent: 0,
                distribution: [],
            },
        }
    },
    computed: {
        availableShowtimes() {
            return (this.suat_chieu_phim || [])
                .filter((item) => this.isUpcomingShowtime(item))
                .sort((a, b) => {
                    const left = `${a.ngay_chieu || ''} ${a.thoi_gian_bat_dau || ''}`;
                    const right = `${b.ngay_chieu || ''} ${b.thoi_gian_bat_dau || ''}`;
                    return left.localeCompare(right);
                });
        },
        visibleShowtimes() {
            if (this.availableShowtimes.length === 0) {
                return [];
            }

            const startDate = this.parseDateOnly(this.availableShowtimes[0].ngay_chieu);
            const endDate = new Date(startDate);
            endDate.setDate(startDate.getDate() + 6);

            return this.availableShowtimes.filter((item) => {
                const showDate = this.parseDateOnly(item.ngay_chieu);
                return showDate >= startDate && showDate <= endDate;
            });
        },
        ngayChieu() {
            if (this.visibleShowtimes.length === 0) {
                return [];
            }
            // Lấy danh sách ngày chiếu
            const allDates = this.visibleShowtimes.map(item => item.ngay_chieu);
            // Lọc bỏ trùng
            const uniqueDates = Array.from(new Set(allDates));
            // Trả về đúng định dạng
            return uniqueDates.map(date => ({ ngay_chieu: date }));
        },
        suatChieuTheoNgay() {
            return this.selectedDate ? this.visibleShowtimes.filter(item => item.ngay_chieu === this.selectedDate)
                : [];
        },
        isNowShowing() {
            return Number(this.chi_tiet_phim?.tinh_trang) === 2;
        },
        canBuyTicket() {
            return this.isNowShowing;
        },
        averageRating() {
            return Number(this.ratingSummary.average || 0).toFixed(1);
        },
        ratingPercent() {
            return Math.min(100, Math.max(0, Number(this.ratingSummary.percent || 0)));
        },
        displayedReviews() {
            return this.showAllReviews ? this.list_danh_gia : this.list_danh_gia.slice(0, 3);
        }
    },
    mounted() {
        this.loadChiTietPhim();
        this.dataBinhLuan();
        this.dataDanhGia();
    },
    watch: {
        '$route.params.id_phim'(value) {
            if (!value || value === this.id_phim) {
                return;
            }
            this.id_phim = value;
            this.selectedDate = false;
            this.selectedSuatChieuId = null;
            this.showAllReviews = false;
            this.loadChiTietPhim();
            this.dataBinhLuan();
            this.dataDanhGia();
        },
    },
    methods: {
        formatTime(time) {
            return time.slice(0, 5);
        },
        formatDate(date) {
            if (!date) {
                return "";
            }
            const d = new Date(date);
            return `${d.getDate()}/${d.getMonth() + 1}/${d.getFullYear()}`;
        },
        parseDateOnly(date) {
            const [year, month, day] = String(date || '').split('-').map(Number);
            return new Date(year, month - 1, day);
        },
        isUpcomingShowtime(item) {
            if (!item?.ngay_chieu || !item?.thoi_gian_bat_dau) {
                return false;
            }

            const startsAt = new Date(`${item.ngay_chieu}T${item.thoi_gian_bat_dau}`);
            return !Number.isNaN(startsAt.getTime()) && startsAt > new Date();
        },
        renderStars(score) {
            const safeScore = Math.min(5, Math.max(0, Math.round(Number(score) || 0)));
            return "★".repeat(safeScore) + "☆".repeat(5 - safeScore);
        },
        toggleAllReviews() {
            this.showAllReviews = !this.showAllReviews;
        },
        chonNgay(ngay) {
            this.selectedDate = ngay;
            const suatTrongNgay = this.visibleShowtimes.filter((item) => item.ngay_chieu === ngay);
            if (!suatTrongNgay.some((item) => item.id === this.selectedSuatChieuId)) {
                this.selectedSuatChieuId = null;
            }
        },
        chonSuatChieu(id) {
            this.selectedSuatChieuId = id;
        },
        hasClientToken() {
            return hasClientSession();
        },
        closeBuyTicketModal() {
            const modalEl = document.getElementById('buyTicketModal');
            try {
                const bootstrapNs = window.bootstrap || window['bootstrap'];
                if (bootstrapNs && bootstrapNs.Modal && modalEl) {
                    const instance = bootstrapNs.Modal.getInstance(modalEl) || new bootstrapNs.Modal(modalEl);
                    instance.hide();
                }
            } catch (e) { }
            if (modalEl) {
                modalEl.classList.remove('show');
                if (modalEl.style) { modalEl.style.display = 'none'; }
                modalEl.setAttribute('aria-hidden', 'true');
            }
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('overflow');
            document.body.style.removeProperty('padding-right');
            const backdrops = document.getElementsByClassName('modal-backdrop');
            Array.from(backdrops).forEach(el => el.parentNode && el.parentNode.removeChild(el));
        },
        requireLogin(message) {
            this.closeBuyTicketModal();
            this.$toast.error(message || 'Bạn cần đăng nhập để thực hiện chức năng này.');
            this.$router.push('/client/dang-nhap');
        },
        loadChiTietPhim() {
            var payload = {
                id: this.id_phim
            }
                axios.post(apiUrl('client/chi-tiet-phim/get-data'), payload, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_client')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.chi_tiet_phim = res.data.data_phim;
                        this.suat_chieu_phim = Array.isArray(res.data.data_suat_chieu)
                            ? res.data.data_suat_chieu
                            : [];
                        const availableDates = this.ngayChieu;
                        if (!availableDates.some((item) => item.ngay_chieu === this.selectedDate)) {
                            this.selectedDate = availableDates[0]?.ngay_chieu || false;
                        }
                        if (!this.suatChieuTheoNgay.some((item) => item.id === this.selectedSuatChieuId)) {
                            this.selectedSuatChieuId = null;
                        }
                        this.list_phim_khac = res.data.list_phim_khac;
                        this.list_phim_khac = this.list_phim_khac.filter(phim => phim.tinh_trang == 2).slice(0, 4);

                    } else {
                        this.$toast.error(res.data.message);
                    }
                });
        },
        goToDatVe() {
            if (!this.canBuyTicket || !this.selectedSuatChieuId) return;
            if (!this.hasClientToken()) {
                this.requireLogin('Bạn cần đăng nhập để đặt vé.');
                return;
            }
            this.closeBuyTicketModal();
            this.$router.push(`/client/dat-ve/${this.selectedSuatChieuId}`);
        },
        binhLuan() {
            if (!this.hasClientToken()) {
                this.requireLogin('Bạn cần đăng nhập để bình luận phim.');
                return;
            }
            if (!this.noi_dung_binh_luan?.trim()) {
                this.$toast.error('Vui lòng nhập nội dung bình luận.');
                return;
            }
            var payload = {
                "id_phim": this.id_phim,
                "noi_dung_binh_luan": this.noi_dung_binh_luan
            }
            axios
                .post(apiUrl("client/chi-tiet-phim/binh-luan"), payload, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_client')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.$toast.success(res.data.message);
                        this.dataBinhLuan();

                    } else {
                        this.$toast.error(res.data.message);
                        this.$router.push('/');
                    }
                })
                .catch((error) => {
                    const errors = error.response?.data?.errors;
                    if (errors) {
                        Object.values(errors).forEach((messages) => this.$toast.error(messages[0]));
                    } else {
                        this.$toast.error(error.response?.data?.message || 'Chưa gửi được bình luận. Vui lòng thử lại.');
                    }
                });
        },
        dataBinhLuan() {
            axios
                .get(apiUrl("client/chi-tiet-phim/binh-luan/get-data/" + this.id_phim), {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_client')
                    }
                })
                .then((res) => {
                    this.list_binh_luan = res.data.data;
                    this.noi_dung_binh_luan = ""
                });
        },
        dataDanhGia() {
            axios
                .get(apiUrl("client/chi-tiet-phim/danh-gia/get-data/" + this.id_phim), {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_client')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.list_danh_gia = res.data.data || [];
                        this.ratingSummary = res.data.summary || {
                            average: 0,
                            count: 0,
                            percent: 0,
                            distribution: [],
                        };
                    }
                });
        },
        guiDanhGia() {
            if (!this.hasClientToken()) {
                this.requireLogin('Bạn cần đăng nhập để đánh giá phim.');
                return;
            }
            if (!this.selectedRating) {
                this.$toast.error("Vui lòng chọn số sao đánh giá.");
                return;
            }

            if (!this.noi_dung_danh_gia || !this.noi_dung_danh_gia.trim()) {
                this.$toast.error("Vui lòng nhập nội dung đánh giá.");
                return;
            }

            const payload = {
                id_phim: this.id_phim,
                so_sao: this.selectedRating,
                noi_dung: this.noi_dung_danh_gia,
            };

            axios
                .post(apiUrl("client/chi-tiet-phim/danh-gia"), payload, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_client')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.$toast.success(res.data.message);
                        this.selectedRating = "";
                        this.noi_dung_danh_gia = "";
                        this.showAllReviews = true;
                        this.dataDanhGia();
                    } else {
                        this.$toast.error(res.data.message || "Không thể gửi đánh giá.");
                    }
                })
                .catch((error) => {
                    if (error.response?.status === 401) {
                        this.$toast.error("Bạn cần đăng nhập để đánh giá phim.");
                        return;
                    }

                    const errors = error.response?.data?.errors;
                    if (errors) {
                        Object.values(errors).forEach((messages) => {
                            this.$toast.error(messages[0]);
                        });
                        return;
                    }

                    this.$toast.error("Không thể gửi đánh giá. Vui lòng thử lại.");
                });
        }
    },
}
</script>
<style scoped>
.rating-average-button {
    padding: 0;
    border: 0;
    background: transparent;
    cursor: pointer;
}

.cinema-ticket-button.is-disabled,
.cinema-ticket-button:disabled {
    opacity: .48;
    cursor: not-allowed;
    filter: grayscale(.35);
}

.rating-average-button h3 {
    transition: color .2s ease, transform .2s ease;
}

.rating-average-button:hover h3 {
    color: #ff7a1a !important;
    transform: translateY(-1px);
}

.rating-review-item {
    border: 1px solid rgba(148, 163, 184, .25);
    background: rgba(148, 163, 184, .08);
}

.rating-review-avatar {
    width: 42px;
    height: 42px;
    object-fit: cover;
}

.rating-stars {
    color: #ffb703;
    font-size: .95rem;
    letter-spacing: 1px;
    line-height: 1;
}

.rating-review-list {
    max-height: 520px;
    overflow: auto;
}
</style>
