<template>
    <div class="row">
        <div class="col-lg-12">
            <div class="card radius-10 border-top border-0 border-3 border-info">
                <div class="card-header d-flex justify-content-between">
                    <h4 class="mt-2">DANH SÁCH BÀI VIẾT</h4>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
                        Thêm bài viết
                    </button>
                </div>
                <div class="card-body table-responsive">
                    <div class="row g-2 align-items-center mb-3">
                        <div class="col-lg-5 col-md-8">
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input v-model="searchQuery" type="text" class="form-control"
                                    placeholder="Tìm theo tiêu đề, mô tả, nội dung, tag...">
                            </div>
                        </div>
                        <div class="col-lg-7 col-md-4 text-md-end">
                            <span class="badge bg-primary">{{ filteredBaiViet.length }} / {{ list_bai_viet.length }} bài viết</span>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr class="bg-primary text-light text-nowrap">
                                    <th class="text-center">#</th>
                                    <th class="text-center">Tiêu Đề</th>
                                    <th class="text-center">Mô tả ngắn</th>
                                    <th class="text-center">Nội Dung</th>
                                    <th class="text-center">Hình Ảnh</th>
                                    <th class="text-center">Tag</th>
                                    <th class="text-center">Trạng Thái</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="filteredBaiViet.length === 0">
                                    <td colspan="8" class="text-center text-secondary py-4">
                                        Không tìm thấy bài viết phù hợp.
                                    </td>
                                </tr>
                                <tr v-for="(value, index) in paginatedBaiViet" :key="value.id">
                                    <th class="align-middle text-center">{{ (currentPage - 1) * pageSize + index + 1 }}</th>
                                    <td class="align-middle text-wrap">{{ value.tieu_de }}</td>
                                    <td class="align-middle text-wrap">{{ value.mo_ta_ngan }}</td>
                                    <td class="align-middle text-center" style="width: 100px;">
                                        <i class="fa-solid fa-circle-info fa-2x text-info" 
                                            style="cursor: pointer;" 
                                            @click="Object.assign(chi_tiet_bai_viet, value)"
                                            data-bs-toggle="modal"
                                            data-bs-target="#chiTietModal"></i>
                                    </td>
                                    <td class="align-middle text-center text-nowrap" style="width: 250px;">
                                        <img :src="value.hinh_anh || 'https://be24.deloydz.com/images/no-image.png'" 
                                            alt="Hình Ảnh" 
                                            class="img-fluid rounded"
                                            style="height: 100px; object-fit: cover; width: 100%;">
                                    </td>
                                    <td class="align-middle text-wrap">{{ value.tag }}</td>
                                    <td class="align-middle text-center text-nowrap" style="width: 100px;">
                                        <button 
                                            v-if="value.tinh_trang == 1"
                                            class="btn btn-success w-100"
                                            style="color: white;">
                                            Hiển Thị
                                        </button>
                                        <button 
                                            v-else
                                            class="btn btn-secondary w-100"
                                            style="color: white;">
                                            Tạm Tắt
                                        </button>
                                    </td>
                                    <td class="align-middle text-center text-nowrap" style="width: 150px;">
                                        <button 
                                            class="btn btn-info text-light me-2" 
                                            @click="edit_bai_viet = { ...value }; articleErrors = {}; editImage = null"
                                            data-bs-toggle="modal"
                                            data-bs-target="#updateModal">
                                            Cập nhật
                                        </button>
                                        <button 
                                            class="btn btn-danger" 
                                            @click="Object.assign(del_bai_viet, value)"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteModal">
                                            Xóa Bỏ
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <AdminPagination :total="filteredBaiViet.length" :page-size="pageSize" v-model:page="currentPage" />
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Thêm Mới -->

    <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Thêm Bài Viết Mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label>Tiêu Đề</label>
                        <input aria-label="Tiêu đề bài viết mới" type="text" class="form-control mt-1" :class="{ 'is-invalid': articleErrors.tieu_de }" v-model="create_bai_viet.tieu_de" />
                        <div class="invalid-feedback">{{ articleErrors.tieu_de?.[0] }}</div>
                    </div>
                    <div class="mb-2">
                        <label>Mô tả ngắn</label>
                        <textarea class="form-control mt-1" rows="1" v-model="create_bai_viet.mo_ta_ngan"></textarea>
                    </div>
                    <div class="mb-2">
                        <label>Nội Dung</label>
                        <textarea aria-label="Nội dung bài viết mới" class="form-control mt-1" :class="{ 'is-invalid': articleErrors.noi_dung }" rows="3" v-model="create_bai_viet.noi_dung"></textarea>
                        <div class="invalid-feedback">{{ articleErrors.noi_dung?.[0] }}</div>
                    </div>
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="mb-2">
                                <label>Hình Ảnh</label>
                                <input type="text" class="form-control mt-1" v-model="create_bai_viet.hinh_anh" />
                                <input aria-label="Tải ảnh bài viết mới" type="file" class="form-control mt-2" accept="image/jpeg,image/png" @change="selectArticleImage($event, 'createImage')" />
                                <small>Ảnh JPG/PNG tối đa 2 MB, hoặc nhập URL ảnh.</small>
                                <div class="text-danger small" role="alert">{{ (articleErrors.hinh_anh_file || articleErrors.hinh_anh)?.[0] }}</div>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="mb-2">
                                <label>Tag</label>
                                <input type="text" class="form-control mt-1" v-model="create_bai_viet.tag" />
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="mb-2">
                                <label>Trạng Thái</label>
                                <select class="form-select mt-1" v-model="create_bai_viet.tinh_trang">
                                    <option value="0">Tạm Tắt</option>
                                    <option value="1">Hiển Thị</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
                    </button>
                    <button type="button" class="btn btn-primary" :disabled="articleSaving" @click="themBaiViet()">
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
                    <h5 class="modal-title">Cập Nhật Bài Viết</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label>Tiêu Đề</label>
                        <input aria-label="Tiêu đề bài viết" type="text" class="form-control mt-1" :class="{ 'is-invalid': articleErrors.tieu_de }" v-model="edit_bai_viet.tieu_de" />
                        <div class="invalid-feedback">{{ articleErrors.tieu_de?.[0] }}</div>
                    </div>
                    <div class="mb-2">
                        <label>Mô tả ngắn</label>
                        <textarea class="form-control mt-1" rows="1" v-model="edit_bai_viet.mo_ta_ngan"></textarea>
                    </div>
                    <div class="mb-2">
                        <label>Nội Dung</label>
                        <textarea aria-label="Nội dung bài viết" class="form-control mt-1" :class="{ 'is-invalid': articleErrors.noi_dung }" rows="3" v-model="edit_bai_viet.noi_dung"></textarea>
                        <div class="invalid-feedback">{{ articleErrors.noi_dung?.[0] }}</div>
                    </div>
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="mb-2">
                                <label>Hình Ảnh</label>
                                <input type="text" class="form-control mt-1" v-model="edit_bai_viet.hinh_anh" />
                                <input aria-label="Tải ảnh bài viết" type="file" class="form-control mt-2" accept="image/jpeg,image/png" @change="selectArticleImage($event, 'editImage')" />
                                <small>Ảnh JPG/PNG tối đa 2 MB, hoặc giữ URL ảnh hiện tại.</small>
                                <div class="text-danger small" role="alert">{{ (articleErrors.hinh_anh_file || articleErrors.hinh_anh)?.[0] }}</div>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="mb-2">
                                <label>Tag</label>
                                <input type="text" class="form-control mt-1" v-model="edit_bai_viet.tag" />
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <div class="mb-2">
                                <label>Trạng Thái</label>
                                <select class="form-select mt-1" v-model="edit_bai_viet.tinh_trang">
                                    <option value="0">Tạm Tắt</option>
                                    <option value="1">Hiển Thị</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
                    </button>
                    <button type="button" class="btn btn-success" :disabled="articleSaving" @click="capNhatBaiViet()">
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
                    <h5 class="modal-title">Xóa Bài Viết</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger border-0 bg-warning alert-dismissible fade show py-2">
                        <div class="d-flex align-items-center">
                            <div class="font-35 text-dark"><i class="bx bx-info-circle"></i>
                            </div>
                            <div class="ms-3">
                                <h6 class="mb-0 text-dark">Bạn có chắc chắn muốn xóa bài viết
                                    <b> {{ del_bai_viet.tieu_de }} </b>
                                    này không?
                                </h6>
                                <div class="text-dark"><b>Lưu ý: </b>Điều này không thể hoàn tác khi nhấn xác nhận</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Hủy Bỏ
                    </button>
                        <button type="button" class="btn btn-danger" data-bs-dismiss="modal" @click="xoaBaiViet()">
                        Xác nhận
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- modal chi tiết -->
    <div class="modal fade" id="chiTietModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Chi Tiết Nội Dung Bài Viết</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-0" v-html="chi_tiet_bai_viet.noi_dung">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Đóng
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
            list_bai_viet: [],
            list_tag: [],
            searchQuery: '',
            currentPage: 1,
            pageSize: 50,
            articleErrors: {},
            articleSaving: false,
            createImage: null,
            editImage: null,
            create_bai_viet: {
                tieu_de: '',
                mo_ta_ngan: '',
                noi_dung: '',
                hinh_anh: '',
                tag: '',
                tinh_trang: 1,
            },
            edit_bai_viet: {
                id: '',
                tieu_de: '',
                mo_ta_ngan: '',
                noi_dung: '',
                hinh_anh: '',
                tag: '',
                tinh_trang: '',
            },
            del_bai_viet: {
                id: '',
            },
            chi_tiet_bai_viet: {
                id: '',
            },
        }
    },
    computed: {
        filteredBaiViet() {
            return this.list_bai_viet.filter((item) => matchesSearch(item, this.searchQuery, [
                'tieu_de',
                'mo_ta_ngan',
                'noi_dung',
                'tag',
                (value) => value.tinh_trang == 1 ? 'Hiển thị' : 'Tạm tắt',
            ]));
        },
        paginatedBaiViet() {
            const start = (this.currentPage - 1) * this.pageSize;
            return this.filteredBaiViet.slice(start, start + this.pageSize);
        },
    },
    watch: {
        searchQuery() {
            this.currentPage = 1;
        },
        filteredBaiViet() {
            const totalPages = Math.max(1, Math.ceil(this.filteredBaiViet.length / this.pageSize));
            if (this.currentPage > totalPages) {
                this.currentPage = totalPages;
            }
        },
    },
    methods: {
        selectArticleImage(event, field) {
            const file = event.target.files?.[0] || null;
            this.articleErrors = {};
            if (file && (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 2 * 1024 * 1024)) {
                this.articleErrors = { hinh_anh_file: ['Chọn ảnh JPG/PNG không quá 2 MB.'] };
                this[field] = null;
                event.target.value = '';
                return;
            }
            this[field] = file;
        },
        async saveArticle(editing) {
            if (this.articleSaving) return;
            this.articleErrors = {};
            const article = editing ? this.edit_bai_viet : this.create_bai_viet;
            const image = editing ? this.editImage : this.createImage;
            if (!article.tieu_de?.trim()) this.articleErrors.tieu_de = ['Vui lòng nhập tiêu đề bài viết.'];
            if (!article.noi_dung?.replace(/<[^>]*>/g, '').trim()) this.articleErrors.noi_dung = ['Vui lòng nhập nội dung bài viết.'];
            if (!image && !article.hinh_anh?.trim()) this.articleErrors.hinh_anh = ['Vui lòng chọn ảnh bài viết.'];
            if (Object.keys(this.articleErrors).length) return;
            const payload = image ? new FormData() : { ...article };
            if (image) {
                for (const [key, value] of Object.entries(article)) payload.append(key, value ?? '');
                payload.append('hinh_anh_file', image);
            }
            this.articleSaving = true;
            try {
                const res = await axios.post(apiUrl(editing ? 'admin/bai-viet/update' : 'admin/bai-viet/add-data'), payload, {
                    headers: { Authorization: 'Bearer ' + localStorage.getItem('key_admin') },
                });
                if (!res.data.status) { this.$toast.error(res.data.message); return; }
                this.$toast.success(res.data.message);
                document.querySelector(editing ? '#updateModal .btn-close' : '#addModal .btn-close')?.click();
                if (!editing) {
                    this.create_bai_viet = { tieu_de: '', mo_ta_ngan: '', noi_dung: '', hinh_anh: '', tag: '', tinh_trang: 1 };
                    this.createImage = null;
                }
                this.loadDataBaiViet();
            } catch (error) {
                this.articleErrors = error.response?.data?.errors || {};
                if (!Object.keys(this.articleErrors).length) this.$toast.error(error.response?.data?.message || 'Chưa lưu được bài viết. Vui lòng thử lại.');
            } finally { this.articleSaving = false; }
        },
        loadDataBaiViet() {
            axios
                .get(apiUrl('admin/bai-viet/get-data'), {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if(res.data.status) {
                    this.list_bai_viet = res.data.data;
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
                })
                .catch((err) => {
                    this.$toast.error(err.response.data.message);
                });
        },
        themBaiViet() { return this.saveArticle(false); },
        capNhatBaiViet() { return this.saveArticle(true); },
        xoaBaiViet() {
            axios
                .post(apiUrl('admin/bai-viet/delete'), this.del_bai_viet, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if(res.data.status) {
                        this.loadDataBaiViet();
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
    },
    mounted() {
        this.loadDataBaiViet();
    },
}
</script>
<style></style>
