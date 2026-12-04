<template>
    <header class="cinema-topbar">
        <div class="cinema-topbar-left">
            <button type="button" class="cinema-sidebar-toggle" @click="toggleSidebar" aria-label="Mở menu quản trị">
                <i class="bx bx-menu"></i>
            </button>
            <div>
                <span class="cinema-topbar-kicker">Admin workspace</span>
                <h4 class="cinema-topbar-title mb-0">{{ pageTitle }}</h4>
            </div>
        </div>

        <div class="cinema-admin-toolbar cinema-topbar-actions">
            <router-link to="/admin/quet-ve" class="cinema-top-action" title="Quét vé nhanh">
                <i class="fa-solid fa-qrcode"></i>
            </router-link>

            <button type="button" class="cinema-top-action cinema-theme-toggle" :title="themeButtonLabel"
                :aria-label="themeButtonLabel" @click="toggleTheme">
                <i :class="isDarkMode ? 'fa-solid fa-sun' : 'fa-solid fa-moon'"></i>
            </button>

            <div class="dropdown dropdown-large">
                <a class="cinema-top-action dropdown-toggle dropdown-toggle-nocaret" href="#" role="button"
                    data-bs-toggle="dropdown" aria-expanded="false" title="Thông báo">
                    <span class="alert-count">4</span>
                    <i class="bx bx-bell"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-end cinema-notification-menu p-0 overflow-hidden">
                    <div class="cinema-dropdown-head">
                        <div>
                            <h6 class="mb-0 fw-bold">Thông báo hệ thống</h6>
                            <small>Cập nhật vận hành trong ngày</small>
                        </div>
                        <span class="badge bg-danger">Mới</span>
                    </div>
                    <div class="p-2">
                        <router-link to="/admin/don-hang" class="dropdown-item cinema-notification-item">
                            <span class="cinema-mini-icon bg-warning text-dark"><i class="fa-solid fa-ticket"></i></span>
                            <span>
                                <strong>Có đơn đặt vé mới</strong>
                                <small>Kiểm tra và xác nhận thanh toán</small>
                            </span>
                        </router-link>
                        <router-link v-if="canUseExpandedPermission(2)" to="/admin/suat-chieu" class="dropdown-item cinema-notification-item">
                            <span class="cinema-mini-icon bg-info text-white"><i class="fa-solid fa-calendar-days"></i></span>
                            <span>
                                <strong>Lịch chiếu cần cập nhật</strong>
                                <small>Tối ưu các suất cuối tuần</small>
                            </span>
                        </router-link>
                        <router-link v-if="canUseExpandedPermission(7)" to="/admin/thong-ke/don-hang" class="dropdown-item cinema-notification-item">
                            <span class="cinema-mini-icon bg-success text-white"><i class="fa-solid fa-chart-line"></i></span>
                            <span>
                                <strong>Doanh thu đang tăng</strong>
                                <small>Theo dõi báo cáo trong dashboard</small>
                            </span>
                        </router-link>
                    </div>
                </div>
            </div>

            <div class="user-box dropdown cinema-admin-profile">
                <a class="d-flex align-items-center nav-link dropdown-toggle dropdown-toggle-nocaret" href="#"
                    role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <img src="../../../assets/images/avatars/avatar-1.png" class="user-img rounded-circle" alt="admin avatar" />
                    <div class="user-info ps-3 d-none d-md-block">
                        <p class="user-name mb-0">{{ adminName }}</p>
                        <p class="designattion user-role mb-0">{{ adminRoleName }}</p>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <router-link to="/admin/profile" class="dropdown-item">
                            <i class="bx bx-user me-2"></i><span>Hồ sơ cá nhân</span>
                        </router-link>
                    </li>
                    <li>
                        <a href="javascript:;" class="dropdown-item" @click.prevent="dangXuat()">
                            <i class="bx bx-log-out-circle me-2"></i><span>Đăng xuất</span>
                        </a>
                    </li>
                    <li>
                        <a href="javascript:;" class="dropdown-item" @click.prevent="dangXuatAll()">
                            <i class="bx bx-power-off me-2"></i><span>Đăng xuất tất cả</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </header>
</template>
<script>
import axios from 'axios';
import apiUrl from '../../../utils/api';
import { getCinemaTheme, toggleCinemaTheme } from '../../../utils/theme';

export default {
    data() {
        return {
            themeMode: getCinemaTheme(),
        };
    },
    computed: {
        adminName() {
            return localStorage.getItem('ho_va_ten') || 'DTUAdmin';
        },
        adminRoleName() {
            return localStorage.getItem('admin_role_name') || (this.isMasterAdmin ? 'Admin' : 'Nhân viên');
        },
        isDarkMode() {
            return this.themeMode === 'dark';
        },
        isMasterAdmin() {
            return localStorage.getItem('admin_is_master') === '1';
        },
        isManagerAdmin() {
            return localStorage.getItem('admin_is_manager') === '1' || Number(localStorage.getItem('admin_role_id') || 0) === 2;
        },
        permissionIds() {
            try {
                return JSON.parse(localStorage.getItem('admin_permissions') || '[]').map((id) => Number(id));
            } catch (e) {
                return [];
            }
        },
        themeButtonLabel() {
            return this.isDarkMode ? 'Chuyển sang giao diện sáng' : 'Chuyển sang giao diện tối';
        },
        pageTitle() {
            const titles = {
                '/admin/dashboard': 'Dashboard quản lý rạp',
                '/admin/phim': 'Kho phim',
                '/admin/suat-chieu': 'Suất chiếu',
                '/admin/phong-chieu': 'Phòng chiếu',
                '/admin/ghe': 'Sơ đồ ghế',
                '/admin/don-hang': 'Đơn hàng',
                '/admin/sepay-doi-soat': 'Đối soát SePay',
                '/admin/audit-log': 'Audit log',
                '/admin/ve': 'Vé',
                '/admin/dich-vu': 'Dịch vụ',
                '/admin/voucher': 'Voucher',
                '/admin/quet-ve': 'Quét vé',
                '/admin/nhan-vien': 'Nhân viên',
                '/admin/khach-hang': 'Khách hàng',
                '/admin/phan-quyen': 'Phân quyền',
                '/admin/bai-viet': 'Bài viết',
                '/admin/slide': 'Quản lý slide',
                '/admin/binh-luan': 'Bình luận',
                '/admin/thong-ke/van-hanh-sau': 'Báo cáo vận hành sâu',
                '/admin/profile': 'Hồ sơ cá nhân',
            };
            return titles[this.$route.path] || 'DTU Cinema Admin';
        },
    },
    mounted() {
        window.addEventListener('cinema-theme-change', this.syncThemeMode);
    },
    beforeUnmount() {
        window.removeEventListener('cinema-theme-change', this.syncThemeMode);
    },
    methods: {
        syncThemeMode(event) {
            this.themeMode = event.detail || getCinemaTheme();
        },
        toggleTheme() {
            this.themeMode = toggleCinemaTheme();
        },
        toggleSidebar() {
            document.body.classList.toggle('cinema-sidebar-open');
        },
        canAccessPermission(permissionId) {
            return this.isMasterAdmin || this.permissionIds.includes(Number(permissionId));
        },
        canUseExpandedPermission(permissionId) {
            return (this.isMasterAdmin || this.isManagerAdmin) && this.canAccessPermission(permissionId);
        },
        showErrors(error) {
            const errors = error?.response?.data?.errors;
            if (errors) {
                Object.values(errors).forEach((v) => this.$toast.error(v[0]));
            } else {
                this.$toast.error('Không thể kết nối máy chủ. Vui lòng thử lại.');
            }
        },
        dangXuat() {
            axios
                .post(apiUrl('admin/dang-xuat'), {}, {
                    headers: {
                        Authorization: 'Bearer ' + localStorage.getItem('key_admin'),
                    },
                })
                .then((res) => {
                    if (res.data.status) {
                        localStorage.removeItem('key_admin');
                        localStorage.removeItem('ho_va_ten');
                        localStorage.removeItem('admin_role_name');
                        this.$router.push('/admin/dang-nhap');
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch(this.showErrors);
        },
        dangXuatAll() {
            axios
                .post(apiUrl('admin/dang-xuat-all'), {}, {
                    headers: {
                        Authorization: 'Bearer ' + localStorage.getItem('key_admin'),
                    },
                })
                .then((res) => {
                    if (res.data.status) {
                        localStorage.removeItem('key_admin');
                        localStorage.removeItem('ho_va_ten');
                        localStorage.removeItem('admin_role_name');
                        this.$router.push('/admin/dang-nhap');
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
<style></style>
