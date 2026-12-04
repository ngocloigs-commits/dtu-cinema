<template>
    <div class="row">
        <div class="col-lg-12">
            <div class="card radius-10 border-top border-0 border-3 border-info">
                <div class="card-header d-flex justify-content-between">
                    <h4 class="mt-2"><b>DANH SÁCH SUẤT CHIẾU</b></h4>
                    <div>
                        <button class="btn btn-success me-2" data-bs-toggle="modal"
                            data-bs-target="#createAllTicketsModal"
                            :disabled="ticketCreatableSuatChieu.length === 0 || bulkCreatingTickets">
                            <i class="fa-solid fa-ticket me-1"></i>
                            Tự động tạo tất cả vé
                        </button>
                        <button class="btn btn-danger me-2" data-bs-toggle="modal" data-bs-target="#deleteAllModal"
                            :disabled="list_suat_chieu.length === 0">
                            Xóa tất cả
                        </button>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                            Thêm Suất Chiếu
                        </button>
                    </div>
                </div>
                <div class="card-body table-responsive">
                    <div class="row g-2 align-items-center mb-3">
                        <div class="col-lg-5 col-md-8">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input v-model="searchQuery" type="text" class="form-control"
                                    placeholder="Tìm theo phim, phòng, ngày, giờ chiếu...">
                            </div>
                        </div>
                        <div class="col-lg-7 col-md-4 text-md-end">
                            <span class="badge bg-primary">{{ filteredSuatChieu.length }} / {{ activeSuatChieu.length }} suất chiếu</span>
                        </div>
                    </div>
                    <!-- <div class="input-group mb-3">
                        <input type="text" class="form-control" placeholder="Tìm kiếm khách hàng...">
                        <button class="btn btn-success input-group-text" style="width: 155px;">Tìm
                            kiếm</button>
                    </div> -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr class="bg-primary text-light text-nowrap">
                                    <th class="text-center">#</th>
                                    <th class="text-center">Tên Phim</th>
                                    <th class="text-center">Phòng Chiếu</th>
                                    <th class="text-center">Ngày Chiếu</th>
                                    <th class="text-center">Giờ Bắt Đầu</th>
                                    <th class="text-center">Giờ Kết Thúc</th>
                                    <th class="text-center">Tình Trạng</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="filteredSuatChieu.length === 0">
                                    <td colspan="8" class="text-center text-secondary py-4">
                                        Không tìm thấy suất chiếu phù hợp.
                                    </td>
                                </tr>
                                <tr class="text-nowrap" v-for="(item, index) in paginatedSuatChieu" :key="item.id || index">
                                    <th class="align-middle text-center">{{ (currentPage - 1) * pageSize + index + 1 }}</th>
                                    <td class="align-middle">{{ item.ten_phim }}</td>
                                    <td class="align-middle text-center">{{ item.ten_phong }}</td>
                                    <td class="align-middle text-center">{{ item.ngay_chieu }}</td>
                                    <td class="align-middle text-center">{{ item.thoi_gian_bat_dau }}</td>
                                    <td class="align-middle text-center">{{ item.thoi_gian_ket_thuc }}</td>
                                    <td class="align-middle text-center">
                                        <button :class="['btn', statusButtonClass(item), 'w-100']">
                                            {{ statusLabel(item) }}
                                        </button>
                                    </td>
                                    <td class="align-middle text-center" style="width: 200px;">
                                        <button class="btn btn-primary me-2" data-bs-toggle="modal"
                                            data-bs-target="#createModal"
                                            v-on:click="setSuatChieuSelected(item)">
                                            Tạo Vé
                                        </button>
                                        <button class="btn btn-info text-light me-2" data-bs-toggle="modal"
                                            data-bs-target="#updateModal"
                                            v-on:click="Object.assign(update_suat_chieu, item)">
                                            Cập nhật
                                        </button>
                                        <button class="btn btn-danger" data-bs-toggle="modal"
                                            data-bs-target="#deleteModal"
                                            v-on:click="Object.assign(delete_suat_chieu, item)">
                                            Hủy
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <AdminPagination :total="filteredSuatChieu.length" :page-size="pageSize" v-model:page="currentPage" />
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-lg-12">
            <div class="card radius-10 border-top border-0 border-3 border-danger">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h4 class="mt-2 mb-0"><b>DANH SÁCH SUẤT CHIẾU ĐÃ HỦY</b></h4>
                    <span class="badge bg-danger">{{ filteredCancelledSuatChieu.length }} / {{ cancelledSuatChieu.length }} suất đã hủy</span>
                </div>
                <div class="card-body table-responsive">
                    <p class="text-muted mb-3">
                        Các suất chiếu đã hủy sẽ tự động xóa khỏi hệ thống sau 3 ngày.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr class="bg-danger text-light text-nowrap">
                                    <th class="text-center">#</th>
                                    <th class="text-center">Tên Phim</th>
                                    <th class="text-center">Phòng Chiếu</th>
                                    <th class="text-center">Ngày Chiếu</th>
                                    <th class="text-center">Giờ Bắt Đầu</th>
                                    <th class="text-center">Giờ Kết Thúc</th>
                                    <th class="text-center">Hủy lúc</th>
                                    <th class="text-center">Tình Trạng</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="filteredCancelledSuatChieu.length === 0">
                                    <td colspan="8" class="text-center text-secondary py-4">
                                        Chưa có suất chiếu đã hủy.
                                    </td>
                                </tr>
                                <tr class="text-nowrap" v-for="(item, index) in paginatedCancelledSuatChieu"
                                    :key="`cancelled-${item.id || index}`">
                                    <th class="align-middle text-center">{{ (cancelledCurrentPage - 1) * pageSize + index + 1 }}</th>
                                    <td class="align-middle">{{ item.ten_phim }}</td>
                                    <td class="align-middle text-center">{{ item.ten_phong }}</td>
                                    <td class="align-middle text-center">{{ item.ngay_chieu }}</td>
                                    <td class="align-middle text-center">{{ item.thoi_gian_bat_dau }}</td>
                                    <td class="align-middle text-center">{{ item.thoi_gian_ket_thuc }}</td>
                                    <td class="align-middle text-center">{{ formatDateTime(item.updated_at) }}</td>
                                    <td class="align-middle text-center">
                                        <button class="btn btn-danger w-100">
                                            Đã Hủy
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <AdminPagination :total="filteredCancelledSuatChieu.length" :page-size="pageSize"
                        v-model:page="cancelledCurrentPage" />
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Thêm Mới -->
    <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Thêm Suất Chiếu Mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phim</label>
                            <select v-model="create_suat_chieu.id_phim" class="form-select">
                                <option v-for="(item, index) in list_phim" :key="index" :value="item.id">
                                    {{ item.ten_phim }}
                                </option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phòng Chiếu</label>
                            <select v-model="create_suat_chieu.id_phong_chieu" class="form-select">
                                <option v-for="(item, index) in list_phong_chieu" :key="index" :value="item.id">
                                    {{ item.ten_phong }}
                                </option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Giờ Bắt Đầu</label>
                            <input v-model="create_suat_chieu.thoi_gian_bat_dau" type="time" class="form-control" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Giờ Kết Thúc</label>
                            <input v-model="create_suat_chieu.thoi_gian_ket_thuc" type="time" class="form-control" readonly />
                            <small class="text-muted">Tự động tính theo thời lượng phim.</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Ngày Chiếu</label>
                            <input v-model="create_suat_chieu.ngay_chieu" type="date" class="form-control" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tình Trạng</label>
                            <select v-model="create_suat_chieu.tinh_trang" class="form-select">
                                <option value="1">Hoạt Động</option>
                                <option value="2">Tạm Tắt</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
                    </button>
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal" @click="addSuatChieu()">
                        Thêm mới
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Cập Nhật -->
    <div class="modal fade" id="updateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cập Nhật Thông Tin Suất Chiếu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phim</label>
                            <select v-model="update_suat_chieu.id_phim" class="form-select">
                                <option value="0">Chọn phim</option>
                                <option v-for="(item, index) in list_phim" :key="index" :value="item.id">
                                    {{ item.ten_phim }}
                                </option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phòng Chiếu</label>
                            <select v-model="update_suat_chieu.id_phong_chieu" class="form-select">
                                <option value="0">Chọn phòng chiếu</option>
                                <option v-for="(item, index) in list_phong_chieu" :key="index" :value="item.id">
                                    {{ item.ten_phong }}
                                </option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Giờ Bắt Đầu</label>
                            <input v-model="update_suat_chieu.thoi_gian_bat_dau" type="time" class="form-control" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Giờ Kết Thúc</label>
                            <input v-model="update_suat_chieu.thoi_gian_ket_thuc" type="time" class="form-control" readonly />
                            <small class="text-muted">Tự động tính theo thời lượng phim.</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Ngày Chiếu</label>
                            <input v-model="update_suat_chieu.ngay_chieu" type="date" class="form-control" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tình Trạng</label>
                            <select v-model="update_suat_chieu.tinh_trang" class="form-select">
                                <option value="1">Hoạt Động</option>
                                <option value="2">Tạm Tắt</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
                    </button>
                    <button type="button" class="btn btn-success" data-bs-dismiss="modal" @click="updateSuatChieu()">
                        Cập nhật
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Hủy -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Hủy Suất Chiếu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger" role="alert">
                        Bạn có chắc chắn muốn hủy suất chiếu phim
                        <strong>{{ delete_suat_chieu.ten_phim }}</strong> vào ngày <strong>{{
                            delete_suat_chieu.ngay_chieu }}</strong>?
                        <p class="mt-2 mb-0">
                            Suất chiếu đã hủy sẽ nằm trong danh sách bên dưới và tự động xóa sau 3 ngày.
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
                    </button>
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" @click="deleteSuatChieu()">
                        Xác nhận
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Xóa Tất Cả -->
    <div class="modal fade" id="deleteAllModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Xóa Tất Cả Suất Chiếu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger" role="alert">
                        Bạn có chắc chắn muốn xóa toàn bộ <strong>{{ list_suat_chieu.length }}</strong>
                        suất chiếu không? Tất cả vé thuộc các suất chiếu này cũng sẽ bị xóa.
                    </div>
                    <label class="form-label fw-bold">Nhap XOA_TOAN_BO de xac nhan</label>
                    <input v-model="deleteAllConfirmText" type="text" class="form-control" autocomplete="off">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
                    </button>
                    <button
                        type="button"
                        class="btn btn-danger"
                        data-bs-dismiss="modal"
                        :disabled="deleteAllConfirmText !== 'XOA_TOAN_BO'"
                        @click="deleteAllSuatChieu()">
                        Xác nhận
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tạo Vé -->
    <div class="modal fade" id="createModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tạo Vé Cho Suất Chiếu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger" role="alert">
                        Bạn có chắc chắn muốn tạo vé cho phim
                        <strong>{{ create_ve_suat_chieu.ten_phim }}</strong> vào ngày <strong>{{
                            create_ve_suat_chieu.ngay_chieu }}</strong>?
                        <p class="mt-2 mb-0">
                            Số vé sẽ dựa trên toàn bộ ghế của phòng
                            <strong>{{ create_ve_suat_chieu.ten_phong }}</strong>.
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
                    </button>
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" @click="taoVeAuto">
                        Xác nhận
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tạo Tất Cả Vé -->
    <div class="modal fade" id="createAllTicketsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tự động tạo tất cả vé</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info" role="alert">
                        Bạn có chắc chắn muốn tự động tạo/bổ sung vé cho toàn bộ
                        <strong>{{ ticketCreatableSuatChieu.length }}</strong> suất chiếu đang hoạt động?
                        <p class="mt-2 mb-0">
                            Hệ thống sẽ dựa trên toàn bộ ghế của từng phòng chiếu, bổ sung vé còn thiếu và không tạo
                            trùng vé cho các ghế đã có.
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
                    </button>
                    <button type="button" class="btn btn-success" data-bs-dismiss="modal"
                        :disabled="bulkCreatingTickets" @click="taoVeAutoTatCa">
                        <i class="fa-solid fa-ticket me-1"></i>
                        Xác nhận tạo vé
                    </button>
                </div>
            </div>
        </div>
    </div>

</template>
<script>
import axios from 'axios';
import apiUrl from '../../../utils/api'
import { matchesSearch } from '../../../utils/search';

const emptyCreateSuatChieu = () => ({
    id_phim: "",
    id_phong_chieu: "",
    ngay_chieu: "",
    thoi_gian_bat_dau: "",
    thoi_gian_ket_thuc: "",
    tinh_trang: "1",
    ten_phim: "",
    ten_phong: ""
});

export default {
    data() {
        return {
            list_suat_chieu: [],
            list_phim: [],
            list_phong_chieu: [],
            searchQuery: '',
            currentPage: 1,
            cancelledCurrentPage: 1,
            pageSize: 50,
            deleteAllConfirmText: '',
            bulkCreatingTickets: false,
            update_suat_chieu: {
                id: "",
                id_phim: "",
                id_phong_chieu: "",
                ngay_chieu: "",
                thoi_gian_bat_dau: "",
                thoi_gian_ket_thuc: "",
                tinh_trang: "",
                ten_phim: "",
                ten_phong: ""
            },
            delete_suat_chieu: {
                id: "",
                id_phim: "",
                id_phong_chieu: "",
                ngay_chieu: "",
                thoi_gian_bat_dau: "",
                thoi_gian_ket_thuc: "",
                tinh_trang: "",
                ten_phim: "",
                ten_phong: ""
            },
            create_suat_chieu: emptyCreateSuatChieu(),
            create_ve_suat_chieu: {
                id: "",
                id_phong_chieu: "",
                ten_phim: "",
                ten_phong: "",
                ngay_chieu: ""
            },
        }
    },
    computed: {
        activeSuatChieu() {
            return this.list_suat_chieu.filter((item) => Number(item.tinh_trang) !== 0);
        },
        ticketCreatableSuatChieu() {
            return this.list_suat_chieu.filter((item) => Number(item.tinh_trang) === 1);
        },
        cancelledSuatChieu() {
            return this.list_suat_chieu
                .filter((item) => Number(item.tinh_trang) === 0)
                .sort((a, b) => String(b.updated_at || '').localeCompare(String(a.updated_at || '')));
        },
        filteredSuatChieu() {
            return this.activeSuatChieu.filter((item) => this.matchesShowtimeSearch(item));
        },
        filteredCancelledSuatChieu() {
            return this.cancelledSuatChieu.filter((item) => this.matchesShowtimeSearch(item));
        },
        paginatedSuatChieu() {
            const start = (this.currentPage - 1) * this.pageSize;
            return this.filteredSuatChieu.slice(start, start + this.pageSize);
        },
        paginatedCancelledSuatChieu() {
            const start = (this.cancelledCurrentPage - 1) * this.pageSize;
            return this.filteredCancelledSuatChieu.slice(start, start + this.pageSize);
        },
    },
    watch: {
        searchQuery() {
            this.currentPage = 1;
            this.cancelledCurrentPage = 1;
        },
        'create_suat_chieu.id_phim'() {
            this.syncShowtimeEndTime(this.create_suat_chieu);
        },
        'create_suat_chieu.thoi_gian_bat_dau'() {
            this.syncShowtimeEndTime(this.create_suat_chieu);
        },
        'update_suat_chieu.id_phim'() {
            this.syncShowtimeEndTime(this.update_suat_chieu);
        },
        'update_suat_chieu.thoi_gian_bat_dau'() {
            this.syncShowtimeEndTime(this.update_suat_chieu);
        },
        filteredSuatChieu() {
            const totalPages = Math.max(1, Math.ceil(this.filteredSuatChieu.length / this.pageSize));
            if (this.currentPage > totalPages) {
                this.currentPage = totalPages;
            }
        },
        filteredCancelledSuatChieu() {
            const totalPages = Math.max(1, Math.ceil(this.filteredCancelledSuatChieu.length / this.pageSize));
            if (this.cancelledCurrentPage > totalPages) {
                this.cancelledCurrentPage = totalPages;
            }
        },
    },
    methods: {
        statusLabel(item) {
            if (Number(item?.tinh_trang) === 1) {
                return 'Hoạt Động';
            }
            if (Number(item?.tinh_trang) === 2) return 'Tạm Tắt';
            if (Number(item?.tinh_trang) === 3) {
                return 'Đã Chiếu';
            }
            return 'Đã Hủy';
        },
        statusButtonClass(item) {
            if (Number(item?.tinh_trang) === 1) {
                return 'btn-success';
            }
            if (Number(item?.tinh_trang) === 2) return 'btn-warning';
            if (Number(item?.tinh_trang) === 3) {
                return 'btn-secondary';
            }
            return 'btn-danger';
        },
        matchesShowtimeSearch(item) {
            return matchesSearch(item, this.searchQuery, [
                'ten_phim',
                'ten_phong',
                'ngay_chieu',
                'thoi_gian_bat_dau',
                'thoi_gian_ket_thuc',
                (value) => this.statusLabel(value),
            ]);
        },
        formatDateTime(value) {
            if (!value) {
                return '';
            }

            const date = new Date(value);
            if (Number.isNaN(date.getTime())) {
                return value;
            }

            return date.toLocaleString('vi-VN', {
                hour12: false,
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
            });
        },
        getMovieDuration(idPhim) {
            const phim = this.list_phim.find((item) => Number(item.id) === Number(idPhim));
            return Number(phim?.thoi_luong || 0);
        },
        calculateEndTime(startTime, duration) {
            if (!startTime || !duration) {
                return "";
            }

            const [hour, minute] = String(startTime).split(':').map(Number);
            if (!Number.isInteger(hour) || !Number.isInteger(minute)) {
                return "";
            }

            const endMinutes = hour * 60 + minute + duration;
            if (endMinutes >= 24 * 60) {
                return "";
            }

            const endHour = String(Math.floor(endMinutes / 60)).padStart(2, '0');
            const endMinute = String(endMinutes % 60).padStart(2, '0');
            return `${endHour}:${endMinute}`;
        },
        syncShowtimeEndTime(form) {
            if (!form) {
                return;
            }

            form.thoi_gian_ket_thuc = this.calculateEndTime(
                form.thoi_gian_bat_dau,
                this.getMovieDuration(form.id_phim)
            );
        },
        setSuatChieuSelected(item) {
            this.create_ve_suat_chieu = {
                id: item.id,
                id_phong_chieu: item.id_phong_chieu,
                ten_phim: item.ten_phim,
                ten_phong: item.ten_phong,
                ngay_chieu: item.ngay_chieu,
            };
        },
        loadDataSuatChieu() {
            axios
                .get(apiUrl('admin/suat-chieu/get-data'), {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if(res.data.status) {
                        this.list_suat_chieu = res.data.data;
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        loadDataPhim() {
            axios
                .get(apiUrl('admin/phim/get-data'), {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if(res.data.status) {
                        this.list_phim = res.data.data;
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        loadDataPhongChieu() {
            axios
                .get(apiUrl('admin/phong-chieu/get-data'), {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if(res.data.status) {
                        this.list_phong_chieu = res.data.data;
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        addSuatChieu() {
            axios
                .post(apiUrl('admin/suat-chieu/add-data'), this.create_suat_chieu, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataSuatChieu();
                        this.create_suat_chieu = emptyCreateSuatChieu();
                             this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        updateSuatChieu() {
            axios
                .post(apiUrl('admin/suat-chieu/update'), this.update_suat_chieu, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataSuatChieu();
                             this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        deleteSuatChieu() {
            axios
                .post(apiUrl('admin/suat-chieu/delete'), this.delete_suat_chieu, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataSuatChieu();
                             this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        deleteAllSuatChieu() {
            axios
                .post(apiUrl('admin/suat-chieu/delete-all'), { confirm_text: this.deleteAllConfirmText }, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.deleteAllConfirmText = '';
                        this.currentPage = 1;
                        this.loadDataSuatChieu();
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    if (res.response?.data?.errors) {
                        Object.values(res.response.data.errors).flat().forEach((message) => {
                            this.$toast.error(Array.isArray(message) ? message[0] : message);
                        });
                    } else {
                        this.$toast.error(res.response?.data?.message || 'Không thể xóa toàn bộ suất chiếu.');
                    }
                });
        },
        taoVeAuto() {
            if (!this.create_ve_suat_chieu.id) {
                this.$toast.error('Vui lòng chọn suất chiếu!');
                return;
            }
            axios.post(apiUrl('admin/suat-chieu/tao-ve-auto'), this.create_ve_suat_chieu, {
                headers: {
                    Authorization: "Bearer " + localStorage.getItem('key_admin')
                }
            })
                .then((res) => {
                    if (res.data.status) {
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    if (res.response?.data?.errors) {
                        const list = Object.values(res.response.data.errors);
                        list.forEach((v) => this.$toast.error(v[0]));
                    } else {
                        this.$toast.error('Không thể tạo vé tự động');
                    }
                });
        },
        taoVeAutoTatCa() {
            if (this.ticketCreatableSuatChieu.length === 0) {
                this.$toast.error('Không có suất chiếu đang hoạt động để tạo vé.');
                return;
            }

            this.bulkCreatingTickets = true;
            axios.post(apiUrl('admin/suat-chieu/tao-ve-auto-tat-ca'), {}, {
                headers: {
                    Authorization: "Bearer " + localStorage.getItem('key_admin')
                }
            })
                .then((res) => {
                    if (res.data.status) {
                        this.$toast.success(res.data.message);
                        this.loadDataSuatChieu();
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    if (res.response?.data?.errors) {
                        Object.values(res.response.data.errors).flat().forEach((message) => {
                            this.$toast.error(Array.isArray(message) ? message[0] : message);
                        });
                    } else {
                        this.$toast.error(res.response?.data?.message || 'Không thể tự động tạo tất cả vé.');
                    }
                })
                .finally(() => {
                    this.bulkCreatingTickets = false;
                });
        }
    },
    mounted() {
        this.loadDataSuatChieu();
        this.loadDataPhim();
        this.loadDataPhongChieu();
    },
}
</script>
<style></style>
