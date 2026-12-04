<template>
    <div class="row">
        <div class="col-lg-12">
            <div class="card radius-10 border-top border-0 border-3 border-info">
                <div class="card-header d-flex align-items-center justify-content-between gap-2 flex-wrap">
                    <div>
                        <h4 class="mb-0"><b>DANH SÁCH SLIDE</b></h4>
                        <small class="text-muted">Quản lý banner hiển thị ở trang chủ</small>
                    </div>
                    <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#slideCreateModal">
                        <i class="fa-solid fa-plus me-1"></i> Thêm slide
                    </button>
                </div>

                <div class="card-body">
                    <div class="row g-2 align-items-center mb-3">
                        <div class="col-lg-5 col-md-8">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    class="form-control"
                                    placeholder="Tìm theo tiêu đề, link ảnh, trạng thái..."
                                >
                            </div>
                        </div>
                        <div class="col-lg-7 col-md-4 text-md-end">
                            <span class="badge bg-primary">{{ filteredSlides.length }} / {{ list_slide.length }} slide</span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle">
                            <thead>
                                <tr class="bg-primary text-light text-nowrap">
                                    <th class="text-center" style="width: 70px;">#</th>
                                    <th class="text-center" style="width: 180px;">Ảnh</th>
                                    <th>Tiêu đề</th>
                                    <th>Link ảnh</th>
                                    <th class="text-center" style="width: 150px;">Trạng thái</th>
                                    <th class="text-center" style="width: 190px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="filteredSlides.length === 0">
                                    <td colspan="6" class="text-center text-secondary py-4">
                                        Không tìm thấy slide phù hợp.
                                    </td>
                                </tr>
                                <tr v-for="(item, index) in paginatedSlides" :key="item.id || index">
                                    <td class="text-center fw-bold">{{ (currentPage - 1) * pageSize + index + 1 }}</td>
                                    <td class="text-center">
                                        <img
                                            v-if="item.hinh_anh"
                                            :src="item.hinh_anh"
                                            class="slide-thumb"
                                            alt="Ảnh slide"
                                        >
                                        <span v-else class="badge bg-secondary">Chưa có ảnh</span>
                                    </td>
                                    <td>
                                        <div class="fw-bold">{{ item.tieu_de }}</div>
                                        <small class="text-muted">ID: {{ item.id }}</small>
                                    </td>
                                    <td class="slide-link">
                                        <a v-if="item.hinh_anh" :href="item.hinh_anh" target="_blank" rel="noopener">
                                            {{ item.hinh_anh }}
                                        </a>
                                        <span v-else>-</span>
                                    </td>
                                    <td class="text-center">
                                        <button
                                            v-if="Number(item.tinh_trang) === 1"
                                            class="btn btn-sm btn-success w-100"
                                            type="button"
                                            @click="changeStatusSlide(item)"
                                        >
                                            <i class="fa-solid fa-circle-check me-1"></i> Hiển thị
                                        </button>
                                        <button
                                            v-else
                                            class="btn btn-sm btn-warning text-dark w-100"
                                            type="button"
                                            @click="changeStatusSlide(item)"
                                        >
                                            <i class="fa-solid fa-circle-pause me-1"></i> Tạm tắt
                                        </button>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <button
                                            class="btn btn-sm btn-info text-light me-2"
                                            type="button"
                                            data-bs-toggle="modal"
                                            data-bs-target="#slideUpdateModal"
                                            @click="openUpdate(item)"
                                        >
                                            Cập nhật
                                        </button>
                                        <button
                                            class="btn btn-sm btn-danger"
                                            type="button"
                                            data-bs-toggle="modal"
                                            data-bs-target="#slideDeleteModal"
                                            @click="Object.assign(delete_slide, item)"
                                        >
                                            Xóa
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <AdminPagination :total="filteredSlides.length" :page-size="pageSize" v-model:page="currentPage" />
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="slideCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Thêm slide</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-lg-12">
                            <label class="form-label">Tiêu đề</label>
                            <input v-model="create_slide.tieu_de" type="text" class="form-control" placeholder="Nhập tiêu đề slide">
                        </div>
                        <div class="col-lg-12">
                            <label class="form-label">Link ảnh</label>
                            <input v-model="create_slide.hinh_anh" type="text" class="form-control" placeholder="https://...">
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label">Trạng thái</label>
                            <select v-model="create_slide.tinh_trang" class="form-select">
                                <option value="1">Hiển thị</option>
                                <option value="0">Tạm tắt</option>
                            </select>
                        </div>
                        <div class="col-lg-8">
                            <label class="form-label">Xem trước</label>
                            <div class="slide-preview-box">
                                <img v-if="create_slide.hinh_anh" :src="create_slide.hinh_anh" alt="Xem trước slide">
                                <span v-else class="text-muted">Nhập link ảnh để xem trước</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button @click="addSlide()" type="button" class="btn btn-primary" data-bs-dismiss="modal">
                        Thêm slide
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="slideUpdateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cập nhật slide</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-lg-12">
                            <label class="form-label">Tiêu đề</label>
                            <input v-model="update_slide.tieu_de" type="text" class="form-control" placeholder="Nhập tiêu đề slide">
                        </div>
                        <div class="col-lg-12">
                            <label class="form-label">Link ảnh</label>
                            <input v-model="update_slide.hinh_anh" type="text" class="form-control" placeholder="https://...">
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label">Trạng thái</label>
                            <select v-model="update_slide.tinh_trang" class="form-select">
                                <option value="1">Hiển thị</option>
                                <option value="0">Tạm tắt</option>
                            </select>
                        </div>
                        <div class="col-lg-8">
                            <label class="form-label">Xem trước</label>
                            <div class="slide-preview-box">
                                <img v-if="update_slide.hinh_anh" :src="update_slide.hinh_anh" alt="Xem trước slide">
                                <span v-else class="text-muted">Chưa có ảnh</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button @click="updateSlide()" type="button" class="btn btn-success" data-bs-dismiss="modal">
                        Cập nhật
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="slideDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Xóa slide</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger mb-0" role="alert">
                        Bạn có chắc chắn muốn xóa slide
                        <strong>{{ delete_slide.tieu_de }}</strong> không?
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button @click="deleteSlide()" type="button" class="btn btn-danger" data-bs-dismiss="modal">
                        Xác nhận
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from 'axios';
import apiUrl from '../../../utils/api';
import { matchesSearch } from '../../../utils/search';

const blankSlide = () => ({
    tieu_de: '',
    hinh_anh: '',
    tinh_trang: '1',
});

export default {
    data() {
        return {
            list_slide: [],
            searchQuery: '',
            currentPage: 1,
            pageSize: 50,
            create_slide: blankSlide(),
            update_slide: {
                id: '',
                ...blankSlide(),
            },
            delete_slide: {
                id: '',
                tieu_de: '',
            },
        };
    },
    computed: {
        filteredSlides() {
            return this.list_slide.filter((item) => matchesSearch(item, this.searchQuery, [
                'tieu_de',
                'hinh_anh',
                (value) => Number(value.tinh_trang) === 1 ? 'Hiển thị hoạt động' : 'Tạm tắt ẩn',
            ]));
        },
        paginatedSlides() {
            const start = (this.currentPage - 1) * this.pageSize;
            return this.filteredSlides.slice(start, start + this.pageSize);
        },
    },
    watch: {
        searchQuery() {
            this.currentPage = 1;
        },
        filteredSlides() {
            const totalPages = Math.max(1, Math.ceil(this.filteredSlides.length / this.pageSize));
            if (this.currentPage > totalPages) {
                this.currentPage = totalPages;
            }
        },
    },
    mounted() {
        this.loadDataSlide();
    },
    methods: {
        authHeaders() {
            return {
                Authorization: 'Bearer ' + localStorage.getItem('key_admin'),
            };
        },
        showErrors(error) {
            const errors = error?.response?.data?.errors;
            if (errors) {
                Object.values(errors).forEach((value) => this.$toast.error(value[0]));
                return;
            }

            this.$toast.error(error?.response?.data?.message || 'Không thể kết nối máy chủ. Vui lòng thử lại.');
        },
        openUpdate(item) {
            this.update_slide = {
                id: item.id,
                tieu_de: item.tieu_de || '',
                hinh_anh: item.hinh_anh || '',
                tinh_trang: String(item.tinh_trang ?? '1'),
            };
        },
        loadDataSlide() {
            axios
                .get(apiUrl('admin/slide/get-data'), { headers: this.authHeaders() })
                .then((res) => {
                    if (res.data.status) {
                        this.list_slide = res.data.data || [];
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch(this.showErrors);
        },
        addSlide() {
            axios
                .post(apiUrl('admin/slide/add-data'), this.create_slide, { headers: this.authHeaders() })
                .then((res) => {
                    if (res.data.status) {
                        this.create_slide = blankSlide();
                        this.loadDataSlide();
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch(this.showErrors);
        },
        updateSlide() {
            axios
                .post(apiUrl('admin/slide/update'), this.update_slide, { headers: this.authHeaders() })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataSlide();
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch(this.showErrors);
        },
        deleteSlide() {
            axios
                .post(apiUrl('admin/slide/delete'), this.delete_slide, { headers: this.authHeaders() })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataSlide();
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch(this.showErrors);
        },
        changeStatusSlide(item) {
            axios
                .post(apiUrl('admin/slide/change-status'), { id: item.id }, { headers: this.authHeaders() })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataSlide();
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch(this.showErrors);
        },
    },
};
</script>

<style scoped>
.slide-thumb {
    width: 140px;
    height: 70px;
    object-fit: cover;
    border-radius: 6px;
    border: 1px solid rgba(148, 163, 184, 0.35);
}

.slide-link {
    max-width: 360px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.slide-preview-box {
    min-height: 120px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px dashed rgba(148, 163, 184, 0.5);
    border-radius: 8px;
    overflow: hidden;
    background: rgba(148, 163, 184, 0.08);
}

.slide-preview-box img {
    width: 100%;
    max-height: 220px;
    object-fit: cover;
}
</style>
