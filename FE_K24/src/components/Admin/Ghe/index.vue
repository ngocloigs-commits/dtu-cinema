<template>
    <div class="row">
        <div class="col-lg-4">
            <div class="card radius-10 border-top border-0 border-3 border-info">
                <div class="card-header">
                    <h4 class="mt-2"><b>THÊM GHẾ MỚI</b></h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Tên Ghế</label>
                            <input v-model="create_ghe.ten_ghe" type="text" class="form-control" placeholder="Nhập tên ghế" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Giá Ghế</label>
                            <input v-model="create_ghe.gia_ghe" type="number" class="form-control" placeholder="Nhập giá ghế" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Loại Ghế</label>
                            <select v-model="create_ghe.ma_loai_ghe" class="form-select">
                                <option value="ghe_thuong">Ghế thường</option>
                                <option value="ghe_vip">Ghế VIP</option>
                                <option value="ghe_doi">Ghế đôi</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Phòng Chiếu</label>
                            <select v-model="create_ghe.id_phong_chieu" class="form-select">
                                <option value="0">Chọn Phòng Chiếu</option>
                                <option v-for="(item, index) in list_phong_chieu" :value="item.id" :key="index">
                                    {{ item.ten_phong }}
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Tình Trạng</label>
                            <select v-model="create_ghe.tinh_trang" class="form-select">
                                <option value="1">Hoạt Động</option>
                                <option value="0">Tạm Ngưng</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button class="btn btn-primary" @click="addGhe()">Thêm ghế</button>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card radius-10 border-top border-0 border-3 border-info">
                <div class="card-header d-flex justify-content-between">
                    <h4 class="mt-2"><b>DANH SÁCH GHẾ</b></h4>
                    <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteAllModal"
                        :disabled="totalGhe === 0">
                        Xóa tất cả
                    </button>
                </div>
                <div class="card-body table-responsive">
                    <div class="row g-2 align-items-center mb-3">
                        <div class="col-lg-6 col-md-8">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input v-model="searchQuery" type="text" class="form-control"
                                    placeholder="Tìm theo tên ghế, giá, phòng chiếu...">
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-4 text-md-end">
                            <span class="badge bg-primary">{{ list_ghe.length }} / {{ totalGhe }} ghế</span>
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
                                    <th class="text-center">Tên Ghế</th>
                                    <th class="text-center">Loại Ghế</th>
                                    <th class="text-center">Giá Ghế</th>
                                    <th class="text-center">Phòng Chiếu</th>
                                    <th class="text-center" style="width: 15%;">Tình Trạng</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="list_ghe.length === 0">
                                    <td colspan="7" class="text-center text-secondary py-4">
                                        Không tìm thấy ghế phù hợp.
                                    </td>
                                </tr>
                                <tr class="text-nowrap" v-for="(item, index) in paginatedGhe" :key="item.id || index">
                                    <th class="align-middle text-center">{{ (currentPage - 1) * pageSize + index + 1 }}</th>
                                    <td class="align-middle text-center">{{ item.ten_ghe }}</td>
                                    <td class="align-middle text-center">
                                        <span class="badge bg-secondary">{{ labelLoaiGhe(item.ma_loai_ghe) }}</span>
                                    </td>
                                    <td class="align-middle text-center">{{ formatMoney(item.gia_ghe) }}</td>
                                    <td class="align-middle text-center">
                                        <template v-for="(item_1, index_1) in list_phong_chieu" :key="index_1">
                                            <span v-if="item_1.id == item.id_phong_chieu">{{ item_1.ten_phong }}</span>
                                        </template>
                                    </td>
                                    <td class="align-middle text-center">
                                        <button v-if="item.tinh_trang == 1" class="btn btn-success w-100">Hoạt
                                            Động</button>
                                        <button v-else class="btn btn-warning text-light w-100">Tạm Ngưng</button>
                                    </td>
                                    <td class="align-middle text-center" style="width: 200px;">
                                        <button class="btn btn-info text-light me-2" data-bs-toggle="modal"
                                            data-bs-target="#updateModal" v-on:click="Object.assign(update_ghe, item)">
                                            Cập nhật
                                        </button>
                                        <button class="btn btn-danger" data-bs-toggle="modal"
                                            data-bs-target="#deleteModal" v-on:click="Object.assign(delete_ghe, item)">
                                            Xóa
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <AdminPagination :total="totalGhe" :page-size="pageSize" v-model:page="currentPage" />
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Cập Nhật -->
    <div class="modal fade" id="updateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cập Nhật Thông Tin Ghế</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Tên Ghế</label>
                            <input  v-model="update_ghe.ten_ghe" type="text" class="form-control"/>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Giá Ghế</label>
                            <input  v-model="update_ghe.gia_ghe" type="number" class="form-control"/>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Loại Ghế</label>
                            <select v-model="update_ghe.ma_loai_ghe" class="form-select">
                                <option value="ghe_thuong">Ghế thường</option>
                                <option value="ghe_vip">Ghế VIP</option>
                                <option value="ghe_doi">Ghế đôi</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Phòng Chiếu</label>
                            <select  v-model="update_ghe.id_phong_chieu" class="form-select">
                                <option value="0">Chọn Phòng Chiếu</option>
                                <option v-for="(item, index) in list_phong_chieu" :value="item.id" :key="index">
                                    {{ item.ten_phong }}
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Tình Trạng</label>
                            <select             v-model="update_ghe.tinh_trang" class="form-select">
                                <option value="1">Hoạt Động</option>
                                <option value="0">Tạm Ngưng</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
                    </button>
                    <button type="button" class="btn btn-success" @click="updateGhe()">
                        Cập nhật
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Xóa -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Xóa Ghế</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger" role="alert">
                        Bạn có chắc chắn muốn xóa suất chiếu phim
                        <strong>{{ delete_ghe.ten_ghe }}</strong> tại phòng <strong>{{ delete_ghe.ten_phong }}</strong>?
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
                    </button>
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" @click="deleteGhe()">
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
                    <h5 class="modal-title">Xóa Tất Cả Ghế</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger" role="alert">
                        Bạn có chắc chắn muốn xóa toàn bộ <strong>{{ totalGhe }}</strong>
                        ghế không? Tất cả vé đang sinh từ các ghế này cũng sẽ bị xóa.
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
                        @click="deleteAllGhe()">
                        Xác nhận
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import axios from 'axios';
import apiUrl from '../../../utils/api'
import { closeAdminModal, adminValidationErrors } from '../../../utils/cinema-admin';

export default {
    data() {
        return {
            list_phong_chieu: [],
            list_ghe: [],
            totalGhe: 0,
            searchQuery: '',
            searchTimer: null,
            deleteAllConfirmText: '',
            currentPage: 1,
            pageSize: 50,
            create_ghe: {
                ten_ghe: '',
                gia_ghe: '',
                ma_loai_ghe: 'ghe_thuong',
                tinh_trang: '1',
                id_phong_chieu: '',
            },
            update_ghe: {
                id: '',
                ten_ghe: '',
                gia_ghe: '',
                ma_loai_ghe: 'ghe_thuong',
                tinh_trang: '1',
                id_phong_chieu: '',
                ten_phong: ''
            },
            delete_ghe: {
                id: '',
                ten_ghe: '',
                gia_ghe: '',
                ma_loai_ghe: '',
                tinh_trang: '1',
                id_phong_chieu: '',
                ten_phong: ''
            },
        }
    },
    computed: {
        filteredGhe() {
            return this.list_ghe;
        },
        paginatedGhe() {
            return this.list_ghe;
        },
    },
    watch: {
        searchQuery() {
            this.currentPage = 1;
            clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(() => this.loadDataGhe(), 300);
        },
        currentPage() {
            this.loadDataGhe();
        },
        totalGhe() {
            const totalPages = Math.max(1, Math.ceil(this.totalGhe / this.pageSize));
            if (this.currentPage > totalPages) {
                this.currentPage = totalPages;
            }
        },
    },
    beforeUnmount() {
        clearTimeout(this.searchTimer);
    },
    methods: {
        tenPhongGhe(item) {
            return item.ten_phong || this.list_phong_chieu.find((phong) => phong.id == item.id_phong_chieu)?.ten_phong || '';
        },
        labelLoaiGhe(maLoaiGhe) {
            if (maLoaiGhe === 'ghe_vip') return 'Ghế VIP';
            if (maLoaiGhe === 'ghe_doi') return 'Ghế đôi';
            return 'Ghế thường';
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
                    const list = Object.values(adminValidationErrors(res));
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        loadDataGhe() {
            axios
                .get(apiUrl('admin/ghe/get-data'), {
                    params: {
                        page: this.currentPage,
                        per_page: this.pageSize,
                        search: this.searchQuery,
                    },
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if(res.data.status) {
                        this.list_ghe = Array.isArray(res.data.data) ? res.data.data : [];
                        this.totalGhe = Number(res.data.total ?? this.list_ghe.length);
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(adminValidationErrors(res));
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        addGhe() {
            axios
                .post(apiUrl('admin/ghe/add-data'), this.create_ghe, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataGhe();
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(adminValidationErrors(res));
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        updateGhe() {
            axios
                .post(apiUrl('admin/ghe/update'), this.update_ghe, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataGhe();
                        closeAdminModal('updateModal');
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(adminValidationErrors(res));
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        deleteGhe() {
            axios
                .post(apiUrl('admin/ghe/delete'), this.delete_ghe, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataGhe();
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(adminValidationErrors(res));
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        deleteAllGhe() {
            axios
                .post(apiUrl('admin/ghe/delete-all'), { confirm_text: this.deleteAllConfirmText }, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.deleteAllConfirmText = '';
                        this.currentPage = 1;
                        this.loadDataGhe();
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
                        this.$toast.error(res.response?.data?.message || 'Không thể xóa toàn bộ ghế.');
                    }
                });
        },
        formatMoney(number) {
            return new Intl.NumberFormat("vi-VI", { style: "currency", currency: "VND" }).format(number).replace('₫','VND');
        }
    },
    mounted() {
        this.loadDataPhongChieu();
        this.loadDataGhe();
    },
}
</script>
<style></style>
