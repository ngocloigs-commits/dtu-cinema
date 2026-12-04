<template>
    <div class="receipt-wrapper">
        <div v-if="loadError" class="receipt-blocked">
            <div class="receipt-blocked-icon">
                <i class="fa-solid fa-lock"></i>
            </div>
            <h2>Không thể in vé</h2>
            <p>{{ loadError }}</p>
            <button type="button" class="receipt-blocked-button" @click="$router.push('/admin/don-hang')">
                Quay lại đơn hàng
            </button>
        </div>
        <div v-else class="receipt-container">
            <div class="receipt-paper">
                <!-- Logo & Header -->
                <div class="receipt-header">
                    <div class="logo-section">
                        <div class="logo-circle">
                            <img src="/logo.png" alt="DTUCinema Logo" class="logo-img" style="border-radius: 50%; object-fit: cover;">
                        </div>
                        <h1 class="company-name">DTUCinema</h1>
                        <p class="company-tagline">Cinema Excellence</p>
                    </div>
                    <div class="header-divider"></div>
                    <div class="company-info">
                        <p>Xuân Diệm, Điện Bàn Bắc</p>
                        <p>TP. Đà Nẵng, Việt Nam</p>
                        <p>Tel: 0905219948</p>
                    </div>
                </div>

                <!-- Invoice Title -->
                <div class="invoice-title">
                    <h2>HÓA ĐƠN BÁN VÉ</h2>
                    <div class="title-underline"></div>
                </div>

                <!-- Movie Details -->
                <div class="movie-section">
                    <h3 class="section-title">THÔNG TIN PHIM</h3>
                    <div class="movie-name">{{ tt_phim.ten_phim }}</div>
                    <table class="info-table">
                        <tr>
                            <td class="label">Suất chiếu:</td>
                            <td class="value">{{ formatTimeRange(tt_phim.thoi_gian_bat_dau, tt_phim.thoi_gian_ket_thuc) }}</td>
                        </tr>
                        <tr>
                            <td class="label">Ngày:</td>
                            <td class="value">{{ tt_phim.ngay_chieu || '-' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Phòng:</td>
                            <td class="value">{{ tt_phim.ten_phong || '-' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Định dạng:</td>
                            <td class="value">{{ tt_phim.ngon_ngu || '-' }}</td>
                        </tr>
                    </table>
                </div>

                <!-- Tickets -->
                <div class="tickets-section">
                    <h3 class="section-title">CHI TIẾT VÉ</h3>
                    <div v-for="(value, index) in ds_ve" :key="index" class="ticket-item">
                        <div class="ticket-header-row">
                            <span class="seat-number">Ghế {{ value.ten_ghe }}</span>
                            <span class="seat-price">{{ formatVND(value.gia_ve) }}</span>
                        </div>
                        <div class="barcode-section">
                            <img :src="`https://barcode.tec-it.com/barcode.ashx?data=` + value.ma_ve + `&code=Code128&multiplebarcodes=false&translate-esc=false&unit=Fit&dpi=96&imagetype=Gif&rotation=0&color=%23000000&bgcolor=%23ffffff&qunit=Mm&quiet=0`"
                                alt="Barcode" class="barcode-img">
                            <p class="barcode-code">{{ value.ma_ve }}</p>
                        </div>
                    </div>
                </div>

                <!-- Services -->
                <div class="services-section" v-if="ds_dv.length > 0">
                    <h3 class="section-title">DỊCH VỤ</h3>
                    <table class="services-table">
                        <tr v-for="(value, index) in ds_dv" :key="index">
                            <td class="service-name">{{ value.ten_dich_vu }}</td>
                            <td class="service-price">{{ value.so_luong || 1 }} × {{ formatVND(value.gia) }}</td>
                            <td class="service-price">{{ formatVND(serviceTotal(value)) }}</td>
                        </tr>
                    </table>
                </div>
                <hr />
                <div class="total-section text-end me-5 mt-3">
                    <p>Trước giảm: {{ formatVND(tong_truoc_giam) }}</p>
                    <p>Giảm giá: {{ formatVND(tt_phim.giam_gia || 0) }}</p>
                    <h3 class="section-title-1">TỔNG TIỀN: 
                        <span><b>{{ formatVND(tong_tien)}}</b></span></h3>
                </div>
                <!-- Transaction -->
                <div class="transaction-section">
                    <div class="trans-row">
                        <span>Thời gian:</span>
                        <span>{{ formatDateTime(tt_phim.ngay_dat) }}</span>
                    </div>
                    <div class="trans-row">
                        <span>Mã GD:</span>
                        <span>{{ tt_phim.ma_don_hang || '-' }}</span>
                    </div>
                </div>

                <!-- Footer -->
                <div class="receipt-footer">
                    <div class="footer-divider"></div>
                    <p class="thank-you">Cảm ơn quý khách!</p>
                    <div class="footer-notes">
                        <p>◆ Vui lòng giữ vé để vào phòng</p>
                        <p>◆ Không hoàn trả vé đã mua</p>
                        <p>◆ Vào phòng trước 10 phút</p>
                    </div>
                    <p class="website">www.DTUCinema.vn</p>
                </div>

                <!-- Perforation Edge -->
                <div class="perforation"></div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from 'axios'
import apiUrl from '../../../utils/api';

export default {
    props: ['ma_hoa_don'],
    data() {
        return {
            tt_phim: {},
            ds_ve: [],
            ds_dv: [],
            loadError: '',
        }
    },
    computed: {
        so_luong_ve() {
            return this.ds_ve.length;
        },
        tong_truoc_giam() {
            const tickets = this.ds_ve.reduce((total, ticket) => total + Number(ticket.gia_ve || 0), 0);
            const services = this.ds_dv.reduce((total, service) => total + this.serviceTotal(service), 0);
            return Number(this.tt_phim?.tong_tien ?? (tickets + services));
        },
        tong_tien() {
            return Number(this.tt_phim?.tien_thuc_nhan ?? (this.tong_truoc_giam - Number(this.tt_phim.giam_gia || 0)));
        }
    },
    mounted() {
        this.getPhim();
    },
    methods: {
        serviceTotal(service) {
            return Number(service.thanh_tien ?? (Number(service.gia || 0) * Number(service.so_luong || 1)));
        },
        getPhim() {
            axios.post(apiUrl("admin/don-hang/in-ve"), { ma_hoa_don: this.ma_hoa_don }, {
                headers: {
                    Authorization: "Bearer " + localStorage.getItem("key_admin"),
                },
            })
                .then((res) => {
                    if (res.data.status === false) {
                        this.loadError = res.data.message || 'Không thể tải thông tin in vé.';
                        this.$toast.error(this.loadError);
                        return;
                    }
                    this.loadError = '';
                    this.tt_phim = res.data.data || {};
                    this.ds_ve = res.data.ds_ve || [];
                    this.ds_dv = res.data.ds_dv || [];
                })
                .catch((error) => {
                    this.loadError = error?.response?.data?.message || 'Không thể tải thông tin in vé.';
                    this.$toast.error(this.loadError);
                })
        },
        formatTimeRange(start, end) {
            if (!start && !end) return '-';
            return `${start || '-'} - ${end || '-'}`;
        },
        formatDateTime(dateTime) {
            if (!dateTime) return '-';
            return new Date(dateTime).toLocaleString('vi-VN');
        },
        formatVND(number) {
            return new Intl.NumberFormat("vi-VI", { style: "currency", currency: "VND" }).format(number,);
        },
    },
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap');

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.receipt-wrapper {
    color-scheme: light;
    min-height: 100vh;
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%) !important;
    padding: 40px 20px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-family: 'Inter', -apple-system, sans-serif;
}

.receipt-wrapper * {
    color-scheme: light;
}

.receipt-blocked {
    width: min(460px, 100%);
    padding: 34px 30px;
    border-radius: 20px;
    background: #ffffff !important;
    color: #111827 !important;
    text-align: center;
    border: 1px solid rgba(15, 23, 42, .08);
    box-shadow: 0 24px 70px rgba(15, 23, 42, .16);
}

.receipt-blocked-icon {
    width: 64px;
    height: 64px;
    margin: 0 auto 20px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    color: #ffffff !important;
    background: linear-gradient(135deg, #ff477e, #ff8a00);
    box-shadow: 0 14px 28px rgba(255, 71, 126, .25);
}

.receipt-blocked-icon i {
    color: #ffffff !important;
    font-size: 1.15rem;
}

.receipt-blocked h2 {
    margin-bottom: 10px;
    color: #111827 !important;
    font-size: 1.55rem;
    font-weight: 900;
    letter-spacing: 0;
}

.receipt-blocked p {
    max-width: 340px;
    margin: 0 auto 22px;
    color: #475569 !important;
    font-size: .96rem;
    font-weight: 700;
    line-height: 1.55;
}

.receipt-blocked-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 42px;
    padding: 0 22px;
    border: 0;
    border-radius: 999px;
    color: #ffffff !important;
    background: linear-gradient(135deg, #ff477e, #ff8a00);
    font-weight: 850;
    box-shadow: 0 14px 28px rgba(255, 71, 126, .22);
    transition: transform .18s ease, box-shadow .18s ease;
}

.receipt-blocked-button:hover {
    transform: translateY(-1px);
    box-shadow: 0 18px 34px rgba(255, 71, 126, .28);
}

.receipt-container {
    max-width: 420px;
    width: 100%;
    perspective: 1000px;
}

.receipt-paper {
    background: #ffffff !important;
    color: #000000 !important;
    box-shadow:
        0 10px 40px rgba(0, 0, 0, 0.1),
        0 0 0 1px rgba(0, 0, 0, 0.05);
    border-radius: 4px;
    overflow: hidden;
    animation: slideDown 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.receipt-paper h1,
.receipt-paper h2,
.receipt-paper h3,
.receipt-paper p,
.receipt-paper span,
.receipt-paper td,
.receipt-paper b,
.receipt-paper .company-name,
.receipt-paper .invoice-title h2,
.receipt-paper .section-title,
.receipt-paper .section-title-1,
.receipt-paper .movie-name,
.receipt-paper .info-table .value,
.receipt-paper .seat-number,
.receipt-paper .seat-price,
.receipt-paper .service-name,
.receipt-paper .service-price,
.receipt-paper .trans-row span:last-child,
.receipt-paper .thank-you,
.receipt-paper .website {
    color: #000000 !important;
}

.receipt-paper .company-tagline,
.receipt-paper .company-info,
.receipt-paper .info-table .label,
.receipt-paper .barcode-code,
.receipt-paper .qr-text,
.receipt-paper .trans-row,
.receipt-paper .footer-notes {
    color: #666666 !important;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-30px) rotateX(10deg);
    }

    to {
        opacity: 1;
        transform: translateY(0) rotateX(0);
    }
}

/* Header */
.receipt-header {
    padding: 32px 24px;
    text-align: center;
    border-bottom: 2px solid #000;
}

.logo-section {
    margin-bottom: 16px;
}

.logo-circle {
    width: 80px;
    height: 80px;
    background: #fff;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 12px;
    border: 2px solid #e0e0e0;
}

.logo-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.company-name {
    font-size: 28px;
    font-weight: 800;
    letter-spacing: 4px;
    color: #000;
    margin: 0 0 4px 0;
}

.company-tagline {
    font-size: 11px;
    font-weight: 500;
    letter-spacing: 2px;
    color: #666;
    text-transform: uppercase;
    margin: 0;
}

.header-divider {
    height: 1px;
    background: #ddd;
    margin: 16px 0;
}

.company-info {
    font-size: 12px;
    line-height: 1.6;
    color: #555;
}

.company-info p {
    margin: 0;
}

/* Invoice Title */
.invoice-title {
    padding: 24px;
    text-align: center;
}

.invoice-title h2 {
    font-size: 16px;
    font-weight: 700;
    letter-spacing: 3px;
    color: #000;
    margin: 0 0 8px 0;
}

.title-underline {
    width: 60px;
    height: 3px;
    background: #000;
    margin: 0 auto;
}

/* Movie Section */
.movie-section {
    padding: 0 24px 24px 24px;
}

.section-title {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 2px;
    color: #000;
    margin: 0 0 16px 0;
    padding-bottom: 8px;
    border-bottom: 1px solid #ddd;
}

.section-title-1 {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 2px;
    color: #000;
    margin: 0 0 14px 0;
}

.movie-name {
    font-size: 18px;
    font-weight: 700;
    color: #000;
    margin-bottom: 16px;
    line-height: 1.4;
}

.info-table {
    width: 100%;
    border-collapse: collapse;
}

.info-table tr {
    border-bottom: 1px solid #f0f0f0;
}

.info-table tr:last-child {
    border-bottom: none;
}

.info-table td {
    padding: 8px 0;
    font-size: 13px;
}

.info-table .label {
    color: #666;
    font-weight: 500;
    width: 35%;
}

.info-table .value {
    color: #000;
    font-weight: 600;
}

/* Tickets */
.tickets-section {
    padding: 0 24px 24px 24px;
}

.ticket-item {
    background: #fafafa;
    border: 1px solid #e0e0e0;
    border-radius: 4px;
    padding: 16px;
    margin-bottom: 12px;
}

.ticket-header-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    padding-bottom: 12px;
    border-bottom: 1px dashed #ccc;
}

.seat-number {
    font-size: 15px;
    font-weight: 700;
    color: #000;
}

.seat-price {
    font-size: 16px;
    font-weight: 800;
    color: #000;
}

.barcode-section {
    text-align: center;
}

.barcode-img {
    width: 100%;
    max-width: 280px;
    height: auto;
    margin-bottom: 8px;
}

.barcode-code {
    font-family: 'JetBrains Mono', monospace;
    font-size: 11px;
    font-weight: 500;
    color: #666;
    letter-spacing: 1px;
    margin: 0;
}

/* Services */
.services-section {
    padding: 0 24px 24px 24px;
}

.services-table {
    width: 100%;
    border-collapse: collapse;
}

.services-table tr {
    border-bottom: 1px solid #f0f0f0;
}

.services-table tr:last-child {
    border-bottom: none;
}

.services-table td {
    padding: 10px 0;
    font-size: 13px;
}

.service-name {
    color: #000;
    font-weight: 600;
}

.service-price {
    text-align: right;
    color: #000;
    font-weight: 700;
}

/* QR Section */
.qr-section {
    padding: 0 24px 24px 24px;
    text-align: center;
}

.qr-box {
    display: inline-block;
    padding: 12px;
    background: #fff;
    border: 2px solid #000;
    border-radius: 4px;
    margin-bottom: 12px;
}

.qr-code {
    display: block;
    width: 120px;
    height: 120px;
}

.qr-text {
    font-size: 12px;
    font-weight: 600;
    color: #666;
    margin: 0;
}

/* Transaction */
.transaction-section {
    padding: 0 24px 24px 24px;
    background: #fafafa;
    border-top: 1px solid #e0e0e0;
    border-bottom: 1px solid #e0e0e0;
}

.trans-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    font-size: 12px;
    color: #666;
}

.trans-row span:last-child {
    font-family: 'JetBrains Mono', monospace;
    font-weight: 600;
    color: #000;
}

/* Footer */
.receipt-footer {
    padding: 24px;
    text-align: center;
}

.footer-divider {
    height: 1px;
    background: repeating-linear-gradient(90deg,
            #000 0px,
            #000 4px,
            transparent 4px,
            transparent 8px);
    margin-bottom: 16px;
}

.thank-you {
    font-size: 16px;
    font-weight: 700;
    color: #000;
    margin: 0 0 16px 0;
}

.footer-notes {
    font-size: 11px;
    line-height: 1.8;
    color: #666;
    margin-bottom: 16px;
}

.footer-notes p {
    margin: 0;
}

.website {
    font-size: 13px;
    font-weight: 700;
    color: #000;
    letter-spacing: 1px;
    margin: 0;
}

/* Perforation */
.perforation {
    height: 16px;
    background: repeating-linear-gradient(90deg,
            #f0f0f0 0px,
            #f0f0f0 8px,
            #fff 8px,
            #fff 12px);
}

/* Print Styles */
@media print {
    .ticket-item, .services-table tr, .total-section, .barcode-section {
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .receipt-header, .invoice-title, .movie-section {
        break-after: avoid;
    }
    .receipt-wrapper {
        background: #fff !important;
        padding: 0;
    }

    .receipt-paper {
        box-shadow: none;
        border-radius: 0;
    }
}

/* Responsive */
@media (max-width: 500px) {
    .receipt-wrapper {
        padding: 20px 12px;
    }

    .company-name {
        font-size: 24px;
    }

    .movie-name {
        font-size: 16px;
    }
}
</style>
