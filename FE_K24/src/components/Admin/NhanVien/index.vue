<template>
    <div class="">
        <div class="row">
            <div class="col-lg-12">
                <div class="card radius-10 border-top border-0 border-3 border-info">
                    <div class="card-header d-flex justify-content-between">
                        <h4 class="mt-2"><b>DANH SÁCH NHÂN VIÊN</b></h4>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                            Thêm Nhân Viên
                        </button>
                    </div>
                    <div class="card-body table-responsive">
                        <div class="row g-2 align-items-center mb-3">
                            <div class="col-lg-5 col-md-8">
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bx bx-search"></i></span>
                                    <input ref="searchInput" v-model="searchQuery" type="search"
                                        name="admin-nhan-vien-search" autocomplete="off" class="form-control"
                                        placeholder="Tìm theo tên, email, số điện thoại, chức vụ...">
                                </div>
                            </div>
                            <div class="col-lg-7 col-md-4 text-md-end">
                                <span class="badge bg-primary">{{ filteredNhanVien.length }} / {{ visibleNhanVien.length }} nhân viên</span>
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
                                        <th class="text-center">Họ Và Tên</th>
                                        <th class="text-center">Email</th>
                                        <th class="text-center">Số Điện Thoại</th>
                                        <th class="text-center">Địa Chỉ</th>
                                        <th class="text-center">Ngày Sinh</th>
                                        <th class="text-center">Chức Vụ</th>
                                        <th class="text-center">Tình Trạng</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="filteredNhanVien.length === 0">
                                        <td colspan="9" class="text-center text-secondary py-4">
                                            Không tìm thấy nhân viên phù hợp.
                                        </td>
                                    </tr>
                                    <tr class="text-nowrap" v-for="(item, index) in paginatedNhanVien" :key="item.id || index">
                                        <th class="align-middle text-center">{{ (currentPage - 1) * pageSize + index + 1 }}</th>
                                        <td class="align-middle">{{ item.ho_va_ten }}</td>
                                        <td class="align-middle">{{ item.email }}</td>
                                        <td class="align-middle text-center">{{ item.so_dien_thoai }}</td>
                                        <td class="align-middle">{{ item.dia_chi }}</td>
                                        <td class="align-middle text-center">{{ item.ngay_sinh }}</td>
                                        <td class="align-middle">
                                            <template v-for="(value, index_1) in list_chuc_vu" :key="index_1">
                                                <span v-if="value.id == item.id_chuc_vu">{{ value.ten_chuc_vu }}</span>
                                            </template>
                                        </td>
                                        <td class="align-middle text-center">
                                            <button v-if="item.tinh_trang == 1" type="button"
                                                class="btn btn-info text-light w-100" style="color: white;"
                                                @click="changeStatusNhanVien(item)">
                                                Hoạt Động
                                            </button>
                                            <button v-else type="button" class="btn btn-warning w-100"
                                                style="color: white;" @click="changeStatusNhanVien(item)">
                                                Tạm Tắt
                                            </button>
                                        </td>
                                        <td class="align-middle text-center" style="width: 200px;">
                                            <button class="btn btn-success me-2" data-bs-toggle="modal"
                                                data-bs-target="#updateModal"
                                                v-on:click="Object.assign(update_nhan_vien, item)">
                                                Cập nhật
                                            </button>
                                            <button class="btn btn-danger" data-bs-toggle="modal"
                                                data-bs-target="#deleteModal"
                                                v-on:click="Object.assign(delete_nhan_vien, item)">
                                                Xóa
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <AdminPagination :total="filteredNhanVien.length" :page-size="pageSize" v-model:page="currentPage" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Thêm Mới -->
        <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Thêm Nhân Viên Mới</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Họ Và Tên</label>
                                <input v-model="create_nhan_vien.ho_va_ten" type="text" class="form-control"
                                    placeholder="Nhập họ và tên" />
                                <small v-if="createErrors.ho_va_ten" class="text-danger" role="alert">{{ createErrors.ho_va_ten }}</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input v-model="create_nhan_vien.email" type="email" class="form-control"
                                    placeholder="Nhập email" />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Mật Khẩu</label>
                                <input v-model="create_nhan_vien.password" type="password" class="form-control"
                                    placeholder="Nhập mật khẩu" />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Xác Nhận Mật Khẩu</label>
                                <input v-model="create_nhan_vien.re_password" type="password" class="form-control"
                                    placeholder="Xác nhận mật khẩu" />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Số Điện Thoại</label>
                                <input v-model="create_nhan_vien.so_dien_thoai" type="text" class="form-control"
                                    placeholder="Nhập số điện thoại" />
                                <small v-if="createErrors.so_dien_thoai" class="text-danger" role="alert">{{ createErrors.so_dien_thoai }}</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ngày Sinh</label>
                                <input v-model="create_nhan_vien.ngay_sinh" type="date" class="form-control" />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Địa Chỉ</label>
                                <input v-model="create_nhan_vien.dia_chi" type="text" class="form-control"
                                    placeholder="Nhập địa chỉ" />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tình Trạng</label>
                                <select v-model="create_nhan_vien.tinh_trang" class="form-select">
                                    <option value="1">Hoạt Động</option>
                                    <option value="0">Tạm Tắt</option>
                                </select>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Chức Vụ</label>
                                <select v-model="create_nhan_vien.id_chuc_vu" class="form-select">
                                    <option v-for="(item, index) in visibleChucVuOptions" :key="index" :value="item.id">
                                        {{ item.ten_chuc_vu }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            Đóng
                        </button>
                        <button v-on:click="addNhanVien()" type="button" class="btn btn-primary">
                            Thêm mới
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
                        <h5 class="modal-title">Cập Nhật Thông Tin Nhân Viên</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Họ Và Tên</label>
                                <input v-model="update_nhan_vien.ho_va_ten" type="text" class="form-control"
                                    placeholder="Nhập họ và tên" />
                                <small v-if="updateErrors.ho_va_ten" class="text-danger" role="alert">{{ updateErrors.ho_va_ten }}</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input v-model="update_nhan_vien.email" type="email" class="form-control"
                                    placeholder="Nhập email" />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Số Điện Thoại</label>
                                <input v-model="update_nhan_vien.so_dien_thoai" type="text" class="form-control"
                                    placeholder="Nhập số điện thoại" />
                                <small v-if="updateErrors.so_dien_thoai" class="text-danger" role="alert">{{ updateErrors.so_dien_thoai }}</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Ngày Sinh</label>
                                <input v-model="update_nhan_vien.ngay_sinh" type="date" class="form-control" />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Địa Chỉ</label>
                                <input v-model="update_nhan_vien.dia_chi" type="text" class="form-control"
                                    placeholder="Nhập địa chỉ" />
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tình Trạng</label>
                                <select v-model="update_nhan_vien.tinh_trang" class="form-select">
                                    <option value="1">Hoạt Động</option>
                                    <option value="0">Tạm Tắt</option>
                                </select>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Chức Vụ</label>
                                <select v-model="update_nhan_vien.id_chuc_vu" class="form-select">
                                    <option v-for="(item, index) in visibleChucVuOptions" :key="index" :value="item.id">
                                        {{ item.ten_chuc_vu }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            Đóng
                        </button>
                        <button @click="updateNhanVien()" type="button" class="btn btn-success">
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
                        <h5 class="modal-title">Xóa Nhân Viên</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger" role="alert">
                            Bạn có chắc chắn muốn xóa nhân viên
                            <strong>{{ delete_nhan_vien.ho_va_ten }}</strong>?
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            Đóng
                        </button>
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal" @click="deleteNhanVien()">
                            Xóa
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template> 
<script>
import axios from 'axios';
import apiUrl from '../../../utils/api'
import { matchesSearch } from '../../../utils/search';
const ADMIN_ROLE_ID = 1;
export default {
    data() {
        return {
            list_nhan_vien: [],
            list_chuc_vu: [],
            searchQuery: '',
            currentPage: 1,
            pageSize: 50,
            create_nhan_vien: {
                ho_va_ten: '',
                email: '',
                password: '',
                re_password: '',
                so_dien_thoai: '',
                dia_chi: '',
                ngay_sinh: '',
                id_chuc_vu: '',
                tinh_trang: 1,
            },
            update_nhan_vien: {
                id: '',
                ho_va_ten: '',
                email: '',
                password: '',
                so_dien_thoai: '',
                dia_chi: '',
                ngay_sinh: '',
                id_chuc_vu: '',
                tinh_trang: '',
            },
            delete_nhan_vien: {
                id: '',
                ho_va_ten: '',          
            },
            createErrors: {},
            updateErrors: {},
        }
    },
    computed: {
        isMasterAdmin() {
            return localStorage.getItem('admin_is_master') === '1';
        },
        visibleNhanVien() {
            if (this.isMasterAdmin) {
                return this.list_nhan_vien;
            }

            return this.list_nhan_vien.filter((item) => !this.isAdminAccount(item));
        },
        visibleChucVuOptions() {
            if (this.isMasterAdmin) {
                return this.list_chuc_vu;
            }

            return this.list_chuc_vu.filter((item) => !this.isAdminRole(item.id) && item.slug_chuc_vu !== 'admin');
        },
        filteredNhanVien() {
            return this.visibleNhanVien.filter((item) => matchesSearch(item, this.searchQuery, [
                'ho_va_ten',
                'email',
                'so_dien_thoai',
                'dia_chi',
                'ngay_sinh',
                (value) => this.tenChucVu(value.id_chuc_vu),
                (value) => value.tinh_trang == 1 ? 'Hoạt động' : 'Tạm tắt',
            ]));
        },
        paginatedNhanVien() {
            const start = (this.currentPage - 1) * this.pageSize;
            return this.filteredNhanVien.slice(start, start + this.pageSize);
        },
    },
    watch: {
        searchQuery() {
            this.currentPage = 1;
        },
        filteredNhanVien() {
            const totalPages = Math.max(1, Math.ceil(this.filteredNhanVien.length / this.pageSize));
            if (this.currentPage > totalPages) {
                this.currentPage = totalPages;
            }
        },
    },
    methods: {
        clearSearchAutofill() {
            this.searchQuery = '';
            if (this.$refs.searchInput) {
                this.$refs.searchInput.value = '';
            }
        },
        resetCreateNhanVien() {
            this.create_nhan_vien = {
                ho_va_ten: '',
                email: '',
                password: '',
                re_password: '',
                so_dien_thoai: '',
                dia_chi: '',
                ngay_sinh: '',
                id_chuc_vu: '',
                tinh_trang: 1,
            };
        },
        tenChucVu(id) {
            return this.list_chuc_vu.find((item) => item.id == id)?.ten_chuc_vu || '';
        },
        isAdminRole(roleId) {
            return Number(roleId) === ADMIN_ROLE_ID;
        },
        isAdminAccount(item) {
            return Number(item?.is_master || 0) === 1 || this.isAdminRole(item?.id_chuc_vu);
        },
        ensureCreateRoleOption() {
            const options = this.visibleChucVuOptions;
            const selectedId = String(this.create_nhan_vien.id_chuc_vu || '');
            if (!options.some((item) => String(item.id) === selectedId)) {
                this.create_nhan_vien.id_chuc_vu = options[0]?.id || '';
            }
        },
        guardAdminRoleForNonMaster(payload) {
            if (!this.isMasterAdmin && this.isAdminRole(payload?.id_chuc_vu)) {
                this.$toast.error('Quản lý không được tạo hoặc gán chức vụ Admin.');
                return false;
            }

            return true;
        },
        showApiError(error, fallback = 'Có lỗi xảy ra, vui lòng thử lại.') {
            const errors = error?.response?.data?.errors;
            if (errors) {
                Object.values(errors).forEach((v) => this.$toast.error(v[0]));
                return;
            }

            this.$toast.error(error?.response?.data?.message || fallback);
        },

        loadDataNhanVien() {
            axios
                .get(apiUrl('admin/nhan-vien/get-data'), {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if(res.data.status) {
                        this.list_nhan_vien = res.data.data || [];
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((err) => this.showApiError(err, 'Không thể tải dữ liệu nhân viên.'));
        },
        loadDataChucVu() {
            axios
                .get(apiUrl('admin/chuc-vu/get-data'), {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if(res.data.status) {
                        this.list_chuc_vu = res.data.data || [];
                        this.ensureCreateRoleOption();
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((err) => this.showApiError(err, 'Không thể tải dữ liệu chức vụ.'));
        },
        addNhanVien() {
            this.createErrors = {};
            if (!this.guardAdminRoleForNonMaster(this.create_nhan_vien)) {
                return;
            }

            axios
                .post(apiUrl('admin/nhan-vien/add-data'), this.create_nhan_vien, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataNhanVien();
                        this.resetCreateNhanVien();
                        this.ensureCreateRoleOption();
                        window.bootstrap?.Modal.getInstance(document.getElementById('addModal'))?.hide();
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((err) => {
                    this.createErrors = Object.fromEntries(Object.entries(err?.response?.data?.errors || {}).map(([field, messages]) => [field, messages[0]]));
                    this.showApiError(err, 'Không thể thêm nhân viên.');
                });
        },
        updateNhanVien() {
            this.updateErrors = {};
            if (!this.guardAdminRoleForNonMaster(this.update_nhan_vien)) {
                return;
            }

            axios
                .post(apiUrl('admin/nhan-vien/update'), this.update_nhan_vien, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataNhanVien();
                        window.bootstrap?.Modal.getInstance(document.getElementById('updateModal'))?.hide();
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((err) => {
                    this.updateErrors = Object.fromEntries(Object.entries(err?.response?.data?.errors || {}).map(([field, messages]) => [field, messages[0]]));
                    this.showApiError(err, 'Không thể cập nhật nhân viên.');
                });
        },
        changeStatusNhanVien(item) {
            axios
                .post(apiUrl('admin/nhan-vien/change-status'), {
                    id: item.id,
                    tinh_trang: item.tinh_trang == 1 ? 0 : 1,
                }, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataNhanVien();
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((err) => this.showApiError(err, 'Có lỗi xảy ra khi cập nhật trạng thái.'));
        },
        deleteNhanVien() {
            axios
                .post(apiUrl('admin/nhan-vien/delete'), this.delete_nhan_vien, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataNhanVien();
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((err) => this.showApiError(err, 'Không thể xóa nhân viên.'));
        }
    },
    mounted() {
        this.clearSearchAutofill();
        setTimeout(() => this.clearSearchAutofill(), 250);
        this.loadDataNhanVien();
        this.loadDataChucVu();
    },
}
</script>
<style></style>
