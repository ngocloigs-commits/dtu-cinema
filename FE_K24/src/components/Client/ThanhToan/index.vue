<template>
    <div class="container mt-4">
        <div v-if="loading" class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Đang tải...</span>
            </div>
            <p class="mt-3 text-muted">Đang tải thông tin thanh toán...</p>
        </div>

        <div v-else-if="error" class="alert alert-danger text-center">
            <i class="fas fa-exclamation-triangle me-2"></i>
            {{ error }}
            <div class="mt-3">
                <button @click="goBack" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Quay lại
                </button>
            </div>
        </div>

        <div v-else>
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0 text-white">
                                <i class="fas fa-ticket-alt me-2"></i>
                                Chi Tiết Đơn Hàng
                            </h5>
                        </div>
                        
                        <div class="card-body">
                            <!-- Movie Info -->
                            <div class="mb-4" v-if="list_don_hang.phim">
                                <div class="row">
                                    <div class="col-md-4">
                                        <img :src="list_don_hang.phim.hinh_anh" 
                                             alt="Movie Poster" 
                                             class="movie-poster-vertical movie-poster-order shadow-sm">
                                    </div>
                                    <div class="col-md-8">
                                        <h4 class="fw-bold">{{ list_don_hang.phim.ten_phim }}</h4>
                                        <div class="mb-2">
                                            <i class="fas fa-calendar-alt text-primary me-2"></i>
                                            <span>{{ formatDate(list_don_hang.phim.ngay_chieu) }}</span>
                                        </div>
                                        <div class="mb-2">
                                            <i class="fas fa-clock text-primary me-2"></i>
                                            <span>{{ list_don_hang.phim.thoi_gian_bat_dau }}</span>
                                        </div>
                                        <div class="mb-2">
                                            <i class="fas fa-door-open text-primary me-2"></i>
                                            <span>{{ list_don_hang.phim.ten_phong }}</span>
                                        </div>
                                        <div class="mb-2" v-if="list_don_hang.phim.the_loai">
                                            <i class="fas fa-film text-primary me-2"></i>
                                            <span>{{ list_don_hang.phim.the_loai }}</span>
                                        </div>
                                        <div class="mb-2" v-if="list_don_hang.phim.thoi_luong">
                                            <i class="fas fa-hourglass-half text-primary me-2"></i>
                                            <span>{{ list_don_hang.phim.thoi_luong }} phút</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <!-- Seats -->
                            <div class="mb-4" v-if="list_don_hang.ve && list_don_hang.ve.length > 0">
                                <h5 class="fw-bold">
                                    <i class="fas fa-couch me-2 text-warning"></i>Ghế đã chọn
                                </h5>
                                <div class="list-group">
                                    <div v-for="(ve, index) in list_don_hang.ve" 
                                         :key="index" 
                                         class="list-group-item d-flex justify-content-between align-items-center">
                                        <span>Ghế {{ ve.ten_ghe }}</span>
                                        <span class="badge bg-warning text-dark">{{ formatVND(ve.gia_ve) }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Services -->
                            <div v-if="list_don_hang.dich_vu && list_don_hang.dich_vu.length > 0" class="mb-4">
                                <h5 class="fw-bold">
                                    <i class="fas fa-concierge-bell me-2 text-success"></i>Dịch vụ
                                </h5>
                                <div class="list-group">
                                    <div v-for="(dichVu, index) in list_don_hang.dich_vu" 
                                         :key="index" 
                                         class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <span>{{ dichVu.ten_dich_vu }}</span>
                                            <span class="badge bg-secondary ms-2">x{{ dichVu.so_luong }}</span>
                                        </div>
                                        <span class="badge bg-success">{{ formatVND(dichVu.thanh_tien) }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Voucher Info -->
                            <div v-if="list_don_hang.voucher" class="alert alert-success mb-4">
                                <i class="fas fa-tag me-2"></i>
                                <span>Mã giảm giá: <strong>{{ list_don_hang.voucher.ma_code }}</strong></span>
                                <span class="float-end">Giảm {{ (list_don_hang.voucher.so_giam_gia).toFixed(0) }}%</span>
                            </div>

                            <hr>

                            <!-- Total -->
                            <div class="bg-light p-3 rounded">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Tổng vé:</span>
                                    <span class="fw-bold">{{ formatVND(list_don_hang.summary?.tong_tien_ve || 0) }}</span>
                                </div>
                                <div v-if="list_don_hang.summary?.tong_tien_dich_vu > 0" class="d-flex justify-content-between mb-2">
                                    <span>Tổng dịch vụ:</span>
                                    <span class="fw-bold">{{ formatVND(list_don_hang.summary.tong_tien_dich_vu) }}</span>
                                </div>
                                <div v-if="list_don_hang.summary?.giam_gia > 0" class="d-flex justify-content-between mb-2 text-success">
                                    <span>Giảm giá:</span>
                                    <span class="fw-bold">-{{ formatVND(list_don_hang.summary.giam_gia) }}</span>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between">
                                    <strong class="fs-5">Tổng thanh toán:</strong>
                                    <strong class="fs-5 text-danger">{{ formatVND(list_don_hang.summary?.tong_thanh_toan || 0) }}</strong>
                                </div>
                            </div>

                            <!-- Order Info -->
                            <div class="mt-3">
                                <div class="row">
                                    <div class="col-6">
                                        <small class="text-muted">Mã đơn hàng:</small><br>
                                        <strong>{{ list_don_hang.don_hang?.ma_don_hang }}</strong>
                                    </div>
                                    <div class="col-6 text-end">
                                        <small class="text-muted">Trạng thái:</small><br>
                                        <span v-if="list_don_hang.don_hang?.is_thanh_toan" class="badge bg-success">
                                            {{ isSandboxPayment ? 'Đã thanh toán thử' : 'Đã thanh toán' }}
                                        </span>
                                        <span v-else class="badge bg-warning">
                                            Chờ thanh toán
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Payment Methods -->
                <div class="col-lg-5">
                    <div class="card shadow-sm">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0 text-white">
                                <i v-if="showPaymentQr" class="fas fa-qrcode me-2"></i>
                                {{ isSandboxPayment ? 'Thanh toán thử nghiệm' : 'Thanh toán' }}
                            </h5>
                        </div>
                        
                        <div class="card-body">
                            <div v-if="showCountdown" class="alert alert-warning">
                                <i class="fas fa-hourglass-half me-2"></i>
                                Thời gian giữ ghế còn <strong>{{ countdownLabel }}</strong>
                            </div>
                            <div v-if="isSandboxPayment" class="alert alert-info">
                                <p class="mb-2">Đơn này dùng SePay Test Mode. Không chuyển tiền thật.</p>
                                <p v-if="showCountdown && list_don_hang.thanh_toan?.mode === 'sandbox'" class="mb-0">
                                    Dùng mã <code>{{ list_don_hang.thanh_toan.noi_dung }}</code>
                                    và số tiền hiển thị để tạo giao dịch mô phỏng trong SePay Test Mode.
                                </p>
                                <p v-else-if="showCountdown" class="mb-0">Thanh toán thử nghiệm hiện chưa khả dụng cho đơn này.</p>
                            </div>
                            <div v-else-if="showPaymentQr" class="mb-4">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h5 class="card-title">
                                            <i class="fas fa-qrcode me-2"></i>Quét mã QR để thanh toán
                                        </h5>
                                        <div class="payment-qr-frame bg-white p-3 rounded d-inline-block shadow-sm my-3">
                                            <img :src="list_don_hang.thanh_toan?.link_qr_code" 
                                                 alt="QR Code" 
                                                 class="payment-qr-image"
                                                 style="width: 280px; height: 280px;">
                                        </div>
                                        <div class="text-start">
                                            <table class="table table-borderless table-sm">
                                                <tbody>
                                                    <tr>
                                                        <td><strong>Ngân hàng:</strong></td>
                                                        <td>{{ list_don_hang.thanh_toan?.ngan_hang }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Số tài khoản:</strong></td>
                                                        <td>{{ list_don_hang.thanh_toan?.so_tai_khoan }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Chủ TK:</strong></td>
                                                        <td>{{ list_don_hang.thanh_toan?.chu_tai_khoan }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Số tiền:</strong></td>
                                                        <td class="text-danger fw-bold">{{ formatVND(list_don_hang.summary?.tong_thanh_toan || 0) }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td><strong>Nội dung:</strong></td>
                                                        <td><code>{{ list_don_hang.thanh_toan?.noi_dung }}</code></td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="alert alert-info mt-3 mb-0 payment-guide-alert">
                                            <h6><i class="fas fa-info-circle me-2"></i>Hướng dẫn thanh toán:</h6>
                                            <ol class="mb-0 text-start">
                                                <li>Mở ứng dụng ngân hàng của bạn</li>
                                                <li>Chọn chức năng quét mã QR</li>
                                                <li>Quét mã QR phía trên</li>
                                                <li>Xác nhận thông tin và hoàn tất thanh toán</li>
                                            </ol>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <p v-else-if="!list_don_hang.don_hang?.is_thanh_toan" class="alert alert-warning">
                                Thanh toán trực tuyến hiện chưa khả dụng cho đơn này.
                            </p>

                            <!-- Action Buttons -->
                            <div class="d-grid gap-2">
                                <button
                                    v-if="(isSandboxPayment || showPaymentQr) && !list_don_hang.don_hang?.is_thanh_toan"
                                    @click="checkPaymentNow"
                                    class="btn btn-success btn-lg"
                                    :disabled="checkingPayment"
                                >
                                    <i class="fas fa-check-circle me-2"></i>
                                    Kiểm tra trạng thái thanh toán
                                </button>
                                <button @click="goBack" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Quay lại
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from 'axios';
import apiUrl from '../../../utils/api';

export default {
    name: 'ThanhToan',
    props: ['ma_don_hang'],
    data() {
        return {
            loading: true,
            checkingPayment: false,
            paymentPollingTimer: null,
            countdownTimer: null,
            remainingSeconds: 0,
            error: null,
            list_don_hang: {
                don_hang: null,
                khach_hang: null,
                phim: null,
                ve: [],
                dich_vu: [],
                voucher: null,
                summary: null,
                thanh_toan: null
            }
        };
    },
    mounted() {
        this.loadOrderDetails();
        this.startPaymentPolling();
    },
    beforeUnmount() {
        this.stopPaymentPolling();
        this.stopCountdown();
    },
    watch: {
        '$route.params.ma_don_hang'(newVal) {
            if (newVal) {
                this.loadOrderDetails();
                this.startPaymentPolling();
            }
        }
    },
    computed: {
        isSandboxPayment() {
            const order = this.list_don_hang.don_hang;
            return (order?.payment_mode ?? this.list_don_hang.thanh_toan?.mode) === 'sandbox';
        },
        showPaymentQr() {
            return this.showCountdown && !this.isSandboxPayment && Boolean(this.list_don_hang.thanh_toan?.link_qr_code);
        },
        showCountdown() {
            const order = this.list_don_hang.don_hang;
            return Boolean(order && !order.is_thanh_toan && !order.is_da_huy && this.remainingSeconds > 0);
        },
        countdownLabel() {
            const total = Math.max(0, Number(this.remainingSeconds || 0));
            const minutes = Math.floor(total / 60);
            const seconds = total % 60;
            return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
        },
    },
    methods: {
        loadOrderDetails(options = {}) {
            const silent = options.silent === true;
            if (!silent) {
                this.loading = true;
            }
            this.error = null;
            const maDonHang = this.ma_don_hang || this.$route.params.ma_don_hang;
            return axios
                .get(apiUrl(`client/dat-ve/chi-tiet-thanh-toan-don-hang/${maDonHang}`), {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_client')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.list_don_hang = res.data.data;
                        this.syncCountdownFromOrder();
                        if (this.list_don_hang.don_hang?.is_thanh_toan) {
                            this.stopPaymentPolling();
                            this.stopCountdown();
                        }
                    } else if (res.data.code === 'ORDER_CANCELLED') {
                        this.handleCancelledOrder(res.data.message);
                    } else {
                        this.error = res.data.message;
                    }
                    if (!silent) {
                        this.loading = false;
                    }
                    return res;
                })
                .catch((res) => {
                    if (!silent) {
                        this.loading = false;
                    }

                    const responseData = res.response?.data || {};
                    if (responseData.code === 'ORDER_CANCELLED') {
                        this.handleCancelledOrder(responseData.message);
                        return res;
                    }

                    const errors = responseData.errors;
                    if (errors) {
                        Object.values(errors).forEach((v) => {
                            this.$toast.error(v[0]);
                        });
                    } else {
                        this.error = responseData.message || 'Không tải được thông tin thanh toán';
                    }

                    throw res;
                });
        },
        checkPaymentNow() {
            this.checkingPayment = true;
            this.loadOrderDetails({ silent: true })
                .catch(() => {})
                .finally(() => {
                    this.checkingPayment = false;
                });
        },
        syncCountdownFromOrder() {
            const order = this.list_don_hang.don_hang;
            this.remainingSeconds = Number(order?.remaining_seconds || 0);

            if (order?.is_thanh_toan || order?.is_da_huy || this.remainingSeconds <= 0) {
                this.stopCountdown();
                return;
            }

            this.startCountdown();
        },
        startCountdown() {
            if (this.countdownTimer) return;
            this.countdownTimer = setInterval(() => {
                this.remainingSeconds = Math.max(0, Number(this.remainingSeconds || 0) - 1);
                if (this.remainingSeconds <= 0) {
                    this.stopCountdown();
                    this.loadOrderDetails({ silent: true }).catch(() => {});
                }
            }, 1000);
        },
        stopCountdown() {
            if (this.countdownTimer) {
                clearInterval(this.countdownTimer);
                this.countdownTimer = null;
            }
        },
        handleCancelledOrder(message) {
            const notice = message || 'Đơn hàng đã bị hủy vì chưa thanh toán trong 30 phút.';
            this.stopPaymentPolling();
            this.stopCountdown();
            this.error = notice;
            this.loading = false;
            if (this.$toast) {
                this.$toast.error(notice);
            }
            this.$router.replace('/client/profile');
        },
        startPaymentPolling() {
            this.stopPaymentPolling();
            this.paymentPollingTimer = setInterval(() => {
                if (this.list_don_hang.don_hang?.is_thanh_toan) {
                    this.stopPaymentPolling();
                    return;
                }

                this.loadOrderDetails({ silent: true }).catch(() => {});
            }, 5000);
        },
        stopPaymentPolling() {
            if (this.paymentPollingTimer) {
                clearInterval(this.paymentPollingTimer);
                this.paymentPollingTimer = null;
            }
        },
        goBack() {
            this.$router.back();
        },
        formatVND(number) {
            if (!number) return '0₫';
            return new Intl.NumberFormat('vi-VN', { 
                style: 'currency', 
                currency: 'VND' 
            }).format(number);
        },

        formatDate(date) {
            if (!date) return '';
            const thuVN = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
            const d = new Date(date);
            return `${thuVN[d.getDay()]}, ${d.getDate()}/${d.getMonth() + 1}/${d.getFullYear()}`;
        }
    }
};
</script>

<style>
html[data-cinema-theme="dark"] .payment-guide-alert,
html[data-cinema-theme="dark"] .payment-guide-alert h6,
html[data-cinema-theme="dark"] .payment-guide-alert li,
html.dark-theme .payment-guide-alert,
html.dark-theme .payment-guide-alert h6,
html.dark-theme .payment-guide-alert li,
body.cinema-theme-dark .payment-guide-alert,
body.cinema-theme-dark .payment-guide-alert h6,
body.cinema-theme-dark .payment-guide-alert li {
    color: #fff !important;
}
</style>
