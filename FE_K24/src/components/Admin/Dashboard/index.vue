<template>
    <section class="cinema-dashboard-hero mb-4">
        <div class="row g-4 align-items-center">
            <div class="col-xl-7">
                <span class="cinema-dashboard-chip mb-3">
                    <i class="fa-solid fa-chart-line"></i>
                    Live Cinema Operations
                </span>
                <h1 class="mb-3">Dashboard quản lý rạp phim hiện đại</h1>
                <p class="lead mb-4 opacity-75">
                    Theo dõi doanh thu, vé bán, lịch chiếu và trạng thái vận hành rạp trong một màn hình duy nhất.
                </p>
                <div class="d-flex gap-2 flex-wrap">
                    <router-link to="/admin/quet-ve" class="btn btn-warning">
                        <i class="fa-solid fa-qrcode me-2"></i>Quét vé nhanh
                    </router-link>
                    <router-link v-if="canUseExpandedPermission(1)" to="/admin/phim" class="btn btn-outline-light">
                        <i class="fa-solid fa-clapperboard me-2"></i>Quản lý phim
                    </router-link>
                    <router-link v-if="canUseExpandedPermission(2)" to="/admin/suat-chieu" class="btn btn-outline-light">
                        <i class="fa-solid fa-calendar-days me-2"></i>Lịch chiếu
                    </router-link>
                </div>
            </div>
            <div class="col-xl-5">
                <div class="row g-3">
                    <div class="col-6" v-for="item in heroStats" :key="item.label">
                        <div class="p-3 rounded-4 cinema-hero-stat-card" style="background: rgba(255,255,255,.10); border: 1px solid rgba(255,255,255,.12); backdrop-filter: blur(12px);">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i :class="item.icon"></i>
                                <span class="small fw-bold text-white-50">{{ item.label }}</span>
                            </div>
                            <h3 class="mb-0 fw-bold">{{ item.value }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="row g-4 row-cols-1 row-cols-md-2 row-cols-xl-4 mb-4">
        <div class="col" v-for="stat in stats" :key="stat.label">
            <div class="card cinema-stat-card h-100" :style="stat.style">
                <div class="card-body position-relative">
                    <div class="d-flex align-items-start justify-content-between gap-3">
                        <div>
                            <p class="mb-2 text-uppercase small">{{ stat.label }}</p>
                            <h3 class="mb-2">{{ stat.value }}</h3>
                            <span class="badge" :class="stat.badgeClass">{{ stat.trend }}</span>
                        </div>
                        <div class="stat-icon"><i :class="stat.icon"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8 d-flex">
            <div class="card cinema-revenue-card flex-fill">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
                        <div>
                            <span class="cinema-dashboard-chip mb-3"><i class="fa-solid fa-fire"></i>Doanh thu tuần</span>
                            <h3 class="fw-bold mb-1">{{ weekRevenueLabel }}</h3>
                            <p class="mb-0 opacity-75">Biểu đồ nhanh theo ngày, tối ưu cho màn hình admin.</p>
                        </div>
                        <div class="text-md-end">
                            <span class="badge" :class="revenueTrendClass">{{ revenueTrendLabel }}</span>
                            <p class="mb-0 mt-2 small opacity-75">{{ revenueTrendNote }}</p>
                        </div>
                    </div>
                    <div class="cinema-area-chart">
                        <svg class="cinema-area-svg" viewBox="0 0 700 190" role="img" aria-label="Biểu đồ doanh thu tuần">
                            <defs>
                                <linearGradient id="cinemaRevenueArea" x1="0" x2="0" y1="0" y2="1">
                                    <stop offset="0%" stop-color="#ffd166" stop-opacity=".44" />
                                    <stop offset="52%" stop-color="#ff477e" stop-opacity=".22" />
                                    <stop offset="100%" stop-color="#6c3bff" stop-opacity=".04" />
                                </linearGradient>
                                <linearGradient id="cinemaRevenueLine" x1="0" x2="1" y1="0" y2="0">
                                    <stop offset="0%" stop-color="#ffd166" />
                                    <stop offset="48%" stop-color="#ff477e" />
                                    <stop offset="100%" stop-color="#35d0ff" />
                                </linearGradient>
                            </defs>
                            <line class="cinema-area-grid" x1="28" y1="42" x2="672" y2="42" />
                            <line class="cinema-area-grid" x1="28" y1="92" x2="672" y2="92" />
                            <line class="cinema-area-grid" x1="28" y1="142" x2="672" y2="142" />
                            <path class="cinema-area-fill" :d="revenueAreaPath" />
                            <polyline class="cinema-area-line" :points="revenueLinePoints" />
                            <g v-for="point in revenueChartPoints" :key="point.day">
                                <circle class="cinema-area-dot-ring" :cx="point.x" :cy="point.y" r="7" />
                                <circle class="cinema-area-dot" :cx="point.x" :cy="point.y" r="4" />
                            </g>
                        </svg>
                        <div class="cinema-area-labels">
                            <div v-for="point in revenueChartPoints" :key="point.day + '-label'">
                                <strong>{{ point.day }}</strong>
                                <span>{{ point.valueLabel }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 d-flex">
            <div class="card flex-fill cinema-operation-card">
                <div class="card-header">
                    <h4 class="mb-1 fw-bold">Trạng thái vận hành</h4>
                    <p class="text-secondary mb-0">Tổng quan nhanh các khu vực chính.</p>
                </div>
                <div class="card-body">
                    <div class="cinema-list-row p-3 mb-3" v-for="item in operations" :key="item.label">
                        <div class="d-flex align-items-center justify-content-between gap-3 position-relative">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon rounded-4" :style="item.iconStyle"><i :class="item.icon"></i></div>
                                <div>
                                    <h6 class="mb-1 fw-bold">{{ item.label }}</h6>
                                    <p class="mb-0 text-secondary small">{{ item.desc }}</p>
                                </div>
                            </div>
                            <span class="badge" :class="item.badgeClass">{{ item.status }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-xl-7 d-flex">
            <div class="card flex-fill">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-1 fw-bold">Đặt vé gần đây</h4>
                        <p class="text-secondary mb-0">Ba đơn hàng gần nhất.</p>
                    </div>
                    <span class="badge bg-info">Live</span>
                </div>
                <div class="card-body">
                    <div class="booking-item p-3 mb-3" v-for="booking in bookings" :key="booking.id || booking.name">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon rounded-4" :style="booking.iconStyle"><i class="fa-solid fa-ticket"></i></div>
                                <div>
                                    <h5 class="mb-1 fw-bold">{{ booking.name }}</h5>
                                    <p class="mb-0 text-secondary">{{ booking.movie }}</p>
                                </div>
                            </div>
                            <div class="text-md-end">
                                <h5 class="mb-1 fw-bold">{{ booking.price }}</h5>
                                <p class="mb-0 text-secondary">{{ booking.time }}</p>
                            </div>
                        </div>
                    </div>
                    <div v-if="bookings.length === 0" class="text-center text-secondary py-4">
                        Chưa có giao dịch đặt vé gần đây.
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5 d-flex">
            <div class="card flex-fill">
                <div class="card-header">
                    <h4 class="mb-1 fw-bold">Top phim bán chạy</h4>
                    <p class="text-secondary mb-0">Xếp hạng theo số vé tháng này.</p>
                </div>
                <div class="card-body">
                    <div class="cinema-list-row p-3 mb-3" v-for="movie in popularMovies" :key="movie.rank">
                        <div class="d-flex justify-content-between align-items-center gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge bg-dark">#{{ movie.rank }}</span>
                                <div>
                                    <h6 class="mb-1 fw-bold">{{ movie.name }}</h6>
                                    <p class="mb-0 text-secondary small">{{ movie.genre }}</p>
                                </div>
                            </div>
                            <span class="badge bg-primary text-nowrap">{{ movie.tickets }} vé</span>
                        </div>
                    </div>
                    <div v-if="popularMovies.length === 0" class="text-center text-secondary py-4">
                        Chưa có dữ liệu vé bán trong tháng này.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-lg-4" v-for="item in visibleQuickActions" :key="item.title">
            <router-link :to="item.to" class="text-decoration-none">
                <div class="card h-100 cinema-service-card cinema-dashboard-action-card">
                    <div class="cinema-service-icon"><i :class="item.icon"></i></div>
                    <h5 class="fw-bold">{{ item.title }}</h5>
                    <p class="mb-0 text-secondary">{{ item.desc }}</p>
                </div>
            </router-link>
        </div>
    </div>
</template>
<script>
import axios from 'axios';
import apiUrl from '../../../utils/api';

const statStyles = [
    '--stat-gradient: linear-gradient(135deg,#35d0ff,#3366ff); --stat-glow: rgba(53,208,255,.18); --stat-shadow: rgba(53,208,255,.26);',
    '--stat-gradient: linear-gradient(135deg,#ff477e,#b5173a); --stat-glow: rgba(255,71,126,.18); --stat-shadow: rgba(255,71,126,.26);',
    '--stat-gradient: linear-gradient(135deg,#ffd166,#ff8a00); --stat-glow: rgba(255,209,102,.22); --stat-shadow: rgba(255,138,0,.24);',
    '--stat-gradient: linear-gradient(135deg,#27d79a,#15a86f); --stat-glow: rgba(39,215,154,.18); --stat-shadow: rgba(39,215,154,.24);',
];

const bookingIconStyles = [
    'background: linear-gradient(135deg,#35d0ff,#3366ff); color:#fff;',
    'background: linear-gradient(135deg,#ff477e,#b5173a); color:#fff;',
    'background: linear-gradient(135deg,#ffd166,#ff8a00); color:#17120a;',
];

export default {
    data() {
        return {
            weekRevenueLabel: '0 ₫',
            revenueTrendLabel: '0%',
            revenueTrendClass: 'bg-success',
            revenueTrendNote: 'So với tuần trước',
            heroStats: [
                { label: 'Vé hôm nay', value: '0', icon: 'fa-solid fa-ticket' },
                { label: 'Doanh thu', value: '0 ₫', icon: 'fa-solid fa-wallet' },
                { label: 'Phim đang chiếu', value: '0', icon: 'fa-solid fa-film' },
                { label: 'Phòng hoạt động', value: '0/0', icon: 'fa-solid fa-door-open' },
            ],
            stats: [
                { label: 'Tổng doanh thu', value: '0 ₫', trend: '0% tuần này', icon: 'bx bxs-wallet', badgeClass: 'bg-success', style: statStyles[0] },
                { label: 'Tổng phim', value: '0', trend: '0 phim mới', icon: 'bx bx-film', badgeClass: 'bg-danger', style: statStyles[1] },
                { label: 'Vé đã bán', value: '0', trend: '+0 vé hôm nay', icon: 'bx bxs-group', badgeClass: 'bg-warning text-dark', style: statStyles[2] },
                { label: 'Phòng chiếu', value: '0', trend: '0 phòng hoạt động', icon: 'bx bx-building', badgeClass: 'bg-info', style: statStyles[3] },
            ],
            revenueBars: [
                { day: 'T2', height: 8 },
                { day: 'T3', height: 8 },
                { day: 'T4', height: 8 },
                { day: 'T5', height: 8 },
                { day: 'T6', height: 8 },
                { day: 'T7', height: 8 },
                { day: 'CN', height: 8 },
            ],
            operations: [
                { label: 'Phòng chiếu', desc: '0/0 phòng đang hoạt động', status: 'Đang tải', badgeClass: 'bg-secondary', icon: 'fa-solid fa-door-open', iconStyle: 'background: linear-gradient(135deg,#27d79a,#15a86f); color:#fff;' },
                { label: 'Máy quét vé', desc: '0 vé đã check-in hôm nay', status: 'Chưa có lượt', badgeClass: 'bg-info', icon: 'fa-solid fa-qrcode', iconStyle: 'background: linear-gradient(135deg,#35d0ff,#3366ff); color:#fff;' },
                { label: 'Suất cuối tuần', desc: '0 suất chiếu cuối tuần này', status: '0 suất', badgeClass: 'bg-warning text-dark', icon: 'fa-solid fa-fire', iconStyle: 'background: linear-gradient(135deg,#ffd166,#ff8a00); color:#17120a;' },
            ],
            bookings: [],
            popularMovies: [],
            quickActions: [
                { title: 'Quản lý phim', desc: 'Cập nhật poster, trailer, trạng thái và thông tin phim.', icon: 'fa-solid fa-film', to: '/admin/phim', permission: 1 },
                { title: 'Tối ưu suất chiếu', desc: 'Sắp xếp lịch chiếu theo khung giờ, phòng và lượng khách.', icon: 'fa-solid fa-calendar-days', to: '/admin/suat-chieu', permission: 2 },
                { title: 'Theo dõi đơn hàng', desc: 'Kiểm tra đơn đặt vé, thanh toán và in vé nhanh.', icon: 'fa-solid fa-receipt', to: '/admin/don-hang', permission: 12 },
            ]
        }
    },

    mounted() {
        this.loadDashboard();
    },

    computed: {
        isMasterAdmin() {
            return localStorage.getItem('admin_is_master') === '1';
        },
        isManagerAdmin() {
            return localStorage.getItem('admin_is_manager') === '1' || Number(localStorage.getItem('admin_role_id') || 0) === 2;
        },
        permissionIds() {
            try {
                return JSON.parse(localStorage.getItem('admin_permissions') || '[]').map((id) => Number(id));
            } catch (e) {
                return [];
            }
        },
        visibleQuickActions() {
            if (!this.isMasterAdmin && !this.isManagerAdmin) {
                return this.quickActions.filter((item) => ['/admin/don-hang', '/admin/quet-ve'].includes(item.to));
            }

            return this.quickActions.filter((item) => !item.permission || this.canAccessPermission(item.permission));
        },
        revenueChartPoints() {
            const series = this.revenueBars.length ? this.revenueBars : [
                { day: 'T2', height: 0, valueLabel: '0 đ' },
                { day: 'T3', height: 0, valueLabel: '0 đ' },
                { day: 'T4', height: 0, valueLabel: '0 đ' },
                { day: 'T5', height: 0, valueLabel: '0 đ' },
                { day: 'T6', height: 0, valueLabel: '0 đ' },
                { day: 'T7', height: 0, valueLabel: '0 đ' },
                { day: 'CN', height: 0, valueLabel: '0 đ' },
            ];
            const width = 700;
            const top = 22;
            const bottom = 150;
            const usableHeight = bottom - top;
            const step = series.length > 1 ? (width - 56) / (series.length - 1) : 0;

            return series.map((bar, index) => {
                const height = Math.max(0, Math.min(100, Number(bar.height || 0)));
                return {
                    ...bar,
                    x: 28 + step * index,
                    y: bottom - (height / 100) * usableHeight,
                };
            });
        },

        revenueLinePoints() {
            return this.revenueChartPoints.map((point) => `${point.x},${point.y}`).join(' ');
        },

        revenueAreaPath() {
            const points = this.revenueChartPoints;
            if (!points.length) return '';

            const baseline = 158;
            const first = points[0];
            const last = points[points.length - 1];
            const line = points.map((point) => `L ${point.x} ${point.y}`).join(' ');

            return `M ${first.x} ${baseline} ${line} L ${last.x} ${baseline} Z`;
        },
    },

    methods: {
        formatVND(number) {
            return new Intl.NumberFormat('vi-VI', {
                style: 'currency',
                currency: 'VND',
                maximumFractionDigits: 0,
            }).format(Number(number || 0));
        },

        compactMoney(number) {
            const value = Number(number || 0);
            if (value >= 1000000000) return `${(value / 1000000000).toFixed(1)}B`;
            if (value >= 1000000) return `${(value / 1000000).toFixed(1)}M`;
            if (value >= 1000) return `${Math.round(value / 1000)}K`;
            return this.formatVND(value);
        },

        dayLabel(date) {
            const parsed = new Date(`${date}T00:00:00`);
            const days = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
            return days[parsed.getDay()] || date;
        },

        timeLabel(value) {
            if (!value) return 'Chưa cập nhật';
            const parsed = new Date(String(value).replace(' ', 'T'));
            if (Number.isNaN(parsed.getTime())) return value;

            return parsed.toLocaleString('vi-VN', {
                day: '2-digit',
                month: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
            });
        },

        loadDashboard() {
            axios
                .get(apiUrl('admin/dashboard/get-data'), {
                    headers: {
                        Authorization: 'Bearer ' + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.applyDashboardData(res.data.data || {});
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch(() => {
                    this.$toast.error('Không thể tải dữ liệu dashboard!');
                });
        },

        canAccessPermission(permissionId) {
            return this.isMasterAdmin || this.permissionIds.includes(Number(permissionId));
        },

        canUseExpandedPermission(permissionId) {
            return (this.isMasterAdmin || this.isManagerAdmin) && this.canAccessPermission(permissionId);
        },

        applyDashboardData(data) {
            const summary = data.summary || {};
            const growth = Number(summary.week_growth || 0);
            const growthLabel = `${growth > 0 ? '+' : ''}${growth}%`;

            this.weekRevenueLabel = this.formatVND(summary.week_revenue);
            this.revenueTrendLabel = growthLabel;
            this.revenueTrendClass = growth >= 0 ? 'bg-success' : 'bg-danger';

            this.heroStats = [
                { label: 'Vé hôm nay', value: String(summary.today_tickets || 0), icon: 'fa-solid fa-ticket' },
                { label: 'Doanh thu', value: this.compactMoney(summary.today_revenue), icon: 'fa-solid fa-wallet' },
                { label: 'Phim đang chiếu', value: String(summary.showing_movies || 0), icon: 'fa-solid fa-film' },
                { label: 'Phòng hoạt động', value: `${summary.active_rooms || 0}/${summary.total_rooms || 0}`, icon: 'fa-solid fa-door-open' },
            ];

            this.stats = [
                {
                    label: 'Tổng doanh thu',
                    value: this.formatVND(summary.total_revenue),
                    trend: `${growthLabel} tuần này`,
                    icon: 'bx bxs-wallet',
                    badgeClass: growth >= 0 ? 'bg-success' : 'bg-danger',
                    style: statStyles[0]
                },
                {
                    label: 'Tổng phim',
                    value: String(summary.total_movies || 0),
                    trend: `${summary.new_movies_this_week || 0} phim mới`,
                    icon: 'bx bx-film',
                    badgeClass: 'bg-danger',
                    style: statStyles[1]
                },
                {
                    label: 'Vé đã bán',
                    value: String(summary.month_tickets || 0),
                    trend: `+${summary.today_tickets || 0} vé hôm nay`,
                    icon: 'bx bxs-group',
                    badgeClass: 'bg-warning text-dark',
                    style: statStyles[2]
                },
                {
                    label: 'Phòng chiếu',
                    value: String(summary.total_rooms || 0),
                    trend: `${summary.active_rooms || 0} phòng hoạt động`,
                    icon: 'bx bx-building',
                    badgeClass: 'bg-info',
                    style: statStyles[3]
                },
            ];

            const weekRevenue = data.revenue_week || [];
            const maxRevenue = Math.max(...weekRevenue.map((item) => Number(item.revenue || 0)), 0);
            this.revenueBars = weekRevenue.map((item) => ({
                day: this.dayLabel(item.date),
                height: maxRevenue > 0 ? Math.max(10, Math.round((Number(item.revenue || 0) / maxRevenue) * 100)) : 0,
                valueLabel: this.compactMoney(item.revenue),
            }));

            this.operations = [
                {
                    label: 'Phòng chiếu',
                    desc: `${summary.active_rooms || 0}/${summary.total_rooms || 0} phòng đang hoạt động`,
                    status: Number(summary.active_rooms || 0) === Number(summary.total_rooms || 0) ? 'Ổn định' : 'Cần kiểm tra',
                    badgeClass: Number(summary.active_rooms || 0) === Number(summary.total_rooms || 0) ? 'bg-success' : 'bg-warning text-dark',
                    icon: 'fa-solid fa-door-open',
                    iconStyle: 'background: linear-gradient(135deg,#27d79a,#15a86f); color:#fff;'
                },
                {
                    label: 'Máy quét vé',
                    desc: `${summary.today_checkins || 0} vé đã check-in hôm nay`,
                    status: Number(summary.today_checkins || 0) > 0 ? 'Đang ghi nhận' : 'Chưa có lượt',
                    badgeClass: 'bg-info',
                    icon: 'fa-solid fa-qrcode',
                    iconStyle: 'background: linear-gradient(135deg,#35d0ff,#3366ff); color:#fff;'
                },
                {
                    label: 'Suất cuối tuần',
                    desc: `${summary.weekend_shows || 0} suất chiếu cuối tuần này`,
                    status: `${summary.weekend_shows || 0} suất`,
                    badgeClass: 'bg-warning text-dark',
                    icon: 'fa-solid fa-fire',
                    iconStyle: 'background: linear-gradient(135deg,#ffd166,#ff8a00); color:#17120a;'
                },
            ];

            this.bookings = (data.recent_bookings || []).map((booking, index) => ({
                id: booking.id,
                name: booking.name || 'Khách hàng',
                movie: `${booking.movie || 'Chưa có vé'} - ${booking.ticket_count || 0} vé`,
                price: this.formatVND(booking.price),
                time: this.timeLabel(booking.time),
                iconStyle: bookingIconStyles[index % bookingIconStyles.length],
            }));

            this.popularMovies = data.popular_movies || [];
        },
    }
}
</script>
<style></style>
