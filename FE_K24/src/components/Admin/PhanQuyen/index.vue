<template>
    <section class="permission-workspace">
        <div class="permission-card permission-roles-card">
            <div class="permission-card-header">
                <div>
                    <span class="permission-kicker">Nhóm nhân sự</span>
                    <h5 class="mb-0">Danh sách chức vụ</h5>
                </div>
                <button class="btn btn-primary btn-sm permission-action-btn" data-bs-toggle="modal"
                    data-bs-target="#themMoiModal">
                    <i class="fa-solid fa-plus"></i>
                    Thêm mới
                </button>
            </div>

            <div class="permission-toolbar">
                <div class="input-group permission-search">
                    <span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input v-model="tim_kiem.noi_dung" type="text" class="form-control"
                        placeholder="Tìm theo tên chức vụ..." v-on:keyup="timKiem()">
                    <button @click="timKiem()" class="btn btn-primary">Tìm</button>
                </div>
            </div>

            <div class="permission-table-shell">
                <table class="table table-sm permission-table permission-role-table mb-0">
                    <thead>
                        <tr>
                            <th class="col-index">#</th>
                            <th>Tên chức vụ</th>
                            <th class="col-status">Trạng thái</th>
                            <th class="col-grant">Quyền</th>
                            <th class="col-actions">Sửa/Xóa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(value, index) in paginatedChucVu" :key="value.id || index"
                            :class="{ 'is-selected': chon_chuc_vu.id === value.id }">
                            <td class="text-center fw-bold">{{ (chucVuPage - 1) * pageSize + index + 1 }}</td>
                            <td>
                                <button type="button" class="permission-name-btn" @click="phanQuyen(value)">
                                    {{ value.ten_chuc_vu }}
                                </button>
                            </td>
                            <td class="text-center">
                                <button v-if="value.tinh_trang == 1" @click="doiTrangThai(value)"
                                    class="btn btn-success text-white btn-sm permission-pill-btn">Hoạt động</button>
                                <button v-else @click="doiTrangThai(value)"
                                    class="btn btn-warning text-white btn-sm permission-pill-btn">Tạm dừng</button>
                            </td>
                            <td class="text-center">
                                <button @click="phanQuyen(value)" class="btn btn-info text-white btn-sm permission-pill-btn">
                                    Chọn
                                </button>
                            </td>
                            <td class="text-center">
                                <button type="button" class="permission-icon-btn text-primary" title="Cập nhật chức vụ"
                                    data-bs-toggle="modal" data-bs-target="#updateModal"
                                    @click="Object.assign(update_chuc_vu, value)">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <button type="button" class="permission-icon-btn text-danger" title="Xóa chức vụ"
                                    data-bs-toggle="modal" data-bs-target="#delModal"
                                    @click="Object.assign(delete_chuc_vu, value)">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AdminPagination :total="list_chuc_vu.length" :page-size="pageSize" v-model:page="chucVuPage" />
        </div>

        <div class="permission-card permission-grant-card">
            <div class="permission-card-header">
                <div>
                    <span class="permission-kicker">Cấp quyền chức năng</span>
                    <h5 class="mb-0">
                        {{ chon_chuc_vu.ten_chuc_vu || 'Chọn một chức vụ để phân quyền' }}
                    </h5>
                </div>
                <span class="permission-count-badge">{{ list_phan_quyen.length }} quyền đã cấp</span>
            </div>

            <div class="permission-assignment-grid">
                <div class="permission-panel">
                    <div class="permission-panel-head">
                        <h6 class="mb-0">Chức năng hệ thống</h6>
                        <small>{{ list_chuc_nang.length }} chức năng</small>
                    </div>
                    <div class="permission-table-shell compact">
                        <table class="table table-sm permission-table permission-feature-table mb-0">
                            <thead>
                                <tr>
                                    <th class="col-index">#</th>
                                    <th>Tên chức năng</th>
                                    <th class="col-grant">Cấp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(value, index) in paginatedChucNang" :key="value.id || index"
                                    :class="{ 'is-muted': isPermissionAssigned(value.id) }">
                                    <td class="text-center fw-bold">{{ (chucNangPage - 1) * pageSize + index + 1 }}</td>
                                    <td>{{ value.ten_chuc_nang }}</td>
                                    <td class="text-center">
                                        <button class="btn btn-sm permission-pill-btn"
                                            :class="isPermissionAssigned(value.id) ? 'btn-outline-secondary' : 'btn-success'"
                                            :disabled="!chon_chuc_vu.id || isPermissionAssigned(value.id)"
                                            @click="capQuyen(value.id)">
                                            {{ isPermissionAssigned(value.id) ? 'Đã cấp' : 'Cấp' }}
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <AdminPagination :total="list_chuc_nang.length" :page-size="pageSize" v-model:page="chucNangPage" />
                </div>

                <div class="permission-panel">
                    <div class="permission-panel-head">
                        <h6 class="mb-0">Quyền hiện có</h6>
                        <small>{{ chon_chuc_vu.ten_chuc_vu || 'Chưa chọn chức vụ' }}</small>
                    </div>
                    <div v-if="!chon_chuc_vu.id" class="permission-empty-state">
                        Chọn một chức vụ bên trái để xem và cấp quyền.
                    </div>
                    <div v-else-if="list_phan_quyen.length === 0" class="permission-empty-state">
                        Chức vụ này chưa có quyền nào.
                    </div>
                    <div v-else class="permission-table-shell compact">
                        <table class="table table-sm permission-table permission-feature-table mb-0">
                            <thead>
                                <tr>
                                    <th class="col-index">#</th>
                                    <th>Tên chức năng</th>
                                    <th class="col-grant">Gỡ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(value, index) in paginatedPhanQuyen" :key="value.id || index">
                                    <td class="text-center fw-bold">{{ (phanQuyenPage - 1) * pageSize + index + 1 }}</td>
                                    <td>{{ value.ten_chuc_nang }}</td>
                                    <td class="text-center">
                                        <button class="btn btn-danger btn-sm permission-pill-btn" @click="xoaQuyen(value)">
                                            Xóa
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <AdminPagination :total="list_phan_quyen.length" :page-size="pageSize" v-model:page="phanQuyenPage" />
                </div>
            </div>
        </div>
    </section>
    <!-- Modal Thêm Mới Chức Vụ -->
    <div class="modal fade" id="themMoiModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="exampleModalLabel">Thêm Mới Chức Vụ</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label>Tên Chức Vụ</label>
                        <input type="text" class="form-control mt-1" v-model="create_chuc_vu.ten_chuc_vu"
                            placeholder="Nhập tên chức vụ">
                        <div class="text-danger small" role="alert">{{ roleErrors.ten_chuc_vu?.[0] }}</div>
                    </div>
                    <div class="mb-2">
                        <label>Slug Chức Vụ</label>
                        <input type="text" class="form-control mt-1" v-model="create_chuc_vu.slug_chuc_vu"
                            placeholder="Nhập slug chức vụ">
                        <div class="text-danger small" role="alert">{{ roleErrors.slug_chuc_vu?.[0] }}</div>
                    </div>
                    <div class="mb-2">
                        <label>Trạng Thái</label>
                        <select class="form-select mt-1" v-model="create_chuc_vu.tinh_trang">
                            <option value="1">Hoạt Động</option>
                            <option value="0">Tạm Dừng</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button @click="taoChucVu()" type="button" class="btn btn-primary" :disabled="roleSaving">Tạo
                        Mới</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal Cập Nhật Chức Vụ -->
    <div class="modal fade" id="updateModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="exampleModalLabel">Cập Nhật Chức Vụ</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label>Tên Chức Vụ</label>
                        <input type="text" class="form-control mt-1" v-model="update_chuc_vu.ten_chuc_vu"
                            placeholder="Nhập tên chức vụ">
                        <div class="text-danger small" role="alert">{{ roleErrors.ten_chuc_vu?.[0] }}</div>
                    </div>
                    <div class="mb-2">
                        <label>Slug Chức Vụ</label>
                        <input type="text" class="form-control mt-1" v-model="update_chuc_vu.slug_chuc_vu"
                            placeholder="Nhập slug chức vụ">
                        <div class="text-danger small" role="alert">{{ roleErrors.slug_chuc_vu?.[0] }}</div>
                    </div>
                    <div class="mb-2">
                        <label>Trạng Thái</label>
                        <select class="form-select mt-1" v-model="update_chuc_vu.tinh_trang">
                            <option value="1">Hoạt Động</option>
                            <option value="0">Tạm Dừng</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button @click="capNhatChucVu()" type="button" class="btn btn-primary" :disabled="roleSaving">Cập
                        Nhật</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal Xóa Chức Vụ -->
    <div class="modal fade" id="delModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="exampleModalLabel">Xóa Chức Vụ</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning border-0 bg-warning alert-dismissible fade show py-2">
                        <div class="alert alert-warning border-0 bg-warning alert-dismissible fade show py-2">
                            <div class="d-flex align-items-center">
                                <div class="font-35 text-dark"><i class="bx bx-info-circle"></i>
                                </div>
                                <div class="ms-3">
                                    <h6 class="mb-0 text-dark">Bạn có chắc chắn muốn xóa chức vụ
                                        <b> {{ delete_chuc_vu.ten_chuc_vu }} </b>
                                        này không?
                                    </h6>
                                    <div class="text-dark"><b>Lưu ý: </b>Điều này không thể hoàn tác khi nhấn xác nhận
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button @click="xoaChucVu()" type="button" class="btn btn-danger"
                        data-bs-dismiss="modal">Xóa</button>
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
            list_chuc_nang: [],
            list_chuc_vu: [],
            create_chuc_vu: {
                'tinh_trang': 1,
            },
            update_chuc_vu: {},
            roleErrors: {},
            roleSaving: false,
            delete_chuc_vu: {},
            delete_quyen: {},
            create_phan_quyen: {
                chuc_nang_id: null,
            },
            list_phan_quyen: [],
            chucVuPage: 1,
            chucNangPage: 1,
            phanQuyenPage: 1,
            pageSize: 50,
            tim_kiem: {
                noi_dung: ''
            },
            chon_chuc_vu: {},
        }
    },
    computed: {
        paginatedChucVu() {
            const start = (this.chucVuPage - 1) * this.pageSize;
            return this.list_chuc_vu.slice(start, start + this.pageSize);
        },
        paginatedChucNang() {
            const start = (this.chucNangPage - 1) * this.pageSize;
            return this.list_chuc_nang.slice(start, start + this.pageSize);
        },
        paginatedPhanQuyen() {
            const start = (this.phanQuyenPage - 1) * this.pageSize;
            return this.list_phan_quyen.slice(start, start + this.pageSize);
        },
        assignedPermissionIds() {
            return new Set(this.list_phan_quyen.map((item) => Number(item.id_chuc_nang || item.id)));
        },
    },
    watch: {
        list_chuc_vu() {
            this.clampPage('chucVuPage', this.list_chuc_vu.length);
        },
        list_chuc_nang() {
            this.clampPage('chucNangPage', this.list_chuc_nang.length);
        },
        list_phan_quyen() {
            this.phanQuyenPage = 1;
            this.clampPage('phanQuyenPage', this.list_phan_quyen.length);
        },
    },
    mounted() {
        this.layDataChucVu();
        this.layDataChucNang();
    },
    methods: {
        clampPage(pageKey, total) {
            const totalPages = Math.max(1, Math.ceil(total / this.pageSize));
            if (this[pageKey] > totalPages) {
                this[pageKey] = totalPages;
            }
        },
        timKiem() {
            this.chucVuPage = 1;
            axios.post(apiUrl('admin/chuc-vu/search'), this.tim_kiem, {
                    headers: {
                        Authorization: 'Bearer ' + localStorage.getItem("key_admin")
                    }
                })
                .then((res) => {
                    this.list_chuc_vu = res.data.data;
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        layDataChucVu() {
            axios.get(apiUrl('admin/chuc-vu/get-data'), {
                    headers: {
                        Authorization: 'Bearer ' + localStorage.getItem("key_admin")
                    }
                })
                .then(response => {
                    if(response.data.status) {
                        this.list_chuc_vu = response.data.data;
                        this.$toast.success(response.data.message);
                    } else {
                        this.$toast.error(response.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        layDataChucNang() {
            axios.get(apiUrl('admin/chuc-nang/get-data'), {
                    headers: {
                        Authorization: 'Bearer ' + localStorage.getItem("key_admin")
                    }
                })
                .then(response => {
                    if(response.data.status) {
                        this.list_chuc_nang = response.data.data;
                        this.$toast.success(response.data.message);
                    } else {
                        this.$toast.error(response.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        taoChucVu() { return this.saveRole(false); },
        capNhatChucVu() { return this.saveRole(true); },
        async saveRole(editing) {
            if (this.roleSaving) return;
            this.roleErrors = {};
            const role = editing ? this.update_chuc_vu : this.create_chuc_vu;
            if (!role.ten_chuc_vu?.trim()) this.roleErrors.ten_chuc_vu = ['Vui lòng nhập tên chức vụ.'];
            if (!role.slug_chuc_vu?.trim()) this.roleErrors.slug_chuc_vu = ['Vui lòng nhập slug chức vụ.'];
            if (Object.keys(this.roleErrors).length) return;
            this.roleSaving = true;
            try {
                const res = await axios.post(apiUrl(editing ? 'admin/chuc-vu/update' : 'admin/chuc-vu/add-data'), role, {
                    headers: { Authorization: 'Bearer ' + localStorage.getItem('key_admin') },
                });
                if (!res.data.status) { this.$toast.error(res.data.message); return; }
                this.$toast.success(res.data.message);
                document.querySelector(editing ? '#updateModal .btn-close' : '#themMoiModal .btn-close')?.click();
                if (!editing) this.create_chuc_vu = { tinh_trang: 1 };
                this.layDataChucVu();
            } catch (error) {
                this.roleErrors = error.response?.data?.errors || {};
                if (!Object.keys(this.roleErrors).length) this.$toast.error(error.response?.data?.message || 'Chưa lưu được chức vụ. Vui lòng thử lại.');
            } finally { this.roleSaving = false; }
        },
        xoaChucVu() {
            axios.post(apiUrl('admin/chuc-vu/delete'), this.delete_chuc_vu, {
                    headers: {
                        Authorization: 'Bearer ' + localStorage.getItem("key_admin")
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.$toast.success(res.data.message);
                        this.layDataChucVu();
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
        doiTrangThai(payload) {
            axios.post(apiUrl('admin/chuc-vu/change-status'), payload, {
                headers: {
                    Authorization: 'Bearer ' + localStorage.getItem("key_admin")
                }
            })
                .then((res) => {
                    if (res.data.status) {
                        this.$toast.success(res.data.message);
                        this.layDataChucVu();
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
        capQuyen(id_chuc_nang) {
            if (!this.chon_chuc_vu.id) {
                this.$toast.warning('Vui lòng chọn chức vụ trước khi cấp quyền!');
                return;
            }

            if (this.isPermissionAssigned(id_chuc_nang)) {
                this.$toast.info('Chức vụ này đã có quyền được chọn.');
                return;
            }

            var payload = {
                'id_chuc_vu': this.chon_chuc_vu.id,
                'id_chuc_nang': id_chuc_nang
            };

            axios
                .post(apiUrl('admin/phan-quyen/chi-tiet-phan-quyen/add-data'), payload, {
                    headers: {
                        Authorization: 'Bearer ' + localStorage.getItem("key_admin")
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.$toast.success(res.data.message);
                        this.phanQuyen(this.chon_chuc_vu);
                    } else {
                        this.$toast.error(res.data.message)
                    }
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        isPermissionAssigned(id_chuc_nang) {
            return this.assignedPermissionIds.has(Number(id_chuc_nang));
        },
        phanQuyen(value) {
            this.chon_chuc_vu = value;
            axios
                .post(apiUrl('admin/phan-quyen/chi-tiet-phan-quyen/data'), this.chon_chuc_vu, {
                    headers: {
                        Authorization: 'Bearer ' + localStorage.getItem("key_admin")
                    }
                })
                .then((res) => {
                    this.list_phan_quyen = res.data.data;
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v, i) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        xoaQuyen(value) {
            axios
                .post(apiUrl('admin/phan-quyen/chi-tiet-phan-quyen/delete'), value, {
                    headers: {
                        Authorization: 'Bearer ' + localStorage.getItem("key_admin")
                    }
                })
                .then((res) => {
                    if (res.data.status){
                        this.$toast.success(res.data.message);
                        this.phanQuyen(this.chon_chuc_vu);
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
        }
    }
}
</script>

<style scoped>
.permission-workspace {
    display: grid;
    grid-template-columns: minmax(440px, 0.95fr) minmax(620px, 1.35fr);
    gap: 18px;
    align-items: start;
    max-width: 1380px;
    margin: 0 auto;
}

.permission-card {
    width: 100%;
    overflow: hidden;
    border: 1px solid rgba(148, 163, 184, 0.18);
    border-radius: 12px;
    background: rgba(8, 14, 30, 0.88);
    box-shadow: 0 18px 50px rgba(0, 0, 0, 0.18);
}

.permission-card-header,
.permission-panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 16px;
    border-bottom: 1px solid rgba(148, 163, 184, 0.16);
}

.permission-card-header h5,
.permission-panel-head h6 {
    color: #f8fafc;
    font-weight: 800;
}

.permission-kicker,
.permission-panel-head small {
    display: block;
    color: #94a3b8;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
}

.permission-toolbar {
    padding: 14px 16px 0;
}

.permission-search .input-group-text,
.permission-search .form-control {
    min-height: 40px;
    border-color: rgba(148, 163, 184, 0.22);
    background: rgba(2, 6, 23, 0.62);
    color: #e5e7eb;
}

.permission-search .form-control::placeholder {
    color: #64748b;
}

.permission-action-btn,
.permission-pill-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-height: 32px;
    padding: 6px 12px;
    border-radius: 999px;
    white-space: nowrap;
}

.permission-count-badge {
    display: inline-flex;
    align-items: center;
    min-height: 30px;
    padding: 5px 10px;
    border-radius: 999px;
    background: rgba(14, 165, 233, 0.16);
    color: #7dd3fc;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}

.permission-assignment-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    align-items: start;
    padding: 16px;
}

.permission-panel {
    overflow: hidden;
    border: 1px solid rgba(148, 163, 184, 0.14);
    border-radius: 10px;
    background: rgba(2, 6, 23, 0.3);
}

.permission-panel-head {
    padding: 12px 14px;
}

.permission-table-shell {
    padding: 14px 16px 16px;
}

.permission-table-shell.compact {
    padding: 0;
}

.permission-table {
    width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    color: #e5e7eb;
}

.permission-table thead th {
    padding: 12px 10px;
    border-bottom: 1px solid rgba(148, 163, 184, 0.22);
    background: rgba(15, 23, 42, 0.82);
    color: #f8fafc;
    font-size: 13px;
    font-weight: 800;
    text-align: left;
}

.permission-table tbody td {
    padding: 10px;
    border-bottom: 1px solid rgba(148, 163, 184, 0.14);
    vertical-align: middle;
    word-break: break-word;
}

.permission-table tbody tr:last-child td {
    border-bottom: 0;
}

.permission-table tbody tr:hover {
    background: rgba(59, 130, 246, 0.08);
}

.permission-table tbody tr.is-selected {
    background: rgba(14, 165, 233, 0.12);
}

.permission-table tbody tr.is-muted {
    color: #94a3b8;
}

.permission-role-table .col-index,
.permission-feature-table .col-index {
    width: 46px;
    text-align: center;
}

.permission-role-table .col-status {
    width: 118px;
    text-align: center;
}

.permission-role-table .col-grant,
.permission-feature-table .col-grant {
    width: 96px;
    text-align: center;
}

.permission-role-table .col-actions {
    width: 92px;
    text-align: center;
}

.permission-name-btn {
    display: inline;
    width: 100%;
    padding: 0;
    border: 0;
    background: transparent;
    color: inherit;
    font-weight: 700;
    text-align: left;
}

.permission-name-btn:hover,
.permission-name-btn:focus {
    color: #38bdf8;
    border-color: transparent;
    outline: none;
}

.permission-icon-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    padding: 0;
    border: 1px solid rgba(148, 163, 184, 0.16);
    border-radius: 8px;
    background: rgba(15, 23, 42, 0.68);
}

.permission-icon-btn + .permission-icon-btn {
    margin-left: 6px;
}

.permission-empty-state {
    margin: 14px;
    padding: 24px 16px;
    border: 1px dashed rgba(148, 163, 184, 0.28);
    border-radius: 10px;
    color: #94a3b8;
    text-align: center;
    background: rgba(15, 23, 42, 0.34);
}

:deep(.permission-card .pagination),
:deep(.permission-panel .pagination) {
    margin-right: 16px;
}

:deep(.permission-card > .d-flex),
:deep(.permission-panel > .d-flex) {
    padding: 0 16px 14px;
}

@media (max-width: 1320px) {
    .permission-workspace {
        grid-template-columns: 1fr;
        max-width: 980px;
    }
}

@media (max-width: 860px) {
    .permission-assignment-grid {
        grid-template-columns: 1fr;
    }

    .permission-card-header,
    .permission-panel-head {
        align-items: flex-start;
        flex-direction: column;
    }

    .permission-role-table .col-status,
    .permission-role-table .col-grant,
    .permission-feature-table .col-grant,
    .permission-role-table .col-actions {
        width: 84px;
    }
}
</style>
