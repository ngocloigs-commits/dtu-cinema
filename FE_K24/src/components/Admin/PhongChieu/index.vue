<template>
    <div class="row">
        <div class="col-lg-12">
            <div class="card radius-10 border-top border-0 border-3 border-info">
                <div class="card-header d-flex justify-content-between">
                    <h4 class="mt-2"><b>DANH SÁCH PHÒNG CHIẾU</b></h4>
                    <div>
                        <button class="btn btn-danger me-2" data-bs-toggle="modal" data-bs-target="#deleteAllModal"
                            :disabled="list_phong_chieu.length === 0">
                            Xóa tất cả
                        </button>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                            Thêm Phòng Chiếu
                        </button>
                    </div>
                </div>
                <div class="card-body table-responsive">
                    <div class="row g-2 align-items-center mb-3">
                        <div class="col-lg-5 col-md-8">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input v-model="searchQuery" type="text" class="form-control"
                                    placeholder="Tìm theo tên phòng, hàng dọc, hàng ngang...">
                            </div>
                        </div>
                        <div class="col-lg-7 col-md-4 text-md-end">
                            <span class="badge bg-primary">{{ filteredPhongChieu.length }} / {{ list_phong_chieu.length }} phòng</span>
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
                                    <th class="text-center">Tên Phòng Chiếu</th>
                                    <th class="text-center">Hàng Dọc</th>
                                    <th class="text-center">Hàng Ngang</th>
                                    <th class="text-center" style="width: 15%;">Tình Trạng</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="filteredPhongChieu.length === 0">
                                    <td colspan="6" class="text-center text-secondary py-4">
                                        Không tìm thấy phòng chiếu phù hợp.
                                    </td>
                                </tr>
                                <tr class="text-nowrap" v-for="(item, index) in paginatedPhongChieu" :key="item.id || index">
                                    <th class="align-middle text-center">{{ (currentPage - 1) * pageSize + index + 1 }}</th>
                                    <td class="align-middle text-center">{{ item.ten_phong }}</td>
                                    <td class="align-middle text-center">{{ item.hang_doc }}</td>
                                    <td class="align-middle text-center">{{ item.hang_ngang }}</td>
                                    <td class="align-middle text-center">
                                        <button v-if="item.tinh_trang == 1" class="btn btn-success w-100">
                                            <i class="fa-solid fa-circle-check"></i> Hoạt Động
                                        </button>
                                        <button v-else class="btn btn-warning text-light w-100">
                                            <i class="fa-solid fa-circle-xmark"></i> Tạm Ngưng
                                        </button>
                                    </td>
                                    <td class="align-middle text-center" style="width: 200px;">
                                        <button class="btn btn-primary me-2" data-bs-toggle="modal"
                                            data-bs-target="#createModal"
                                            v-on:click="setPhongChieuSelected(item)">
                                            Tạo Ghế Auto
                                        </button>
                                        <button class="btn btn-info text-light me-2" data-bs-toggle="modal"
                                            data-bs-target="#updateModal"
                                            v-on:click="Object.assign(update_phong_chieu, item)">
                                            Cập nhật
                                        </button>
                                        <button class="btn btn-danger" data-bs-toggle="modal"
                                            data-bs-target="#deleteModal"
                                            v-on:click="Object.assign(delete_phong_chieu, item)">
                                            Xóa
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <AdminPagination :total="filteredPhongChieu.length" :page-size="pageSize" v-model:page="currentPage" />
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Thêm Mới -->
    <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Thêm Phòng Chiếu Mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div v-if="Object.keys(formErrors).length" class="alert alert-danger" role="alert"><div v-for="(messages, field) in formErrors" :key="field">{{ messages[0] }}</div></div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Tên Phòng Chiếu</label>
                            <input v-model="create_phong_chieu.ten_phong" type="text" class="form-control" placeholder="Nhập tên phòng chiếu" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Hàng Dọc</label>
                            <input v-model="create_phong_chieu.hang_doc" type="number" class="form-control" placeholder="Nhập số hàng dọc" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Hàng Ngang</label>
                            <input v-model="create_phong_chieu.hang_ngang" type="number" class="form-control" placeholder="Nhập số hàng ngang" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Trạng Thái</label>
                            <select v-model="create_phong_chieu.tinh_trang" class="form-select">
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
                    <button type="button" class="btn btn-primary" @click="addPhongChieu()">
                        Thêm mới
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tạo Ghế Auto -->
    <div class="modal fade" id="createModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tạo Ghế Tự Động</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div v-if="Object.keys(formErrors).length" class="alert alert-danger" role="alert"><div v-for="(messages, field) in formErrors" :key="field">{{ messages[0] }}</div></div>
                    <div class="mb-3">
                        <label class="form-label">Phòng chiếu</label>
                        <input class="form-control" type="text" :value="create_ghe_phong_chieu.ten_phong" disabled />
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Hàng dọc</label>
                        <input v-model.number="create_ghe_phong_chieu.hang_doc" type="number" min="1" class="form-control"
                            placeholder="Nhập số hàng dọc" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Hàng ngang</label>
                        <input v-model.number="create_ghe_phong_chieu.hang_ngang" type="number" min="1"
                            class="form-control" placeholder="Nhập số hàng ngang" />
                    </div>
                    <div class="alert alert-info py-2">
                        VIP tự động nằm ở hàng F, G, H từ cột 3 đến cột 7. Ghế đôi nằm ở hàng cuối và mỗi ghế đôi rộng bằng 2 ghế thường.
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <h6 class="fw-bold mb-3">Ghế thường</h6>
                                <label class="form-label">Giá ghế</label>
                                <input v-model.number="create_ghe_phong_chieu.gia_ghe_thuong" type="number" min="0"
                                    class="form-control" />
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <h6 class="fw-bold mb-3">Ghế VIP</h6>
                                <label class="form-label">Giá ghế</label>
                                <input v-model.number="create_ghe_phong_chieu.gia_ghe_vip" type="number" min="0"
                                    class="form-control" />
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <h6 class="fw-bold mb-3">Ghế đôi</h6>
                                <label class="form-label">Số hàng cuối phòng</label>
                                <input v-model.number="create_ghe_phong_chieu.so_hang_ghe_doi" type="number" min="0"
                                    class="form-control mb-2" />
                                <label class="form-label">Giá ghế</label>
                                <input v-model.number="create_ghe_phong_chieu.gia_ghe_doi" type="number" min="0"
                                    class="form-control" />
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal" @click="taoGheAuto">
                        Xác nhận
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Cập Nhật -->
    <div class="modal fade" id="updateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cập Nhật Thông Tin Phòng Chiếu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div v-if="Object.keys(formErrors).length" class="alert alert-danger" role="alert"><div v-for="(messages, field) in formErrors" :key="field">{{ messages[0] }}</div></div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Tên Phòng Chiếu</label>
                            <input v-model="update_phong_chieu.ten_phong" type="text" class="form-control"
                                placeholder="Nhập tên phòng chiếu" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Hàng Dọc</label>
                            <input v-model="update_phong_chieu.hang_doc" type="number" class="form-control"
                                placeholder="Nhập số hàng dọc" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Hàng Ngang</label>
                            <input v-model="update_phong_chieu.hang_ngang" type="number" class="form-control"
                                placeholder="Nhập số hàng ngang" />
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Trạng Thái</label>
                            <select v-model="update_phong_chieu.tinh_trang" class="form-select">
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
                    <button type="button" class="btn btn-success" @click="updatePhongChieu()">
                        Cập Nhật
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
                    <h5 class="modal-title">Xóa Phòng Chiếu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div v-if="Object.keys(formErrors).length" class="alert alert-danger" role="alert"><div v-for="(messages, field) in formErrors" :key="field">{{ messages[0] }}</div></div>
                    <div class="alert alert-danger" role="alert">
                        Bạn có chắc chắn muốn xóa phòng chiếu
                        <strong class="text-danger">{{ delete_phong_chieu.ten_phong }}</strong> này không?
                        <p class="mt-2"><strong><i class="fa-solid fa-circle-xmark"></i> Nếu xóa phòng chiếu này, tất cả
                                các suất chiếu liên quan cũng sẽ bị xóa.</strong></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
                    </button>
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" @click="deletePhongChieu()">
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
                    <h5 class="modal-title">Xóa Tất Cả Phòng Chiếu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div v-if="Object.keys(formErrors).length" class="alert alert-danger" role="alert"><div v-for="(messages, field) in formErrors" :key="field">{{ messages[0] }}</div></div>
                    <div class="alert alert-danger" role="alert">
                        Bạn có chắc chắn muốn xóa toàn bộ <strong>{{ list_phong_chieu.length }}</strong>
                        phòng chiếu không? Tất cả ghế, suất chiếu và vé liên quan cũng sẽ bị xóa.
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
                        @click="deleteAllPhongChieu()">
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
import { matchesSearch } from '../../../utils/search';

export default {
    data() {
        return {
            list_phong_chieu: [],
            formErrors: {},
            searchQuery: '',
            deleteAllConfirmText: '',
            currentPage: 1,
            pageSize: 50,
            create_ghe_phong_chieu: {
                id: '',
                ten_phong: '',
                hang_doc: '',
                hang_ngang: '',
                so_hang_ghe_doi: 1,
                gia_ghe_thuong: 65000,
                gia_ghe_vip: 75000,
                gia_ghe_doi: 85000,
            },
            create_phong_chieu: {
                ten_phong: '',
                hang_ngang: '',
                hang_doc: '',
                is_active: '',
                tinh_trang: '1',
            },
            update_phong_chieu: {
                id: '',
                ten_phong: '',
                hang_ngang: '',
                hang_doc: '',
                is_active: '',
                tinh_trang: '',
            },
            delete_phong_chieu: {
                id: '',
                ten_phong: '',
                hang_ngang: '',
                hang_doc: '',
                is_active: '',
                tinh_trang: '',
            },
        }
    },
    computed: {
        filteredPhongChieu() {
            return this.list_phong_chieu.filter((item) => matchesSearch(item, this.searchQuery, [
                'ten_phong',
                'hang_doc',
                'hang_ngang',
                (value) => value.tinh_trang == 1 ? 'Hoạt động' : 'Tạm ngưng',
            ]));
        },
        paginatedPhongChieu() {
            const start = (this.currentPage - 1) * this.pageSize;
            return this.filteredPhongChieu.slice(start, start + this.pageSize);
        },
    },
    watch: {
        searchQuery() {
            this.currentPage = 1;
        },
        filteredPhongChieu() {
            const totalPages = Math.max(1, Math.ceil(this.filteredPhongChieu.length / this.pageSize));
            if (this.currentPage > totalPages) {
                this.currentPage = totalPages;
            }
        },
    },
    methods: {
        setPhongChieuSelected(item) {
            this.create_ghe_phong_chieu = {
                id: item.id,
                ten_phong: item.ten_phong,
                hang_doc: item.hang_doc,
                hang_ngang: item.hang_ngang,
                so_hang_ghe_doi: Number(item.hang_doc || 0) >= 2 ? 1 : 0,
                gia_ghe_thuong: 65000,
                gia_ghe_vip: 75000,
                gia_ghe_doi: 85000,
            };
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
                    this.formErrors = adminValidationErrors(res);
                    const list = Object.values(this.formErrors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        addPhongChieu() {
            this.formErrors = {};
            axios
                .post(apiUrl('admin/phong-chieu/add-data'), this.create_phong_chieu, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataPhongChieu();
                        closeAdminModal('addModal');
                        this.create_phong_chieu = { ten_phong: '', hang_ngang: '', hang_doc: '', tinh_trang: '1' };
                        this.$toast.success(res.data.message);
                    }
                })
                .catch((res) => {
                    this.formErrors = adminValidationErrors(res);
                    const list = Object.values(this.formErrors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        updatePhongChieu() {
            this.formErrors = {};
            axios
                .post(apiUrl('admin/phong-chieu/update'), this.update_phong_chieu, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataPhongChieu();
                        closeAdminModal('updateModal');
                             this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    this.formErrors = adminValidationErrors(res);
                    const list = Object.values(this.formErrors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        deletePhongChieu() {
            axios
                .post(apiUrl('admin/phong-chieu/delete'), this.delete_phong_chieu, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataPhongChieu();
                        closeAdminModal('deleteModal');
                             this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    this.formErrors = adminValidationErrors(res);
                    const list = Object.values(this.formErrors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        deleteAllPhongChieu() {
            axios
                .post(apiUrl('admin/phong-chieu/delete-all'), { confirm_text: this.deleteAllConfirmText }, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.deleteAllConfirmText = '';
                        this.currentPage = 1;
                        this.loadDataPhongChieu();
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
                        this.$toast.error(res.response?.data?.message || 'Không thể xóa toàn bộ phòng chiếu.');
                    }
                });
        },
        taoGheAuto() {
            if (!this.create_ghe_phong_chieu.id) {
                this.$toast.error('Vui lòng chọn phòng chiếu!');
                return;
            }
            if (Number(this.create_ghe_phong_chieu.so_hang_ghe_doi || 0) > Number(this.create_ghe_phong_chieu.hang_doc || 0)) {
                this.$toast.error('Số hàng ghế đôi không được lớn hơn hàng dọc của phòng!');
                return;
            }
            axios.post(apiUrl('admin/phong-chieu/tao-ghe-auto'), this.create_ghe_phong_chieu, {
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
                        this.formErrors = adminValidationErrors(res);
                    const list = Object.values(this.formErrors);
                        list.forEach((v) => this.$toast.error(v[0]));
                    } else {
                        this.$toast.error('Không thể tạo ghế tự động');
                    }
                });
        }
    },
    mounted() {
        this.loadDataPhongChieu();
    },
}
</script>
<style></style>
