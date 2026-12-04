<template>
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header mt-2">
                    <h4 class="fw-bold text-primary">Báo cáo vận hành sâu</h4>
                </div>
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-lg-5 col-md-6">
                            <label>Từ ngày</label>
                            <input v-model="search.begin" type="date" class="form-control mt-2">
                        </div>
                        <div class="col-lg-5 col-md-6">
                            <label>Đến ngày</label>
                            <input v-model="search.end" type="date" class="form-control mt-2">
                        </div>
                        <div class="col-lg-2 col-md-12">
                            <button class="btn btn-primary w-100" @click="loadData">Thống kê</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row row-cols-1 row-cols-md-4 g-3 mb-3">
        <div class="col">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">Tỷ lệ lấp đầy</div>
                    <h3 class="mb-0">{{ summary.ty_le_lap_day || 0 }}%</h3>
                    <small>{{ summary.ghe_da_ban || 0 }}/{{ summary.tong_ghe || 0 }} ghế</small>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">Doanh thu vé</div>
                    <h3 class="mb-0 text-success">{{ formatVND(summary.doanh_thu_ve) }}</h3>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">Số suất</div>
                    <h3 class="mb-0 text-primary">{{ summary.so_suat || 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">Giảm giá voucher</div>
                    <h3 class="mb-0 text-warning">{{ formatVND(summary.tong_giam_gia_voucher) }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header">
                    <strong>Lấp đầy theo suất</strong>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle">
                            <thead class="table-light">
                                <tr class="text-center table-warning">
                                    <th>Ngày</th>
                                    <th>Giờ</th>
                                    <th>Phim</th>
                                    <th>Phòng</th>
                                    <th>Lấp đầy</th>
                                    <th>Doanh thu vé</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in data.occupancy_by_show" :key="item.id_suat_chieu">
                                    <td class="text-center">{{ item.ngay_chieu }}</td>
                                    <td class="text-center">{{ item.thoi_gian_bat_dau }}</td>
                                    <td>{{ item.ten_phim }}</td>
                                    <td>{{ item.ten_phong }}</td>
                                    <td>
                                        <div class="d-flex justify-content-between">
                                            <span>{{ item.ghe_da_ban }}/{{ item.tong_ghe }}</span>
                                            <strong>{{ item.ty_le_lap_day }}%</strong>
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar bg-success" :style="{ width: progressWidth(item.ty_le_lap_day) }"></div>
                                        </div>
                                    </td>
                                    <td class="text-end">{{ formatVND(item.doanh_thu_ve) }}</td>
                                </tr>
                                <tr v-if="data.occupancy_by_show.length === 0">
                                    <td colspan="6" class="text-center text-muted py-4">Chưa có dữ liệu</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header">
                    <strong>Doanh thu theo phim</strong>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead class="table-light">
                                <tr class="text-center table-warning">
                                    <th>Phim</th>
                                    <th>Vé</th>
                                    <th>Doanh thu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in data.revenue_by_movie" :key="item.id_phim">
                                    <td>{{ item.ten_phim }}</td>
                                    <td class="text-center">{{ item.so_ve }}</td>
                                    <td class="text-end">{{ formatVND(item.doanh_thu_ve) }}</td>
                                </tr>
                                <tr v-if="data.revenue_by_movie.length === 0">
                                    <td colspan="3" class="text-center text-muted py-4">Chưa có dữ liệu</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <strong>Lấp đầy theo phòng</strong>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead class="table-light">
                                <tr class="text-center table-warning">
                                    <th>Phòng</th>
                                    <th>Suất</th>
                                    <th>Ghế bán</th>
                                    <th>Lấp đầy</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in data.occupancy_by_room" :key="item.ten_phong">
                                    <td>{{ item.ten_phong }}</td>
                                    <td class="text-center">{{ item.so_suat }}</td>
                                    <td class="text-center">{{ item.ghe_da_ban }}/{{ item.tong_ghe }}</td>
                                    <td class="text-center">{{ item.ty_le_lap_day }}%</td>
                                </tr>
                                <tr v-if="data.occupancy_by_room.length === 0">
                                    <td colspan="4" class="text-center text-muted py-4">Chưa có dữ liệu</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <strong>Lấp đầy theo phim</strong>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead class="table-light">
                                <tr class="text-center table-warning">
                                    <th>Phim</th>
                                    <th>Suất</th>
                                    <th>Ghế bán</th>
                                    <th>Lấp đầy</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in data.occupancy_by_movie" :key="item.ten_phim">
                                    <td>{{ item.ten_phim }}</td>
                                    <td class="text-center">{{ item.so_suat }}</td>
                                    <td class="text-center">{{ item.ghe_da_ban }}/{{ item.tong_ghe }}</td>
                                    <td class="text-center">{{ item.ty_le_lap_day }}%</td>
                                </tr>
                                <tr v-if="data.occupancy_by_movie.length === 0">
                                    <td colspan="4" class="text-center text-muted py-4">Chưa có dữ liệu</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <strong>Hiệu quả voucher</strong>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead class="table-light">
                                <tr class="text-center table-warning">
                                    <th>Voucher</th>
                                    <th>Đơn</th>
                                    <th>Giảm giá</th>
                                    <th>Doanh thu/giam</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in data.voucher_effectiveness" :key="item.id_voucher">
                                    <td>{{ item.ma_code }}</td>
                                    <td class="text-center">{{ item.so_don }}</td>
                                    <td class="text-end">{{ formatVND(item.tong_giam_gia) }}</td>
                                    <td class="text-center">{{ item.doanh_thu_tren_giam_gia }}</td>
                                </tr>
                                <tr v-if="data.voucher_effectiveness.length === 0">
                                    <td colspan="4" class="text-center text-muted py-4">Chưa có voucher được dùng</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">
                    <strong>Top khách hàng</strong>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered">
                            <thead class="table-light">
                                <tr class="text-center table-warning">
                                    <th>Khách hàng</th>
                                    <th>Đơn</th>
                                    <th>Tổng chi tiêu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in data.top_customers" :key="item.id_khach_hang">
                                    <td>
                                        <strong>{{ item.ho_va_ten }}</strong>
                                        <div class="text-muted small">{{ item.email }}</div>
                                    </td>
                                    <td class="text-center">{{ item.so_don }}</td>
                                    <td class="text-end">{{ formatVND(item.tong_chi_tieu) }}</td>
                                </tr>
                                <tr v-if="data.top_customers.length === 0">
                                    <td colspan="3" class="text-center text-muted py-4">Chưa có dữ liệu</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from 'axios';
import { reportDateError, reportServerError } from '../../../../utils/report-dates';
import apiUrl from '../../../../utils/api';

const toDateInput = (date) => date.toISOString().slice(0, 10);

export default {
    data() {
        const end = new Date();
        const begin = new Date();
        begin.setDate(end.getDate() - 30);

        return {
            search: {
                begin: toDateInput(begin),
                end: toDateInput(end),
            },
            summary: {},
            data: {
                occupancy_by_show: [],
                occupancy_by_room: [],
                occupancy_by_movie: [],
                revenue_by_movie: [],
                voucher_effectiveness: [],
                top_customers: [],
            },
        };
    },
    mounted() {
        this.loadData();
    },
    methods: {
        loadData() {
            const validationError = reportDateError(this.search);
            if (validationError) { this.$toast.error(validationError); return; }
            axios
                .post(apiUrl('admin/thong-ke/van-hanh-sau'), this.search, {
                    headers: {
                        Authorization: 'Bearer ' + localStorage.getItem('key_admin'),
                    },
                })
                .then((res) => {
                    if (!res.data.status) {
                        this.$toast.error(res.data.message);
                        return;
                    }

                    this.data = {
                        ...this.data,
                        ...(res.data.data || {}),
                    };
                    this.summary = this.data.summary || {};
                })
                .catch((error) => this.$toast.error(reportServerError(error)));
        },
        formatVND(value) {
            return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(Number(value || 0));
        },
        progressWidth(value) {
            const percent = Math.max(0, Math.min(100, Number(value || 0)));
            return `${percent}%`;
        },
    },
};
</script>

<style scoped>
.progress {
    background: #eef2f7;
}
</style>
