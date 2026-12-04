<template>
    <div class="card border-top border-0 border-4 border-info">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-lg-3 col-md-6">
                    <label for="">Từ ngày</label>
                    <input v-model="filterDate.begin" type="date" class="form-control mt-2 mb-2 w-100">
                </div>
                <div class="col-lg-3 col-md-6">
                    <label for="">Đến ngày</label>
                    <input v-model="filterDate.end" type="date" class="form-control mt-2 mb-2">
                </div>
                <div class="col-lg-4 col-md-12">
                    <label for="maHoaDonSearch">Mã hóa đơn</label>
                    <div class="input-group mt-2 mb-2 order-search-input">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input
                            id="maHoaDonSearch"
                            v-model="searchQuery"
                            type="text"
                            class="form-control"
                            placeholder="Nhập mã hóa đơn cần tìm...">
                    </div>
                </div>
                <div class="col-lg-1 col-md-12">
                    <label for="">&nbsp;</label>
                    <button type="button" class="btn btn-primary w-100" @click="orderPage = 1; getDonHang()">Lọc</button>
                </div>
                <div class="col-lg-1 col-md-12">
                    <label for="">&nbsp;</label>
                    <button type="button" class="btn btn-secondary w-100" @click="resetFilters">Đặt Lại</button>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-top border-0 border-4 border-success">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mt-2">DANH SÁCH ĐƠN ĐẶT HÀNG</h5>
            <span class="badge bg-primary">{{ totalDonHang }} đơn</span>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="align-middle">
                        <tr class="text-center table-success">
                            <th class="align-middle">#</th>
                            <th style="width: 150px;">Mã Hóa Đơn</th>
                            <th>Tên Khách Hàng</th>
                            <th>Tổng Tiền</th>
                            <th>Giảm Giá</th>
                            <th>Tiền Thực Nhận</th>
                            <th>Ngày Đặt</th>
                            <th>Trạng thái</th>
                            <th>Chi Tiết</th>
                            <th class="order-action-header">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-if="list_don_hang.length === 0">
                            <td colspan="10" class="text-center text-secondary py-4">
                                Không tìm thấy đơn hàng với mã hóa đơn đã nhập.
                            </td>
                        </tr>
                        <template v-for="(value, index) in paginatedDonHang" :key="value.id || index">
                            <tr class="align-middle">
                                <td class="align-middle text-center">{{ (orderPage - 1) * pageSize + index + 1 }}</td>
                                <td class="align-middle">{{ value.ma_don_hang }}</td>
                                <td class="align-middle">{{ value.ten_khach_hang }}</td>
                                <td class="align-middle text-end">{{ formatVND(value.tong_tien) }}</td>
                                <td class="align-middle text-end">{{ formatVND(value.giam_gia) }}</td>
                                <td class="align-middle text-end">{{ formatVND(value.tien_thuc_nhan) }}</td>
                                <td class="align-middle text-center">{{ value.ngay_dat }}</td>

                                <td class="align-middle text-center" style="width: 130px;">
                                    <button
                                        v-if="value.is_thanh_toan == 0"
                                        class="btn btn-warning btn-sm w-100 text-light">
                                        Chờ Thanh Toán
                                    </button>

                                    <button
                                        v-else
                                        class="btn btn-success btn-sm w-100">
                                        Đã Thanh Toán
                                    </button>
                                </td>

                                <td class="align-middle text-center">
                                    <button
                                        v-on:click="getChiTietDichVu(value.id)"
                                        class="btn btn-info w-100 btn-sm me-2 px-0"
                                        data-bs-toggle="modal"
                                        data-bs-target="#chiTietModal"
                                        style="color: white;">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </td>

                                <td class="align-middle action-col">
                                    <div class="order-action-group">
                                        <button
                                            v-if="value.is_thanh_toan == 0"
                                            v-on:click="capNhatThanhToan(value)"
                                            class="btn btn-success btn-sm order-action-btn"
                                            title="Cập nhật đã thanh toán">
                                            <i class="fa-solid fa-check"></i>
                                        </button>

                                        <a
                                            v-if="value.is_thanh_toan != 0"
                                            target="_blank"
                                            :href="`/admin/in-ve/` + value.ma_don_hang"
                                            class="btn btn-secondary btn-sm order-action-btn"
                                            title="In vé">
                                            <i class="fa-solid fa-print"></i>
                                        </a>
                                        <button
                                            v-else
                                            type="button"
                                            class="btn btn-secondary btn-sm order-action-btn"
                                            disabled
                                            title="Chỉ in vé sau khi đơn hàng đã thanh toán">
                                            <i class="fa-solid fa-print"></i>
                                        </button>

                                        <button
                                            v-on:click="Object.assign(don_huy, value)"
                                            class="btn btn-danger btn-sm order-action-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#huyModal"
                                            title="Hủy đơn">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <AdminPagination :total="totalDonHang" :page-size="pageSize" v-model:page="orderPage" />
        </div>
    </div>

    <div class="card border-top border-0 border-4 border-danger">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mt-2">DANH SÁCH VÉ ĐÃ HỦY</h5>
            <span class="badge bg-danger">{{ list_ve_huy.length }} vé</span>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="align-middle">
                        <tr class="text-center table-danger">
                            <th class="align-middle">#</th>
                            <th>Mã Hóa Đơn</th>
                            <th>Mã Vé</th>
                            <th>Khách Hàng</th>
                            <th>Phim</th>
                            <th>Ghế</th>
                            <th>Phòng</th>
                            <th>Suất Chiếu</th>
                            <th>Giá Vé</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-if="list_ve_huy.length === 0">
                            <td colspan="10" class="text-center text-secondary py-4">
                                Chưa có vé đã hủy trong khoảng lọc.
                            </td>
                        </tr>
                        <tr v-for="(value, index) in paginatedVeHuy" :key="value.id || index" class="align-middle">
                            <td class="text-center">{{ (canceledPage - 1) * pageSize + index + 1 }}</td>
                            <td>{{ value.ma_don_hang }}</td>
                            <td>{{ value.ma_ve }}</td>
                            <td>{{ value.ten_khach_hang }}</td>
                            <td>{{ value.ten_phim }}</td>
                            <td class="text-center">Ghế {{ value.ten_ghe }}</td>
                            <td class="text-center">{{ value.ten_phong }}</td>
                            <td class="text-center">{{ value.ngay_chieu }} - {{ value.thoi_gian_bat_dau }}</td>
                            <td class="text-end">{{ formatVND(value.gia_ve) }}</td>
                            <td class="text-center">
                                <span class="badge bg-danger">Đã hủy</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AdminPagination :total="list_ve_huy.length" :page-size="pageSize" v-model:page="canceledPage" />
        </div>
    </div>

    <!-- Modal xem chi tiết -->
    <div class="modal fade" id="chiTietModal" tabindex="-1" aria-labelledby="chiTietModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="chiTietModalLabel">Chi tiết đơn hàng</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="row">
                        <div class="col-lg-5">
                            <div class="table-responsive">
                                <table class="table table-bordered table-stripped">
                                    <thead>
                                        <tr class="text-center">
                                            <th>#</th>
                                            <th>Dịch Vụ</th>
                                            <th>Số Lượng</th>
                                            <th>Đơn Giá</th>
                                            <th>Thành Tiền</th>
                                            <th>Trạng Thái</th>
                                            <th>Ghi Chú</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template v-for="(value, index) in list_dich_vu" :key="index">
                                            <tr>
                                                <td class="text-center align-middle">{{ index + 1 }}</td>
                                                <td class="align-middle">{{ value.ten_dich_vu }}</td>
                                                <td class="text-center align-middle">{{ value.so_luong || 1 }}</td>
                                                <td class="text-center align-middle">{{ formatVND(value.don_gia || value.gia) }}</td>
                                                <td class="text-center align-middle">{{ formatVND(value.thanh_tien || value.gia) }}</td>
                                                <td class="text-center align-middle" style="min-width: 150px;">
                                                    <select
                                                        class="form-select form-select-sm"
                                                        :value="Number(value.trang_thai_chuan_bi || 0)"
                                                        @change="capNhatTrangThaiDichVu(value, $event.target.value)"
                                                    >
                                                        <option v-for="status in serviceStatuses" :key="status.value" :value="status.value">
                                                            {{ status.label }}
                                                        </option>
                                                    </select>
                                                </td>
                                                <td class="align-middle">{{ value.ghi_chu }}</td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="col-lg-7">
                            <div class="table-responsive">
                                <table class="table table-bordered table-stripped">
                                    <thead>
                                        <tr class="text-center">
                                            <th>#</th>
                                            <th>Tên Ghế</th>
                                            <th>Tên Phim</th>
                                            <th>Suất Chiếu</th>
                                            <th>Giá Vé</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template v-for="(value, index) in list_ve" :key="index">
                                            <tr>
                                                <td class="text-center align-middle">{{ index + 1 }}</td>
                                                <td class="align-middle">Ghế {{ value.ten_ghe }}</td>
                                                <td class="text-center align-middle">{{ value.ten_phim }}</td>
                                                <td class="text-center align-middle">
                                                    {{ value.ngay_chieu }} - {{ value.thoi_gian_bat_dau }}
                                                </td>
                                                <td class="text-center align-middle">{{ formatVND(value.gia_ve) }}</td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal hủy đơn hàng -->
    <div class="modal fade" id="huyModal" tabindex="-1" aria-labelledby="huyModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="huyModalLabel">Hủy Đơn Hàng</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-warning border-0 bg-warning alert-dismissible fade show py-2">
                        <div class="d-flex align-items-center">
                            <div class="font-35 text-dark">
                                <i class="bx bx-info-circle"></i>
                            </div>
                            <div class="ms-3">
                                <h6 class="mb-0 text-dark">Cảnh Báo</h6>
                                <div class="text-dark">
                                    <span>
                                        Bạn muốn xóa hóa đơn đơn hàng
                                        <b>{{ don_huy.ma_don_hang }}</b>
                                        này
                                    </span>
                                    <br>
                                    <span>
                                        <b>Lưu ý:</b> Điều này không thể hoàn tác!
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button
                        type="button"
                        class="btn btn-danger"
                        v-on:click="xoaDonHang()"
                        data-bs-dismiss="modal">
                        Xác Nhận
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from 'axios';
import apiUrl from '../../../utils/api';

export default {
    data() {
        return {
            list_don_hang: [],
            list_dich_vu: [],
            list_ve: [],
            list_ve_huy: [],
            totalDonHang: 0,
            serviceStatuses: [
                { value: 0, label: 'Chờ chuẩn bị' },
                { value: 1, label: 'Đang chuẩn bị' },
                { value: 2, label: 'Đã chuẩn bị' },
                { value: 3, label: 'Đã nhận' },
            ],
            don_huy: {},
            searchQuery: '',
            searchTimer: null,
            orderPage: 1,
            canceledPage: 1,
            pageSize: 50,
            filterDate: {
                begin: '',
                end: '',
            },
            autoRefreshTimer: null,
        }
    },

    computed: {
        filteredDonHang() {
            return this.list_don_hang;
        },
        paginatedDonHang() {
            return this.list_don_hang;
        },
        paginatedVeHuy() {
            const start = (this.canceledPage - 1) * this.pageSize;
            return this.list_ve_huy.slice(start, start + this.pageSize);
        },
    },

    watch: {
        searchQuery() {
            this.orderPage = 1;
            clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(() => this.getDonHang(), 300);
        },
        orderPage() {
            this.getDonHang();
        },
        totalDonHang() {
            const totalPages = Math.max(1, Math.ceil(this.totalDonHang / this.pageSize));
            if (this.orderPage > totalPages) {
                this.orderPage = totalPages;
            }
        },
        list_ve_huy() {
            const totalPages = Math.max(1, Math.ceil(this.list_ve_huy.length / this.pageSize));
            if (this.canceledPage > totalPages) {
                this.canceledPage = totalPages;
            }
        },
    },

    mounted() {
        this.getDonHang();
        this.autoRefreshTimer = setInterval(() => {
            this.getDonHang(true);
        }, 30000);
    },

    beforeUnmount() {
        if (this.autoRefreshTimer) {
            clearInterval(this.autoRefreshTimer);
        }
        clearTimeout(this.searchTimer);
    },

    methods: {
        normalizeText(value) {
            return String(value || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/đ/g, 'd');
        },

        resetFilters() {
            this.searchQuery = '';
            this.filterDate = {
                begin: '',
                end: '',
            };
            this.orderPage = 1;
            this.getDonHang();
        },

        filterParams() {
            const params = {};
            if (this.filterDate.begin) {
                params.begin = this.filterDate.begin;
            }
            if (this.filterDate.end) {
                params.end = this.filterDate.end;
            }
            params.page = this.orderPage;
            params.per_page = this.pageSize;
            if (this.searchQuery.trim()) {
                params.search = this.searchQuery.trim();
            }
            return params;
        },

        formatVND(number) {
            return new Intl.NumberFormat("vi-VI", {
                style: "currency",
                currency: "VND"
            }).format(number || 0);
        },

        getDonHang(silent = false) {
            axios.get(apiUrl('admin/don-hang/get-data'), {
                params: this.filterParams(),
                headers: {
                    Authorization: "Bearer " + localStorage.getItem('key_admin')
                }
            })
                .then((res) => {
                    if (res.data.status) {
                        this.list_don_hang = Array.isArray(res.data.data) ? res.data.data : [];
                        this.totalDonHang = Number(res.data.total ?? this.list_don_hang.length);
                        this.list_ve_huy = res.data.data_ve_huy || [];
                        const expiredCancelledTickets = Number(res.data.expired_cancelled_tickets || 0);
                        if (!silent && expiredCancelledTickets > 0) {
                            this.$toast.warning(`${expiredCancelledTickets} vé quá hạn thanh toán đã chuyển sang danh sách vé đã hủy.`);
                        }
                    } else {
                        if (!silent) {
                            this.$toast.error(res.data.message);
                        }
                    }
                })
                .catch((res) => {
                    if (silent) {
                        return;
                    }
                    const errors = res?.response?.data?.errors;
                    if (errors) {
                        Object.values(errors).forEach((v) => {
                            this.$toast.error(v[0]);
                        });
                    } else {
                        this.$toast.error("Không thể tải danh sách đơn hàng!");
                    }
                });
        },

        getChiTietDichVu(id) {
            axios.get(apiUrl('admin/don-hang/chi-tiet-dich-vu/' + id), {
                headers: {
                    Authorization: "Bearer " + localStorage.getItem('key_admin')
                }
            })
                .then((res) => {
                    if (res.data.status) {
                        this.list_dich_vu = res.data.data_dich_vu;
                        this.list_ve = res.data.data_ve;
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v) => {
                        this.$toast.error(v[0]);
                    });
                });
        },

        capNhatTrangThaiDichVu(item, status) {
            axios.post(apiUrl('admin/don-hang/dich-vu/cap-nhat-trang-thai'), {
                id: item.id,
                trang_thai_chuan_bi: Number(status),
            }, {
                headers: {
                    Authorization: "Bearer " + localStorage.getItem('key_admin')
                }
            })
                .then((res) => {
                    if (res.data.status) {
                        item.trang_thai_chuan_bi = Number(res.data.data.trang_thai_chuan_bi);
                        item.trang_thai_chuan_bi_label = res.data.data.trang_thai_chuan_bi_label;
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    const errors = res?.response?.data?.errors;
                    if (errors) {
                        Object.values(errors).forEach((v) => {
                            this.$toast.error(v[0]);
                        });
                    } else {
                        this.$toast.error("Không thể cập nhật trạng thái dịch vụ!");
                    }
                });
        },

        capNhatThanhToan(value) {
            axios.post(apiUrl('admin/don-hang/cap-nhat-thanh-toan/' + value.id), {}, {
                headers: {
                    Authorization: "Bearer " + localStorage.getItem('key_admin')
                }
            })
                .then((res) => {
                    if (res.data.status) {
                        this.$toast.success(res.data.message || "Cập nhật thanh toán thành công!");
                        value.is_thanh_toan = 1;
                    } else {
                        this.$toast.error(res.data.message || "Cập nhật thanh toán thất bại!");
                        this.getDonHang();
                    }
                })
                .catch(() => {
                    this.$toast.error("Cập nhật thanh toán thất bại!");
                });
        },

        xoaDonHang() {
            axios.post(apiUrl('admin/don-hang/huy/' + this.don_huy.id), {}, {
                headers: {
                    Authorization: "Bearer " + localStorage.getItem('key_admin')
                }
            })
                .then((res) => {
                    if (res.data.status) {
                        this.$toast.success(res.data.message);
                        this.getDonHang();
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch(() => {
                    this.$toast.error("Xóa đơn hàng thất bại!");
                });
        },
    }
}
</script>

<style scoped>
.order-action-header {
    min-width: 132px;
    text-align: right;
}

.action-col {
    min-width: 132px;
    text-align: right;
    white-space: nowrap;
}

.order-action-group {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    width: 100%;
}

.order-action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    min-width: 34px;
    height: 34px;
    padding: 0;
    border-radius: 999px;
    line-height: 1;
}

.order-search-input .input-group-text {
    min-width: 42px;
    justify-content: center;
}
</style>
