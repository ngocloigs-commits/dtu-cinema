<template>
    <div class="row">
        <div class="col-lg-12">
            <div class="card radius-10 border-top border-0 border-3 border-info">
                <div class="card-header d-flex justify-content-between">
                    <h4 class="mt-2"><b>DANH SÁCH KHÁCH HÀNG</b></h4>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                        Thêm Khách Hàng
                    </button>
                </div>
                <div class="card-body table-responsive">
                    <div class="row g-2 align-items-center mb-3">
                        <div class="col-lg-5 col-md-8">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input ref="searchInput" v-model="searchQuery" type="search"
                                    name="admin-khach-hang-search" autocomplete="off" class="form-control"
                                    placeholder="Tìm theo tên, email, số điện thoại...">
                            </div>
                        </div>
                        <div class="col-lg-7 col-md-4 text-md-end">
                            <span class="badge bg-primary">{{ filteredKhachHang.length }} / {{ list_khach_hang.length }} khách hàng</span>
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
                                    <th class="text-center">Ngày Sinh</th>
                                    <th class="text-center">Kich Hoạt</th>
                                    <th class="text-center">Tình Trạng</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="filteredKhachHang.length === 0">
                                    <td colspan="8" class="text-center text-secondary py-4">
                                        Không tìm thấy khách hàng phù hợp.
                                    </td>
                                </tr>
                                <tr class="text-nowrap" v-for="(item, index) in paginatedKhachHang" :key="item.id || index">
                                    <th class="align-middle text-center">{{ (currentPage - 1) * pageSize + index + 1 }}</th>
                                    <td class="align-middle">{{ item.ho_va_ten }}</td>
                                    <td class="align-middle">{{ item.email }}</td>
                                    <td class="align-middle text-center">{{ item.so_dien_thoai }}</td>
                                    <td class="align-middle text-center">{{ item.ngay_sinh }}</td>
                                    <td class="align-middle text-center">
                                        <button v-if="item.is_active == 1" type="button"
                                            class="btn btn-warning text-light w-100" style="color: white;"
                                            @click="changeActiveKhachHang(item)">
                                            Đã Kích Hoạt
                                        </button>
                                        <button v-else type="button" class="btn btn-info w-100" style="color: white;"
                                            @click="changeActiveKhachHang(item)">
                                            Chưa Kích Hoạt
                                        </button>
                                    </td>
                                    <td class="align-middle text-center">
                                        <button v-if="item.is_block == 0" type="button"
                                            class="btn btn-info text-light w-100" style="color: white;"
                                            @click="changeBlockKhachHang(item)">
                                            Chưa Khóa
                                        </button>
                                        <button v-else type="button" class="btn btn-danger w-100" style="color: white;"
                                            @click="changeBlockKhachHang(item)">
                                            Đã Khóa
                                        </button>
                                    </td>
                                    <td class="align-middle text-center" style="width: 200px;">
                                        <button class="btn btn-success me-2" data-bs-toggle="modal"
                                            data-bs-target="#updateModal"
                                            v-on:click="Object.assign(update_khach_hang, item)">
                                            Cập nhật
                                        </button>
                                        <button class="btn btn-danger" data-bs-toggle="modal"
                                            data-bs-target="#deleteModal"
                                            v-on:click="Object.assign(delete_khach_hang, item)">
                                            Xóa
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <AdminPagination :total="filteredKhachHang.length" :page-size="pageSize" v-model:page="currentPage" />
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Thêm Mới -->
    <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Thêm Khách Hàng Mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Họ Và Tên</label>
                            <input v-model="create_khach_hang.ho_va_ten" type="text" class="form-control" placeholder="Nhập họ và tên" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input v-model="create_khach_hang.email" type="email" class="form-control" placeholder="Nhập email" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Mật Khẩu</label>
                            <input v-model="create_khach_hang.password" type="password" class="form-control" placeholder="Nhập mật khẩu" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Số Điện Thoại</label>
                            <input v-model="create_khach_hang.so_dien_thoai" type="text" class="form-control" placeholder="Nhập số điện thoại" />
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Ngày Sinh</label>
                            <input v-model="create_khach_hang.ngay_sinh" type="date" class="form-control" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kích Hoạt</label>
                            <select v-model="create_khach_hang.is_active" class="form-select">
                                <option :value="1">Đã Kích Hoạt</option>
                                <option :value="0">Chưa Kích Hoạt</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tình Trạng</label>
                            <select v-model="create_khach_hang.is_block" class="form-select">
                                <option :value="0">Chưa Khóa</option>
                                <option :value="1">Đã Khóa</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
                    </button>
                    <button @click="addKhachHang()" type="button" class="btn btn-primary" data-bs-dismiss="modal">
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
                    <h5 class="modal-title">Cập Nhật Thông Tin Khách Hàng</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Họ Và Tên</label>
                            <input v-model="update_khach_hang.ho_va_ten" type="text" class="form-control" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input v-model="update_khach_hang.email" type="email" class="form-control" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Mật Khẩu</label>
                            <input v-model="update_khach_hang.password" type="password" class="form-control" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Số Điện Thoại</label>
                            <input v-model="update_khach_hang.so_dien_thoai" type="text" class="form-control" />
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Ngày Sinh</label>
                            <input v-model="update_khach_hang.ngay_sinh" type="date" class="form-control" />
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kích Hoạt</label>
                            <select v-model="update_khach_hang.is_active" class="form-select">
                                <option :value="1">Đã Kích Hoạt</option>
                                <option :value="0">Chưa Kích Hoạt</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tình Trạng</label>
                            <select v-model="update_khach_hang.is_block" class="form-select">
                                <option :value="0">Chưa Khóa</option>
                                <option :value="1">Đã Khóa</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
                    </button>
                    <button @click="updateKhachHang()" type="button" class="btn btn-success" data-bs-dismiss="modal">
                        Cập nhật
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Xóa -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Xóa Khách Hàng</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger" role="alert">
                        Bạn có chắc chắn muốn xóa khách hàng
                        <strong>{{ delete_khach_hang.ho_va_ten }}</strong>?
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
                    </button>
                    <button @click="deleteKhachHang()" type="button" class="btn btn-danger" data-bs-dismiss="modal">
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
import { matchesSearch } from '../../../utils/search';
export default {
    data() {
        return {
            list_khach_hang: [],
            searchQuery: '',
            currentPage: 1,
            pageSize: 50,
            create_khach_hang: {
                ho_va_ten: '',
                email: '',
                password: '',
                so_dien_thoai: '',
                ngay_sinh: '',
                is_active: 1,
                is_block: 0,
            },
            update_khach_hang: {
                id: '',
                ho_va_ten: '',
                email: '',
                password: '',
                so_dien_thoai: '',
                ngay_sinh: '',
                is_active: 1,
                is_block: 0,
            },
            delete_khach_hang: {
                id: '',
                ho_va_ten: '',
                email: '',
                password: '',
                so_dien_thoai: '',
                ngay_sinh: '',
                is_active: '',
                is_block: '',
            },
        }
    },
    computed: {
        filteredKhachHang() {
            return this.list_khach_hang.filter((item) => matchesSearch(item, this.searchQuery, [
                'ho_va_ten',
                'email',
                'so_dien_thoai',
                'ngay_sinh',
                (value) => value.is_active == 1 ? 'Đã kích hoạt' : 'Chưa kích hoạt',
                (value) => value.is_block == 0 ? 'Chưa khóa' : 'Đã khóa',
            ]));
        },
        paginatedKhachHang() {
            const start = (this.currentPage - 1) * this.pageSize;
            return this.filteredKhachHang.slice(start, start + this.pageSize);
        },
    },
    watch: {
        searchQuery() {
            this.currentPage = 1;
        },
        filteredKhachHang() {
            const totalPages = Math.max(1, Math.ceil(this.filteredKhachHang.length / this.pageSize));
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
        resetCreateKhachHang() {
            this.create_khach_hang = {
                ho_va_ten: '',
                email: '',
                password: '',
                so_dien_thoai: '',
                ngay_sinh: '',
                is_active: 1,
                is_block: 0,
            };
        },
        loadDataKhachHang() {
            axios
                .get(apiUrl('admin/khach-hang/get-data'), {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if(res.data.status) {
                        this.list_khach_hang = res.data.data;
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
        addKhachHang() {
            axios
                .post(apiUrl('admin/khach-hang/add-data'), this.create_khach_hang, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataKhachHang();
                        this.resetCreateKhachHang();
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
        updateKhachHang() {
            axios
                .post(apiUrl('admin/khach-hang/update'), this.update_khach_hang, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataKhachHang();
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
                }).catch((err) => {
                    this.$toast.error(err.response.data.message);
                });
        },
        changeActiveKhachHang(item) {
            this.changeStatusKhachHang({
                id: item.id,
                is_active: item.is_active == 1 ? 0 : 1,
            });
        },
        changeBlockKhachHang(item) {
            this.changeStatusKhachHang({
                id: item.id,
                is_block: item.is_block == 1 ? 0 : 1,
            });
        },
        changeStatusKhachHang(payload) {
            axios
                .post(apiUrl('admin/khach-hang/change-status'), payload, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataKhachHang();
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((err) => {
                    this.$toast.error(err.response?.data?.message || 'Có lỗi xảy ra khi cập nhật trạng thái');
                });
        },
        deleteKhachHang() {
            axios
                .post(apiUrl('admin/khach-hang/delete'), this.delete_khach_hang, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataKhachHang();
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
                }).catch((err) => {
                    this.$toast.error(err.response.data.message);
                });
        }
    },
    mounted() {
        this.clearSearchAutofill();
        setTimeout(() => this.clearSearchAutofill(), 250);
        this.loadDataKhachHang();
    },
}
</script>

<style></style>
