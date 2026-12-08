<template>
    <div class="booking-page-shell">
    <div class="container booking-page-container">
        <div class="row booking-seat-section">
            <div class="col-lg-12">
                <section class="booking-seat-card">
                    <div class="booking-screen-line"></div>
                    <div class="booking-screen-label">MÀN HÌNH</div>

                    <div class="booking-seat-rows">
                        <div v-for="(row, key) in taoGheChoPhong" :key="key" class="booking-seat-row">
                            <span class="booking-row-label">{{ rowLabel(row) }}</span>
                            <div class="booking-seat-grid" :style="{ gridTemplateColumns: rowGridTemplate(row) }">
                                <button
                                    v-for="(value, index) in row"
                                    :key="index"
                                    type="button"
                                    :class="seatClass(value)"
                                    :disabled="isSeatSold(value)"
                                    :title="seatTitle(value)"
                                    @click="chonGhe(value)"
                                >
                                    {{ value.ten_ghe }}
                                </button>
                            </div>
                            <span class="booking-row-label">{{ rowLabel(row) }}</span>
                        </div>
                    </div>

                    <div class="booking-seat-legend">
                        <span><i class="legend-seat legend-standard"></i>Thường</span>
                        <span><i class="legend-seat legend-vip"></i>VIP</span>
                        <span><i class="legend-seat legend-couple"></i>Ghế đôi</span>
                        <span><i class="legend-seat legend-selected"></i>Đang chọn</span>
                        <span><i class="legend-seat legend-held"></i>Đang giữ</span>
                        <span><i class="legend-seat legend-sold"></i>Đã đặt</span>
                    </div>
                </section>
            </div>
        </div>

        <div class="row booking-order-section">
            <div class="col-lg-6">
                <div class="card radius-10 border-top border-0 border-5 border-success booking-services-card">
                    <div class="card-body">
                        <div class="mb-3">
                            <h4>Danh Sách Dịch Vụ</h4>
                        </div>
                        <div v-for="(value, index) in list_ben_trai" :key="index" class="card booking-service-item">
                            <div class="row g-0">
                                <div class="col-md-4 booking-service-media">
                                    <img :src="value.hinh_anh" alt="..." class="card-img booking-service-image"
                                        style="height: 180px; object-fit: cover;">
                                </div>
                                <div class="col-md-8 booking-service-content-col">
                                    <div class="card-body booking-service-body">
                                        <h5 class="card-title">{{ value.ten_dich_vu }}</h5>
                                        <p class="card-text">{{ value.mo_ta }}</p>
                                        <p v-if="value.can_quan_ly_ton_kho" class="card-text small mb-2" :class="value.sap_het_hang ? 'text-warning' : 'text-muted'">
                                            Còn {{ value.so_luong_ton }} phần
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center booking-service-action">
                                            <p class="card-text fw-bold mb-0">Giá: {{ formatVND(value.gia) }}</p>
                                            <button @click="themDichvu(value)" class="btn btn-outline-primary" :disabled="value.het_hang">Thêm dịch
                                                vụ</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card radius-10 border-top border-0 border-5 border-warning booking-summary-card">
                    <div class="card-body">
                        <div class="d-flex mb-2">
                            <img :src="thong_tin_phim.hinh_anh" alt="Poster phim" class="movie-poster-vertical movie-poster-booking me-3">
                            <div>
                                <h6 class="mb-1 fw-bold">{{ thong_tin_phim.ten_phim }}</h6>
                                <p class="mb-1 text-muted small">{{ thong_tin_phim.ngon_ngu }}</p>
                            </div>
                        </div>
                        <p class="mb-3">Suất chiếu: <strong>{{ thong_tin_phim.thoi_gian_bat_dau }}</strong> -
                            <strong>{{ formatDate(thong_tin_phim.ngay_chieu) }}</strong>
                        </p>
                        <hr class="my-2" style="border: 1px dashed;">
                        <!-- v-for ghế  -->
                        <template v-for="(value, index) in list_ben_phai" :key="index">
                            <template v-if="value.type == 1">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>Ghế {{ value.ten_ghe }}</div>
                                    <div class="d-flex align-items-center">
                                        <div class="me-2">{{ formatVND(value.gia_ve) }}</div>
                                        <i @click="xoaBo(value)"
                                            class="fa-solid fa-rectangle-xmark fa-2x text-danger"></i>
                                    </div>
                                </div>
                                <hr class="my-2" style="border: 1px dashed;">
                            </template>
                        </template>

                        <!-- v-for dịch vụ -->
                        <template v-for="(value, index) in list_ben_phai" :key="index">
                            <template v-if="value.type == 2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>{{ value.ten_ghe }} <span class="badge bg-secondary ms-1">x{{ value.so_luong || 1 }}</span></div>
                                    <div class="d-flex align-items-center">
                                        <div class="me-2">{{ formatVND(value.gia_ve) }}</div>
                                        <i @click="xoaBo(value)"
                                            class="fa-solid fa-rectangle-xmark fa-2x text-danger"></i>
                                    </div>
                                </div>
                                <hr class="my-2" style="border: 1px dashed;">
                            </template>
                        </template>
                        <div class="d-flex justify-content-start mt-1 booking-voucher-row">
                            <input v-model="ma_voucher" type="text" class="form-control me-4"
                                placeholder="Nhập vào mã voucher">
                            <button v-on:click="thongTinVoucher()" class="btn btn-info text-light text-nowrap">Áp
                                Dụng</button>
                        </div>
                        <hr class="my-2" style="border: 1px dashed;">
                        <div class="d-flex justify-content-between">
                            <strong>Tổng cộng</strong>
                            <strong class="text-danger">{{ formatVND(tongCong) }}</strong>
                        </div>
                    </div>
                    <div class="card-footer booking-checkout-footer">
                        <p v-if="paymentConfig?.mode === 'sandbox' && paymentConfig.enabled" class="text-info mb-2" role="status">
                            Đơn thử nghiệm SePay. Không chuyển tiền thật.
                        </p>
                        <div v-else-if="paymentConfigError" class="text-warning mb-2" role="status">
                            Chưa kiểm tra được trạng thái thanh toán.
                            <button type="button" class="btn btn-link p-0 ms-1" @click="loadPaymentConfig">Thử lại</button>
                        </div>
                        <p v-else-if="!paymentConfig" class="text-muted mb-2" role="status">
                            Đang kiểm tra trạng thái thanh toán…
                        </p>
                        <p v-else-if="!paymentConfig.enabled" class="text-warning mb-2" role="status">
                            Thanh toán trực tuyến hiện chưa khả dụng.
                        </p>
                        <div class="row">
                            <div class="col-lg-6 d-none d-lg-block">
                            </div>
                            <div class="col-12 col-lg-6 booking-checkout-button-col">
                                <button v-if="!loading" @click="thanhToan" class="btn btn-warning w-100" :disabled="!coGheDaChon || !paymentConfig?.enabled">
                                    {{ paymentConfig?.mode === 'sandbox' && paymentConfig.enabled ? 'Đặt vé thử' : 'Đặt vé' }}
                                </button>

                                <button v-else class="btn btn-success w-100" type="button" disabled>
                                    <span class="spinner-border spinner-border-sm" role="status"
                                        aria-hidden="true"></span>
                                    Đang đặt vé...
                                </button>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>


</template>
<script>
import axios from 'axios'
import apiUrl from '../../../utils/api';
export default {
    props: ['id_suat_chieu'],
    data() {
        return {
            id_suat_chieu: this.$route.params.id_suat_chieu,
            list_ve: [],
            thong_tin_phim: {},
            hang_ngang_phong: null,
            list_ben_phai: [],
            list_ben_trai: [],
            ma_voucher: '',
            kq_voucher: {},
            loading: false,
            paymentConfig: null,
            paymentConfigError: false,
            seatPollingTimer: null,
            seatPollingIntervalMs: 5000,
            lastSeatSelectionWarningAt: 0,
        }
    },
    watch: {
        '$route.params.id_suat_chieu'(newVal) {
            this.id_suat_chieu = newVal;
            this.resetState();
            this.getVe();
            this.getDichVu();
            this.startSeatPolling();
        }
    },
    mounted() {
        this.loadPaymentConfig();
        this.getVe();
        this.getDichVu();
        this.startSeatPolling();
    },
    beforeUnmount() {
        this.stopSeatPolling();
    },
    computed: {
        taoGheChoPhong() {
            const rows = new Map();

            (this.list_ve || []).forEach((seat) => {
                const rowName = this.seatRowName(seat);
                if (!rows.has(rowName)) {
                    rows.set(rowName, []);
                }
                rows.get(rowName).push(seat);
            });

            return Array.from(rows.entries())
                .sort(([rowA], [rowB]) => rowA.localeCompare(rowB, 'vi', { numeric: true }))
                .map(([, seats]) => {
                    const sortedSeats = seats.sort((seatA, seatB) => this.seatColumnNumber(seatA) - this.seatColumnNumber(seatB));
                    const isCoupleRow = sortedSeats.length && sortedSeats.every((seat) => this.seatType(seat) === 'couple');

                    return isCoupleRow ? sortedSeats.slice(0, this.maxCoupleSeatsPerRow()) : sortedSeats;
                });
        },
        seatGridTemplate() {
            const columns = Number(this.hang_ngang_phong || 8);
            return `repeat(${columns}, minmax(34px, 42px))`;
        },
        tienGiamGia() {
            let tong = this.tongTienTamTinh;
            let giam = 0;
            if (this.kq_voucher && tong >= this.kq_voucher.so_tien_toi_da) {
                giam = tong * this.kq_voucher.so_giam_gia / 100;
                if (giam > this.kq_voucher.so_tien_giam_gia) {
                    giam = this.kq_voucher.so_tien_giam_gia;
                }
            }
            return giam;
        },
        tongTienTamTinh() {
            let tong = 0;
            for (let i = 0; i < this.list_ben_phai.length; i++) {
                tong += this.list_ben_phai[i].gia_ve;
            }
            return tong;
        },
        coGheDaChon() {
            return this.list_ben_phai.some((item) => item.type === 1);
        },
        tongCong() {
            return this.tongTienTamTinh - this.tienGiamGia;
        }
    },
    methods: {
        async loadPaymentConfig() {
            this.paymentConfigError = false;
            try {
                const { data } = await axios.get(apiUrl('client/thanh-toan/cau-hinh'), { timeout: 8000 });
                if (data?.status && typeof data.data?.enabled === 'boolean') {
                    this.paymentConfig = data.data;
                } else {
                    this.paymentConfigError = true;
                }
            } catch {
                this.paymentConfigError = true;
            }
        },
        resetState() {
            this.list_ve = [];
            this.thong_tin_phim = {};
            this.hang_ngang_phong = null;
            this.list_ben_phai = [];
            this.ma_voucher = '';
            this.kq_voucher = {};
            this.loading = false;
        },
        startSeatPolling() {
            this.stopSeatPolling();
            this.seatPollingTimer = setInterval(() => {
                this.getVe({ silent: true });
            }, this.seatPollingIntervalMs);
        },
        stopSeatPolling() {
            if (this.seatPollingTimer) {
                clearInterval(this.seatPollingTimer);
                this.seatPollingTimer = null;
            }
        },
        syncSelectedSeatsAfterRefresh(tickets) {
            const selectedIds = new Set(
                this.list_ben_phai
                    .filter((item) => item.type === 1)
                    .map((item) => Number(item.id))
            );
            const services = this.list_ben_phai.filter((item) => item.type === 2);
            const selectedSeats = [];
            let removedSelectedSeats = 0;

            const nextTickets = (tickets || []).map((ticket) => {
                if (selectedIds.has(Number(ticket.id))) {
                    if (this.isSeatAvailable(ticket)) {
                        const selectedTicket = { ...ticket, id_don_hang: -1, type: 1 };
                        selectedSeats.push(selectedTicket);
                        return selectedTicket;
                    }

                    removedSelectedSeats++;
                }

                return ticket;
            });

            this.list_ben_phai = [...selectedSeats, ...services];

            if (removedSelectedSeats > 0 && Date.now() - this.lastSeatSelectionWarningAt > 5000) {
                this.lastSeatSelectionWarningAt = Date.now();
                this.$toast.warning('Một số ghế vừa được giữ bởi người khác nên đã được bỏ khỏi giỏ chọn.');
            }

            return nextTickets;
        },
        thanhToan() {
            if (!this.coGheDaChon) {
                this.$toast.error('Vui lòng chọn ít nhất 1 ghế trước khi đặt vé!');
                return;
            }
            this.loading = true;
            var payload = {
                'list_ben_phai': this.list_ben_phai,
                'ma_code': this.ma_voucher
            }
            axios.post(apiUrl("client/dat-ve/thanh-toan"), payload, {
                headers: {
                    Authorization: "Bearer " + localStorage.getItem('key_client')
                }
            })
                .then((res) => {
                    if (res.data.status) {
                        const maDonHang = res.data.data?.ma_don_hang;
                        this.$toast.success(res.data.message);
                        this.list_ben_phai = [];
                        this.ma_voucher = '';
                        if (maDonHang) {
                            this.$router.push('/client/thanh-toan/' + maDonHang);
                        } else {
                            this.$router.push('/client/dat-ve/' + this.id_suat_chieu);
                        }
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((error) => {
                    const response = error.response?.data;
                    const messages = Object.values(response?.errors ?? {}).flat();
                    if (messages.length) {
                        messages.forEach((message) => this.$toast.error(message));
                    } else {
                        this.$toast.error(response?.message || 'Không thể đặt vé. Vui lòng thử lại.');
                    }
                })
                .finally(() => {
                    this.loading = false;
                });
        },
        thongTinVoucher() {
            var payload = {
                ma_code: this.ma_voucher,
            }
            axios.post(apiUrl("client/ap-voucher"), payload, {
                headers: {
                    Authorization: "Bearer " + localStorage.getItem('key_client')
                }
            })
                .then((res) => {
                    if (res.data.status) {
                        this.$toast.success(res.data.message);
                        this.kq_voucher = res.data.data;
                    } else {
                        this.$toast.error(res.data.message);
                        this.kq_voucher = {};
                    }
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        xoaBo(value) {
            if (value.type === 2) {
                if (Number(value.so_luong || 1) > 1) {
                    value.so_luong = Number(value.so_luong) - 1;
                    value.gia_ve = Number(value.gia || 0) * Number(value.so_luong);
                    return;
                }
            }

            value.id_don_hang = 0;
            this.list_ben_phai = this.list_ben_phai.filter(item => !(item.id === value.id && item.type === value.type));
        },
        themDichvu(value) {
            const existing = this.list_ben_phai.find((item) => item.type === 2 && Number(item.id) === Number(value.id));
            const currentQuantity = Number(existing?.so_luong || 0);
            const stockManaged = Boolean(value.can_quan_ly_ton_kho);
            const stock = Number(value.so_luong_ton || 0);

            if (stockManaged && currentQuantity >= stock) {
                this.$toast.warning('Dịch vụ này không đủ tồn kho để thêm tiếp.');
                return;
            }

            if (existing) {
                existing.so_luong = currentQuantity + 1;
                existing.gia_ve = Number(existing.gia || 0) * existing.so_luong;
                return;
            }

            let dichVu = { ...value };
            dichVu.ten_ghe = dichVu.ten_dich_vu;
            dichVu.so_luong = 1;
            dichVu.gia_ve = Number(dichVu.gia || 0);
            dichVu.type = 2;
            this.list_ben_phai.push(dichVu);
        },
        seatRowName(value) {
            const seatName = String(value?.ten_ghe || '');
            const match = seatName.match(/^[A-Za-z]+/);
            return match ? match[0].toUpperCase() : '';
        },
        seatColumnNumber(value) {
            const seatName = String(value?.ten_ghe || '');
            const match = seatName.match(/\d+$/);
            return match ? Number(match[0]) : 0;
        },
        rowLabel(row) {
            return row && row[0] ? this.seatRowName(row[0]) : '';
        },
        rowGridTemplate(row) {
            const isCoupleRow = row?.length && row.every((seat) => this.seatType(seat) === 'couple');
            const columns = isCoupleRow ? row.length * 2 : Number(this.hang_ngang_phong || 8);
            return `repeat(${Math.max(1, columns)}, minmax(34px, 42px))`;
        },
        maxCoupleSeatsPerRow() {
            return Math.max(1, Math.floor(Number(this.hang_ngang_phong || 0) / 2));
        },
        seatType(value) {
            const rawType = String(value?.ma_loai_ghe || value?.loai_ghe || value?.ten_loai_ghe || '').toLowerCase();
            const normalizedRawType = rawType.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\u0111/g, 'd').replace(/\s+/g, '_');
            const rowName = this.seatRowName(value);
            const columnNumber = this.seatColumnNumber(value);

            if (['3', 'doi', 'double', 'couple', 'ghe_doi'].includes(normalizedRawType)) {
                return 'couple';
            }

            if (['2', 'vip', 'ghe_vip'].includes(normalizedRawType)) {
                return 'vip';
            }

            if (['1', 'thuong', 'normal', 'standard', 'ghe_thuong'].includes(normalizedRawType)) {
                return 'standard';
            }

            if (['3', 'doi', 'double', 'couple', 'ghe_doi', 'ghế đôi'].includes(rawType)) {
                return 'couple';
            }

            if (['F', 'G', 'H'].includes(rowName) && columnNumber >= 3 && columnNumber <= 7) {
                return 'vip';
            }

            if (['1', 'thuong', 'normal', 'standard', 'ghe_thuong', 'ghế thường'].includes(rawType)) {
                return 'standard';
            }

            const price = Number(value?.gia_ve || 0);
            if (price >= 85000) return 'couple';
            return 'standard';
        },
        seatTypeLabel(value) {
            const type = this.seatType(value);
            if (type === 'couple') return 'Ghế đôi';
            if (type === 'vip') return 'Ghế VIP';
            return 'Ghế thường';
        },
        isSeatAvailable(value) {
            return Number(value?.id_don_hang) === 0
                && Number(value?.tinh_trang) === 1
                && (!value?.hold_status || value.hold_status === 'available');
        },
        isSeatHeld(value) {
            return value?.hold_status === 'held'
                || (Number(value?.id_don_hang) > 0 && Number(value?.tinh_trang) === 1);
        },
        isSeatPaid(value) {
            return value?.hold_status === 'paid' || Number(value?.tinh_trang) === 2;
        },
        isSeatCancelled(value) {
            return value?.hold_status === 'cancelled' || Number(value?.tinh_trang) === 0;
        },
        isSeatSold(value) {
            return this.isSeatHeld(value) || this.isSeatPaid(value) || this.isSeatCancelled(value);
        },
        isSeatSelected(value) {
            return Number(value?.id_don_hang) === -1;
        },
        seatClass(value) {
            return [
                'booking-seat',
                `booking-seat-${this.seatType(value)}`,
                this.isSeatHeld(value) ? 'is-held' : '',
                this.isSeatHeld(value) && value?.is_hold_by_me ? 'is-held-by-me' : '',
                (this.isSeatPaid(value) || this.isSeatCancelled(value)) ? 'is-sold' : '',
                this.isSeatSelected(value) ? 'is-selected' : ''
            ];
        },
        seatTitle(value) {
            if (this.isSeatHeld(value)) {
                const ownerText = value?.is_hold_by_me ? 'bạn đang giữ' : 'đang được giữ';
                return `${value.ten_ghe} - ${ownerText} - còn ${this.formatDuration(value?.hold_remaining_seconds || 0)}`;
            }
            if (this.isSeatPaid(value)) {
                return `${value.ten_ghe} - đã thanh toán`;
            }
            return `${value.ten_ghe} - ${this.seatTypeLabel(value)} - ${this.formatVND(value.gia_ve)}`;
        },
        getDichVu() {
            axios.get(apiUrl("client/dich-vu/get-data"), {
                headers: {
                    Authorization: "Bearer " + localStorage.getItem('key_client')
                }
            })
                .then((res) => {
                    if (res.data.status) {
                        this.list_ben_trai = res.data.data;
                    }
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        chonGhe(value) {
            if (this.isSeatSold(value)) return;
            else if (Number(value.id_don_hang) === 0) {
                value.id_don_hang = -1;
                value.type = 1;
                this.list_ben_phai.push(value);
            }
            else {
                value.id_don_hang = 0;
                this.list_ben_phai = this.list_ben_phai.reduce((acc, item) => {
                    if (!(item.id === value.id && item.type === 1)) {
                        acc.push(item);
                    }
                    return acc;
                }, []);
            };
        },
        getVe(options = {}) {
            axios.get(apiUrl("client/dat-ve/" + this.id_suat_chieu), {
                headers: {
                    Authorization: "Bearer " + localStorage.getItem('key_client')
                }
            })
                .then((res) => {
                    if (res.data.status) {
                        this.seatPollingIntervalMs = Math.max(3000, Number(res.data.polling_interval_seconds || 5) * 1000);
                        this.list_ve = this.syncSelectedSeatsAfterRefresh(res.data.data);
                        this.thong_tin_phim = res.data.thong_tin_phim;
                        this.hang_ngang_phong = res.data.hang_ngang;
                    } else {
                        if (!options.silent) {
                            this.$toast.error(res.data.message);
                        }
                    }
                })
                .catch((res) => {
                    if (options.silent) return;
                    const errors = res.response?.data?.errors;
                    if (errors) {
                        Object.values(errors).forEach((v) => {
                            this.$toast.error(v[0]);
                        });
                    } else {
                        this.$toast.error(res.response?.data?.message || 'Không tải được sơ đồ ghế.');
                    }
                });
        },
        formatVND(number) {
            return new Intl.NumberFormat("vi-VI", { style: "currency", currency: "VND" }).format(number,);
        },
        formatDuration(seconds) {
            const total = Math.max(0, Number(seconds || 0));
            const minutes = Math.floor(total / 60);
            const remainSeconds = total % 60;
            return `${String(minutes).padStart(2, '0')}:${String(remainSeconds).padStart(2, '0')}`;
        },
        formatDate(date) {
            if (!date) return '';
            const thuVN = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
            const d = new Date(date);
            return `${thuVN[d.getDay()]}, ngày ${d.getDate()}/${d.getMonth() + 1}/${d.getFullYear()}`;
        }
    },
}
</script>
<style scoped>
.booking-page-shell {
    background: transparent;
}

.booking-seat-card {
    position: relative;
    z-index: 1;
    max-width: 820px;
    margin: 0 auto;
    padding: 28px 30px 24px;
    border: 1px solid rgba(244, 63, 94, .28);
    border-radius: 18px;
    background: rgba(8, 13, 29, .82);
    box-shadow: 0 22px 55px rgba(0, 0, 0, .28);
}

.booking-page-container {
    padding-top: 24px;
    padding-bottom: 54px;
}

.booking-seat-section {
    position: relative;
    isolation: isolate;
    margin-bottom: 28px;
}

.booking-order-section {
    row-gap: 22px;
}

:global(html[data-cinema-theme="light"]) .booking-page-container {
    padding-top: 24px;
}

:global(html[data-cinema-theme="light"]) .booking-seat-section {
    margin-bottom: 24px;
}

:global(html[data-cinema-theme="light"]) .booking-seat-card {
    background: linear-gradient(180deg, rgba(7, 12, 26, .96), rgba(11, 18, 35, .96));
    box-shadow: 0 24px 58px rgba(15, 23, 42, .18);
}

.booking-screen-line {
    width: min(560px, 78%);
    height: 5px;
    margin: 0 auto 18px;
    border-radius: 999px;
    background: linear-gradient(90deg, transparent, #f59e0b 12%, #f59e0b 88%, transparent);
    box-shadow: 0 0 14px rgba(245, 158, 11, .5);
}

.booking-screen-label {
    margin-bottom: 22px;
    text-align: center;
    color: rgba(226, 232, 240, .82);
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: 8px;
}

.booking-seat-rows {
    display: grid;
    gap: 10px;
}

.booking-seat-row {
    display: grid;
    grid-template-columns: 28px max-content 28px;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.booking-row-label {
    color: #cbd5e1;
    font-size: .78rem;
    font-weight: 800;
    text-align: center;
}

.booking-seat-grid {
    display: grid;
    gap: 8px;
    justify-content: center;
}

.booking-seat {
    width: 42px;
    height: 34px;
    padding: 0;
    border-radius: 9px;
    border: 1px solid rgba(71, 85, 105, .45);
    color: #cbd5e1;
    background: rgba(15, 23, 42, .72);
    font-size: .76rem;
    font-weight: 800;
    line-height: 1;
    transition: transform .15s ease, border-color .15s ease, background-color .15s ease, box-shadow .15s ease;
}

.booking-seat:hover:not(:disabled) {
    transform: translateY(-1px);
    box-shadow: 0 8px 18px rgba(0, 0, 0, .24);
}

.booking-seat-standard {
    border-color: rgba(51, 65, 85, .72);
    background: rgba(20, 28, 44, .76);
}

.booking-seat-vip {
    color: #fde68a;
    border-color: rgba(245, 158, 11, .8);
    background: rgba(245, 158, 11, .08);
}

.booking-seat-couple {
    grid-column: span 2;
    width: 100%;
    color: #fecdd3;
    border-color: rgba(244, 63, 94, .72);
    background: rgba(190, 24, 93, .24);
    border-radius: 12px;
}

.booking-seat.is-selected {
    color: #111827;
    border-color: #f59e0b;
    background: #f59e0b;
    box-shadow: 0 0 0 2px rgba(245, 158, 11, .2), 0 12px 22px rgba(245, 158, 11, .22);
}

.booking-seat.is-held {
    cursor: not-allowed;
    color: #78350f;
    border-color: rgba(251, 191, 36, .9);
    background: repeating-linear-gradient(
        135deg,
        rgba(251, 191, 36, .28),
        rgba(251, 191, 36, .28) 6px,
        rgba(245, 158, 11, .14) 6px,
        rgba(245, 158, 11, .14) 12px
    );
    box-shadow: none;
}

.booking-seat.is-held-by-me {
    border-color: rgba(34, 197, 94, .9);
    background: rgba(34, 197, 94, .18);
    color: #bbf7d0;
}

.booking-seat.is-sold {
    cursor: not-allowed;
    color: rgba(148, 163, 184, .5);
    border-color: rgba(2, 6, 23, .84);
    background: rgba(2, 6, 23, .88);
    box-shadow: none;
}

.booking-seat-legend {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 18px;
    margin-top: 24px;
    color: #cbd5e1;
    font-size: .86rem;
}

.booking-seat-legend span {
    display: inline-flex;
    align-items: center;
    gap: 7px;
}

.legend-seat {
    width: 20px;
    height: 16px;
    display: inline-block;
    border-radius: 5px;
    border: 1px solid rgba(71, 85, 105, .55);
}

.legend-standard {
    background: rgba(20, 28, 44, .9);
}

.legend-vip {
    border-color: rgba(245, 158, 11, .9);
    background: rgba(245, 158, 11, .08);
}

.legend-couple {
    border-color: rgba(244, 63, 94, .72);
    background: rgba(190, 24, 93, .32);
}

.legend-selected {
    border-color: #f59e0b;
    background: #f59e0b;
}

.legend-held {
    border-color: rgba(251, 191, 36, .9);
    background: repeating-linear-gradient(
        135deg,
        rgba(251, 191, 36, .35),
        rgba(251, 191, 36, .35) 5px,
        rgba(245, 158, 11, .16) 5px,
        rgba(245, 158, 11, .16) 10px
    );
}

.legend-sold {
    border-color: rgba(2, 6, 23, .84);
    background: rgba(2, 6, 23, .88);
}

@media (max-width: 768px) {
    .booking-page-container {
        padding-top: 18px;
    }

    :global(html[data-cinema-theme="light"]) .booking-seat-section {
        margin-bottom: 20px;
    }

    :global(html[data-cinema-theme="light"]) .booking-page-container {
        padding-top: 28px;
    }

    .booking-seat-card {
        padding: 22px 12px 20px;
        overflow-x: auto;
    }

    .booking-seat {
        width: 36px;
        height: 31px;
        font-size: .7rem;
    }

    .booking-seat-grid {
        gap: 6px;
    }

    .booking-seat-row {
        gap: 6px;
    }
}

@media (max-width: 575.98px) {
    .booking-page-container {
        width: min(100% - 20px, 430px);
        padding-top: 12px;
        padding-bottom: 30px;
    }

    :global(html[data-cinema-theme="light"]) .booking-page-container {
        padding-top: 14px;
    }

    .booking-seat-section {
        margin-bottom: 16px;
    }

    .booking-seat-card {
        padding: 14px 10px 13px;
        border-radius: 16px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .booking-screen-line {
        width: min(480px, 84vw);
        height: 4px;
        margin-bottom: 10px;
    }

    .booking-screen-label {
        margin-bottom: 14px;
        font-size: .62rem;
        letter-spacing: 5px;
    }

    .booking-seat-rows {
        width: max-content;
        min-width: 100%;
        gap: 7px;
        margin-inline: auto;
    }

    .booking-seat-row {
        grid-template-columns: 20px max-content 20px;
        gap: 5px;
    }

    .booking-row-label {
        font-size: .68rem;
    }

    .booking-seat-grid {
        gap: 5px;
    }

    .booking-seat {
        width: 34px;
        height: 30px;
        border-radius: 8px;
        font-size: .64rem;
    }

    .booking-seat-couple {
        border-radius: 10px;
    }

    .booking-seat-legend {
        justify-content: flex-start;
        gap: 8px 10px;
        margin-top: 14px;
        font-size: .7rem;
    }

    .booking-seat-legend span {
        gap: 5px;
    }

    .legend-seat {
        width: 16px;
        height: 13px;
        border-radius: 4px;
    }

    .booking-order-section {
        row-gap: 14px;
    }

    .booking-services-card,
    .booking-summary-card {
        border-radius: 18px !important;
        overflow: hidden;
        box-shadow: 0 16px 38px rgba(7, 10, 20, .2);
    }

    .booking-services-card > .card-body,
    .booking-summary-card > .card-body {
        padding: .9rem !important;
    }

    .booking-services-card h4 {
        margin-bottom: .25rem;
        font-size: 1rem;
        font-weight: 900;
    }

    .booking-service-item {
        margin-bottom: .75rem;
        overflow: hidden;
        border-radius: 14px !important;
        background: rgba(9, 16, 34, .92) !important;
    }

    .booking-service-item > .row {
        display: grid;
        grid-template-columns: 112px minmax(0, 1fr);
    }

    .booking-service-media,
    .booking-service-content-col {
        min-width: 0;
    }

    .booking-service-image {
        width: 100%;
        height: 100% !important;
        min-height: 116px;
        border-radius: 0;
        object-fit: cover;
    }

    .booking-service-body {
        padding: .65rem !important;
    }

    .booking-service-body .card-title {
        margin-bottom: .28rem;
        font-size: .86rem;
        line-height: 1.2;
    }

    .booking-service-body > .card-text:not(.fw-bold) {
        display: -webkit-box;
        margin-bottom: .45rem;
        overflow: hidden;
        color: rgba(255, 255, 255, .72) !important;
        font-size: .72rem;
        line-height: 1.35;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
    }

    .booking-service-action {
        display: grid !important;
        grid-template-columns: minmax(0, 1fr);
        align-items: stretch !important;
        gap: .4rem;
    }

    .booking-service-action .fw-bold {
        font-size: .72rem;
        line-height: 1.2;
    }

    .booking-service-action .btn {
        width: fit-content;
        justify-self: end;
        min-height: 30px;
        padding: .28rem .62rem;
        border-radius: 999px;
        font-size: .68rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .booking-summary-card .d-flex.mb-2 {
        align-items: center;
    }

    .booking-summary-card .movie-poster-booking {
        width: 72px !important;
        max-width: 22vw;
        border-radius: 10px;
    }

    .booking-summary-card h6 {
        font-size: .9rem;
        line-height: 1.25;
    }

    .booking-summary-card p,
    .booking-summary-card .small {
        font-size: .75rem;
        line-height: 1.35;
    }

    .booking-summary-card .fa-2x {
        font-size: 1.2rem;
    }

    .booking-voucher-row {
        display: grid !important;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 8px;
    }

    .booking-voucher-row .form-control {
        min-height: 38px;
        margin-right: 0 !important;
        font-size: .78rem;
    }

    .booking-voucher-row .btn {
        min-height: 38px;
        padding-inline: .75rem;
        border-radius: 12px;
        font-size: .78rem;
        font-weight: 800;
    }

    .booking-checkout-footer {
        padding: .75rem !important;
        background: rgba(8, 13, 29, .96);
    }

    .booking-checkout-footer .row {
        --bs-gutter-x: 0;
    }

    .booking-checkout-button-col {
        width: 100%;
    }

    .booking-checkout-footer .btn {
        min-height: 42px;
        border-radius: 999px;
        font-size: .84rem;
        font-weight: 900;
    }
}

@media (max-width: 380px) {
    .booking-service-item > .row {
        grid-template-columns: 98px minmax(0, 1fr);
    }

    .booking-service-image {
        min-height: 108px;
    }

    .booking-service-body {
        padding: .55rem !important;
    }

    .booking-service-action .btn {
        padding-inline: .5rem;
        font-size: .64rem;
    }
}
</style>
