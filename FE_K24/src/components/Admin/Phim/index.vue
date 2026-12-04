<template>
    <section class="cinema-movie-admin-hero">
        <div class="row g-4 align-items-end">
            <div class="col-xl-8">
                <span class="cinema-dashboard-chip mb-3">
                    <i class="fa-solid fa-clapperboard"></i>
                        Quản lý phim
                </span>
                <h1 class="mb-3">Kho phim của rạp</h1>
                <p class="lead mb-0 opacity-75">
                    Quản lý poster, trailer, trạng thái chiếu và thông tin phim bằng giao diện thẻ phim trực quan.
                </p>
            </div>
            <div class="col-xl-4">
                <div class="row g-3">
                    <div class="col-4">
                        <div class="p-3 rounded-4 text-center" style="background: rgba(255,255,255,.10); border: 1px solid rgba(255,255,255,.12);">
                            <h3 class="fw-bold text-white mb-0">{{ list_phim.length }}</h3>
                            <small class="text-white fw-bold">Tổng phim</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-4 text-center" style="background: rgba(255,255,255,.10); border: 1px solid rgba(255,255,255,.12);">
                            <h3 class="fw-bold text-white mb-0">{{ countByStatus(2) }}</h3>
                            <small class="text-white fw-bold">Đang chiếu</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-3 rounded-4 text-center" style="background: rgba(255,255,255,.10); border: 1px solid rgba(255,255,255,.12);">
                            <h3 class="fw-bold text-white mb-0">{{ countByStatus(1) }}</h3>
                            <small class="text-white fw-bold">Sắp chiếu</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="admin-movie-toolbar">
        <div class="input-group">
            <span class="input-group-text"><i class="bx bx-search"></i></span>
            <input v-model="searchQuery" type="text" class="form-control" placeholder="Tìm theo tên phim, đạo diễn, thể loại...">
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn" :class="activeStatus === 'all' ? 'btn-primary' : 'btn-outline-danger'" @click="activeStatus = 'all'">
                Tất cả
            </button>
            <button type="button" class="btn" :class="activeStatus === '2' ? 'btn-primary' : 'btn-outline-danger'" @click="activeStatus = '2'">
                Đang chiếu
            </button>
            <button type="button" class="btn" :class="activeStatus === '1' ? 'btn-primary' : 'btn-outline-danger'" @click="activeStatus = '1'">
                Sắp chiếu
            </button>
            <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="fa-solid fa-plus me-2"></i>Thêm Phim
            </button>
        </div>
    </div>

    <div v-if="filteredMovies.length" class="admin-netflix-grid mb-4">
        <article class="admin-netflix-card" v-for="(item, index) in paginatedMovies" :key="item.id || index">
            <span class="badge admin-netflix-status" :class="statusClass(item.tinh_trang)">{{ statusLabel(item.tinh_trang) }}</span>
            <span class="admin-netflix-index">{{ (currentPage - 1) * pageSize + index + 1 }}</span>
            <div class="admin-netflix-poster">
                <img :src="posterSrc(item.hinh_anh)" :alt="item.ten_phim" @error="setPosterFallback">
            </div>
            <div class="admin-netflix-content">
                <h5 class="fw-bold mb-1 text-truncate" :title="item.ten_phim">{{ item.ten_phim }}</h5>
                <p class="small mb-0 text-white-50 text-truncate">
                    <i class="fa-solid fa-user-pen me-1"></i>{{ directorName(item.dao_dien) }}
                </p>
                <div class="admin-netflix-meta">
                    <span class="badge bg-light text-dark" v-if="item.thoi_luong">
                        <i class="fa-regular fa-clock me-1"></i>{{ item.thoi_luong }} phút
                    </span>
                    <span class="badge bg-light text-dark" v-if="item.quoc_gia">
                        <i class="fa-solid fa-location-dot me-1"></i>{{ item.quoc_gia }}
                    </span>
                    <span class="badge bg-light text-dark" v-if="item.ngay_phat_hanh">
                        {{ item.ngay_phat_hanh }}
                    </span>
                </div>
                <div class="d-flex gap-1 flex-wrap mb-3">
                    <span class="badge bg-dark" v-for="genre in splitGenres(item.the_loai)" :key="genre">{{ genre }}</span>
                </div>
                <div class="admin-netflix-actions">
                    <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#detailModal" @click="Object.assign(detail_phim, item)">
                        <i class="fa-solid fa-eye me-1"></i>Chi tiết
                    </button>
                    <button class="btn btn-info btn-sm text-white" data-bs-toggle="modal" data-bs-target="#updateModal" @click="editMovie(item)">
                        <i class="fa-solid fa-pen me-1"></i>Sửa
                    </button>
                    <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal" @click="Object.assign(delete_phim, item)">
                        <i class="fa-solid fa-trash me-1"></i>Xóa
                    </button>
                </div>
            </div>
        </article>
    </div>

    <div v-else class="card mb-4">
        <div class="card-body text-center py-5">
            <div class="cinema-service-icon mx-auto"><i class="fa-solid fa-film-slash"></i></div>
            <h4 class="fw-bold">Chưa có phim phù hợp</h4>
            <p class="text-secondary mb-0">Thử đổi bộ lọc hoặc thêm phim mới vào thư viện.</p>
        </div>
    </div>

    <AdminPagination :total="filteredMovies.length" :page-size="pageSize" v-model:page="currentPage" />

    <div class="card admin-movie-table-card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h4 class="mb-1 fw-bold">Danh sách quản trị phim</h4>
                <p class="text-secondary mb-0">Bảng chi tiết để kiểm tra nhanh dữ liệu và thao tác CRUD.</p>
            </div>
            <span class="badge bg-primary">{{ filteredMovies.length }} phim</span>
        </div>
        <div class="card-body table-responsive">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead>
                        <tr class="bg-primary text-light text-nowrap">
                            <th class="text-center">#</th>
                            <th class="text-center">Poster</th>
                            <th>Tên Phim</th>
                            <th>Đạo Diễn</th>
                            <th class="text-center">Ngày Phát Hành</th>
                            <th class="text-center">Quốc Gia</th>
                            <th class="text-center">Trạng Thái</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="text-nowrap" v-for="(item, index) in paginatedMovies" :key="item.id || index">
                            <th class="text-center">{{ (currentPage - 1) * pageSize + index + 1 }}</th>
                            <td class="text-center">
                                <img :src="posterSrc(item.hinh_anh)" :alt="item.ten_phim" class="admin-movie-thumb" @error="setPosterFallback">
                            </td>
                            <td>
                                <div class="fw-bold">{{ item.ten_phim }}</div>
                                <small class="text-secondary">{{ item.the_loai || 'Chưa cập nhật thể loại' }}</small>
                            </td>
                            <td class="admin-director-cell" :title="directorName(item.dao_dien)">
                                <span class="admin-director-name">{{ directorName(item.dao_dien) }}</span>
                            </td>
                            <td class="text-center">{{ item.ngay_phat_hanh }}</td>
                            <td class="text-center">{{ item.quoc_gia }}</td>
                            <td class="text-center">
                                <span class="badge" :class="statusClass(item.tinh_trang)">{{ statusLabel(item.tinh_trang) }}</span>
                            </td>
                            <td class="text-center" style="width: 240px;">
                                <button class="btn btn-secondary text-light me-2 mb-1" data-bs-toggle="modal"
                                    data-bs-target="#detailModal" @click="Object.assign(detail_phim, item)">
                                    Chi Tiết
                                </button>
                                <button class="btn btn-info text-light me-2 mb-1" data-bs-toggle="modal"
                                    data-bs-target="#updateModal" @click="editMovie(item)">
                                    Cập nhật
                                </button>
                                <button class="btn btn-danger mb-1" data-bs-toggle="modal"
                                    data-bs-target="#deleteModal" @click="Object.assign(delete_phim, item)">
                                    Xóa
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Thêm Mới -->
    <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa-solid fa-plus me-2"></i>Thêm Thông Tin Phim</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div v-if="Object.keys(formErrors).length" class="alert alert-danger" role="alert"><div v-for="(messages, field) in formErrors" :key="field">{{ messages[0] }}</div></div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tên Phim</label>
                            <input v-model="create_phim.ten_phim" type="text" class="form-control" placeholder="Nhập tên phim">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Hình Ảnh</label>
                            <input v-model="create_phim.hinh_anh" type="text" class="form-control" placeholder="Nhập URL hình ảnh">
                            <input type="file" class="form-control mt-2" accept="image/jpeg,image/png,image/webp" @change="onPosterFile($event, 'create')">
                            <small class="text-muted">Ảnh JPG, PNG, WebP, tối đa 2 MB. Có thể nhập URL thay cho tệp.</small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Đạo Diễn</label>
                            <input v-model="create_phim.dao_dien" type="text" class="form-control" placeholder="Nhập tên đạo diễn">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Diễn Viên</label>
                            <input v-model="create_phim.dien_vien" type="text" class="form-control" placeholder="Nhập tên diễn viên">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Nhà Sản Xuất</label>
                            <input v-model="create_phim.nha_san_xuat" type="text" class="form-control" placeholder="Nhập nhà sản xuất">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Quốc Gia</label>
                            <input v-model="create_phim.quoc_gia" type="text" class="form-control" placeholder="Nhập quốc gia">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Ngôn Ngữ</label>
                            <input v-model="create_phim.ngon_ngu" type="text" class="form-control" placeholder="Nhập ngôn ngữ">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Ngày Phát Hành</label>
                            <input v-model="create_phim.ngay_phat_hanh" type="date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Thể Loại</label>
                            <input v-model="create_phim.the_loai" type="text" class="form-control" placeholder="Hành động, Tâm lý, Hoạt hình...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Thời Lượng</label>
                            <input v-model="create_phim.thoi_luong" type="number" class="form-control" placeholder="Phút">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Trạng Thái</label>
                            <select v-model="create_phim.tinh_trang" class="form-select">
                                <option value="0">Ngừng Chiếu</option>
                                <option value="1">Sắp Chiếu</option>
                                <option value="2">Đang Chiếu</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Mô Tả</label>
                            <textarea v-model="create_phim.noi_dung" rows="3" class="form-control" placeholder="Nhập mô tả phim"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Trailer</label>
                            <input v-model="create_phim.trailer" type="text" class="form-control" placeholder="Nhập URL trailer">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn btn-primary" @click="addPhim()">
                        <i class="fa-solid fa-plus me-2"></i>Thêm mới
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
                    <h5 class="modal-title"><i class="fa-solid fa-pen-to-square me-2"></i>Cập Nhật Thông Tin Phim</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div v-if="Object.keys(formErrors).length" class="alert alert-danger" role="alert"><div v-for="(messages, field) in formErrors" :key="field">{{ messages[0] }}</div></div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tên Phim</label>
                            <input v-model="update_phim.ten_phim" type="text" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Hình Ảnh</label>
                            <input v-model="update_phim.hinh_anh" type="text" class="form-control">
                            <input type="file" class="form-control mt-2" accept="image/jpeg,image/png,image/webp" ref="updatePosterInput" @change="onPosterFile($event, 'update')">
                            <small class="text-muted">Ảnh JPG, PNG, WebP, tối đa 2 MB.</small>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Đạo Diễn</label>
                            <input v-model="update_phim.dao_dien" type="text" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Diễn Viên</label>
                            <input v-model="update_phim.dien_vien" type="text" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Nhà Sản Xuất</label>
                            <input v-model="update_phim.nha_san_xuat" type="text" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Quốc Gia</label>
                            <input v-model="update_phim.quoc_gia" type="text" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Ngôn Ngữ</label>
                            <input v-model="update_phim.ngon_ngu" type="text" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Ngày Phát Hành</label>
                            <input v-model="update_phim.ngay_phat_hanh" type="date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Thể Loại</label>
                            <input v-model="update_phim.the_loai" type="text" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Thời Lượng</label>
                            <input v-model="update_phim.thoi_luong" type="number" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Trạng Thái</label>
                            <select v-model="update_phim.tinh_trang" class="form-select">
                                <option value="0">Ngừng Chiếu</option>
                                <option value="1">Sắp Chiếu</option>
                                <option value="2">Đang Chiếu</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Mô Tả</label>
                            <textarea v-model="update_phim.noi_dung" rows="3" class="form-control"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Trailer</label>
                            <input v-model="update_phim.trailer" type="text" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn btn-success" @click="updatePhim()">
                        <i class="fa-solid fa-floppy-disk me-2"></i>Cập nhật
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
                    <h5 class="modal-title"><i class="fa-solid fa-trash me-2"></i>Xóa Phim</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div v-if="Object.keys(formErrors).length" class="alert alert-danger" role="alert"><div v-for="(messages, field) in formErrors" :key="field">{{ messages[0] }}</div></div>
                    <div class="alert alert-danger rounded-4" role="alert">
                        Bạn có chắc chắn muốn xóa phim <strong>{{ delete_phim.ten_phim }}</strong>?
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" @click="deletePhim()">
                        Xác nhận
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Chi Tiết -->
    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa-solid fa-circle-info me-2"></i>Chi Tiết Phim</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div v-if="Object.keys(formErrors).length" class="alert alert-danger" role="alert"><div v-for="(messages, field) in formErrors" :key="field">{{ messages[0] }}</div></div>
                    <div class="row g-4 align-items-start">
                        <div class="col-lg-4 text-center">
                            <img :src="posterSrc(detail_phim.hinh_anh)" :alt="detail_phim.ten_phim" class="cinema-modal-movie-poster" @error="setPosterFallback">
                            <div class="mt-3">
                                <span class="badge" :class="statusClass(detail_phim.tinh_trang)">{{ statusLabel(detail_phim.tinh_trang) }}</span>
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <div class="ratio ratio-16x9 mb-4" v-if="trailerSrc(detail_phim.trailer)">
                                <iframe class="rounded-4" :src="trailerSrc(detail_phim.trailer)" title="YouTube video player" frameborder="0"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    allowfullscreen>
                                </iframe>
                            </div>
                            <h2 class="fw-bold mb-2">{{ detail_phim.ten_phim }}</h2>
                            <p class="text-secondary mb-4">{{ detail_phim.noi_dung }}</p>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <tbody>
                                        <tr>
                                            <th>Tên Phim</th>
                                            <td>{{ detail_phim.ten_phim }}</td>
                                        </tr>
                                        <tr>
                                            <th>Đạo Diễn</th>
                                            <td>{{ directorName(detail_phim.dao_dien) }}</td>
                                        </tr>
                                        <tr>
                                            <th>Diễn Viên</th>
                                            <td>{{ detail_phim.dien_vien }}</td>
                                        </tr>
                                        <tr>
                                            <th>Nhà Sản Xuất</th>
                                            <td>{{ detail_phim.nha_san_xuat }}</td>
                                        </tr>
                                        <tr>
                                            <th class="text-nowrap">Ngày Phát Hành</th>
                                            <td>{{ detail_phim.ngay_phat_hanh }}</td>
                                        </tr>
                                        <tr>
                                            <th>Thể Loại</th>
                                            <td>{{ detail_phim.the_loai }}</td>
                                        </tr>
                                        <tr>
                                            <th>Ngôn Ngữ</th>
                                            <td>{{ detail_phim.ngon_ngu }}</td>
                                        </tr>
                                        <tr>
                                            <th>Thời Lượng</th>
                                            <td>{{ detail_phim.thoi_luong }} phút</td>
                                        </tr>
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
</template>
<script>
import axios from 'axios';
import apiUrl from '../../../utils/api'
import { youtubeEmbedUrl, posterUrl, moviePayload, closeAdminModal, adminValidationErrors } from '../../../utils/cinema-admin';

const emptyMovie = () => ({
    ten_phim: '',
    dao_dien: '',
    dien_vien: '',
    hinh_anh: '',
    quoc_gia: '',
    nha_san_xuat: '',
    trailer: '',
    ngay_phat_hanh: '',
    ngon_ngu: '',
    the_loai: '',
    thoi_luong: '',
    noi_dung: '',
    tinh_trang: '2',
});

export default {
    data() {
        return {
            list_phim: [],
            searchQuery: '',
            activeStatus: 'all',
            currentPage: 1,
            pageSize: 50,
            create_phim: emptyMovie(),
            update_phim: { id: '', ...emptyMovie() },
            delete_phim: { id: '', ...emptyMovie() },
            detail_phim: { id: '', ...emptyMovie() },
            createPoster: null, updatePoster: null, formErrors: {},
        }
    },
    computed: {
        filteredMovies() {
            const keyword = this.normalizeText(this.searchQuery);
            return this.list_phim.filter((movie) => {
                const matchStatus = this.activeStatus === 'all' || String(movie.tinh_trang) === String(this.activeStatus);
                const haystack = this.normalizeText([
                    movie.ten_phim,
                    movie.dao_dien,
                    movie.dien_vien,
                    movie.the_loai,
                    movie.quoc_gia,
                    movie.ngon_ngu,
                ].join(' '));
                return matchStatus && (!keyword || haystack.includes(keyword));
            });
        },
        paginatedMovies() {
            const start = (this.currentPage - 1) * this.pageSize;
            return this.filteredMovies.slice(start, start + this.pageSize);
        }
    },
    watch: {
        searchQuery() {
            this.currentPage = 1;
        },
        activeStatus() {
            this.currentPage = 1;
        },
        filteredMovies() {
            const totalPages = Math.max(1, Math.ceil(this.filteredMovies.length / this.pageSize));
            if (this.currentPage > totalPages) {
                this.currentPage = totalPages;
            }
        },
    },
    methods: {
        editMovie(movie) {
            this.update_phim = { ...movie };
            this.updatePoster = null;
            this.formErrors = {};
            if (this.$refs.updatePosterInput) this.$refs.updatePosterInput.value = '';
        },
        posterSrc(value) { return posterUrl(value, apiUrl('')); },
        trailerSrc(value) { return youtubeEmbedUrl(value); },
        onPosterFile(event, mode) {
            this[mode === 'create' ? 'createPoster' : 'updatePoster'] = event.target.files?.[0] || null;
        },
        normalizeText(value) {
            return String(value || '')
                .toLowerCase()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/đ/g, 'd');
        },
        splitGenres(value) {
            return String(value || '')
                .split(',')
                .map((item) => item.trim())
                .filter(Boolean)
                .slice(0, 3);
        },
        directorName(value) {
            const names = String(value || '')
                .split(/[;,]/)
                .map((item) => item.trim())
                .filter(Boolean);

            return names[0] || 'Chưa cập nhật đạo diễn';
        },
        countByStatus(status) {
            return this.list_phim.filter((movie) => String(movie.tinh_trang) === String(status)).length;
        },
        statusLabel(status) {
            if (String(status) === '2') return 'Đang chiếu';
            if (String(status) === '1') return 'Sắp chiếu';
            return 'Ngừng chiếu';
        },
        statusClass(status) {
            if (String(status) === '2') return 'bg-success';
            if (String(status) === '1') return 'bg-warning text-dark';
            return 'bg-secondary';
        },
        setPosterFallback(event) {
            event.target.src = 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                <svg xmlns="http://www.w3.org/2000/svg" width="420" height="620" viewBox="0 0 420 620">
                    <defs>
                        <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#070a14"/>
                            <stop offset="55%" stop-color="#121a35"/>
                            <stop offset="100%" stop-color="#ff2f6d"/>
                        </linearGradient>
                    </defs>
                    <rect width="420" height="620" fill="url(#g)"/>
                    <circle cx="210" cy="260" r="72" fill="rgba(255,255,255,.12)"/>
                    <text x="210" y="375" text-anchor="middle" fill="white" font-size="30" font-family="Arial" font-weight="700">DTU Cinema</text>
                    <text x="210" y="414" text-anchor="middle" fill="rgba(255,255,255,.72)" font-size="18" font-family="Arial">Poster đang cập nhật</text>
                </svg>
            `);
        },
        showErrors(res) {
            const errors = adminValidationErrors(res);
            this.formErrors = errors;
            if (errors) {
                Object.values(errors).forEach((v) => this.$toast.error(v[0]));
            } else {
                this.$toast.error('Có lỗi xảy ra, vui lòng thử lại.');
            }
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
                .catch((res) => this.showErrors(res));
        },
        addPhim() {
            this.formErrors = {};
            axios
                .post(apiUrl('admin/phim/add-data'), moviePayload(this.create_phim, this.createPoster), {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataPhim();
                        this.create_phim = emptyMovie();
                        this.createPoster = null; closeAdminModal('addModal');
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => this.showErrors(res));
        },
        updatePhim() {
            this.formErrors = {};
            axios
                .post(apiUrl('admin/phim/update'), moviePayload(this.update_phim, this.updatePoster), {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataPhim();
                        this.updatePoster = null; closeAdminModal('updateModal');
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => this.showErrors(res));
        },
        deletePhim() {
            axios
                .post(apiUrl('admin/phim/delete'), this.delete_phim, {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem('key_admin')
                    }
                })
                .then((res) => {
                    if (res.data.status) {
                        this.loadDataPhim();
                        closeAdminModal('deleteModal');
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => this.showErrors(res));
        }
    },
    mounted() {
        this.loadDataPhim();
    },
}
</script>
<style scoped>
.admin-director-cell {
    width: 190px;
    max-width: 190px;
}

.admin-director-name {
    display: inline-block;
    max-width: 180px;
    overflow: hidden;
    text-overflow: ellipsis;
    vertical-align: middle;
}
</style>
