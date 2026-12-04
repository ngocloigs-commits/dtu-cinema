<template>
    <div>
        <div class="cinema-sidebar-backdrop" @click="closeSidebar"></div>
        <aside class="cinema-sidebar">
            <button type="button" class="cinema-sidebar-brand" @click="goDashboard">
                <span class="cinema-sidebar-logo">
                    <i class="fa-solid fa-clapperboard"></i>
                </span>
                <span>
                    <strong>DTU Cinema</strong>
                    <small>Admin Studio</small>
                </span>
            </button>

            <div class="cinema-sidebar-panel">
                <div class="cinema-sidebar-stat">
                    <span class="cinema-pulse-dot"></span>
                    <div>
                        <strong>Live Control</strong>
                        <small>Quản lý vận hành rạp</small>
                    </div>
                </div>
            </div>

            <nav class="cinema-sidebar-scroll">
                <div v-for="section in sections" :key="section.title" class="cinema-sidebar-section">
                    <p class="cinema-sidebar-label">{{ section.title }}</p>
                    <router-link
                        v-for="item in section.items"
                        :key="item.to"
                        :to="item.to"
                        class="cinema-sidebar-link"
                        :class="{ 'cinema-sidebar-link-hot': item.hot }"
                        @click="closeSidebar"
                    >
                        <span class="cinema-sidebar-icon"><i :class="item.icon"></i></span>
                        <span>{{ item.label }}</span>
                        <em v-if="item.badge">{{ item.badge }}</em>
                    </router-link>
                </div>
            </nav>

            <div class="cinema-sidebar-footer">
                <router-link
                    v-if="canAccess({ to: '/admin/quet-ve', permission: 11 })"
                    to="/admin/quet-ve"
                    class="cinema-sidebar-mini-card"
                    @click="closeSidebar"
                >
                    <span><i class="fa-solid fa-qrcode"></i></span>
                    <div>
                        <strong>Quét vé nhanh</strong>
                        <small>Check-in khách ngay tại cổng rạp</small>
                    </div>
                </router-link>
            </div>
        </aside>
    </div>
</template>

<script>
import axios from 'axios';
import apiUrl from '../../../utils/api';

const STAFF_MENU_PATHS = [
    '/admin/dashboard',
    '/admin/don-hang',
    '/admin/sepay-doi-soat',
    '/admin/quet-ve',
];
const MANAGER_ROLE_ID = 2;
const MANAGER_RESTRICTED_PATHS = [
    '/admin/phan-quyen',
    '/admin/audit-log',
];

export default {
    data() {
        return {
            isMaster: localStorage.getItem('admin_is_master') === '1',
            roleId: Number(localStorage.getItem('admin_role_id') || 0),
            isManager: localStorage.getItem('admin_is_manager') === '1' || Number(localStorage.getItem('admin_role_id') || 0) === MANAGER_ROLE_ID,
            permissionIds: this.readStoredPermissions(),
            allSections: [
                {
                    title: 'Điều hành',
                    items: [
                        { to: '/admin/dashboard', label: 'Dashboard', icon: 'bx bx-home-circle', permission: 7 },
                        { to: '/admin/don-hang', label: 'Đơn hàng', icon: 'fa-solid fa-receipt', permission: 12 },
                        { to: '/admin/sepay-doi-soat', label: 'Đối soát SePay', icon: 'fa-solid fa-building-columns', permission: 12 },
                        { to: '/admin/quet-ve', label: 'Quét vé', icon: 'fa-solid fa-qrcode', badge: 'Hot', hot: true, permission: 11 },
                    ],
                },
                {
                    title: 'Phim & lịch chiếu',
                    items: [
                        { to: '/admin/phim', label: 'Kho phim', icon: 'fa-solid fa-film', permission: 1 },
                        { to: '/admin/suat-chieu', label: 'Suất chiếu', icon: 'fa-solid fa-calendar-days', permission: 2 },
                        { to: '/admin/phong-chieu', label: 'Phòng chiếu', icon: 'fa-solid fa-building', permission: 8 },
                        { to: '/admin/ghe', label: 'Ghế', icon: 'fa-solid fa-couch', permission: 10 },
                    ],
                },
                {
                    title: 'Bán hàng',
                    items: [
                        { to: '/admin/ve', label: 'Vé', icon: 'fa-solid fa-ticket', permission: 11 },
                        { to: '/admin/dich-vu', label: 'Dịch vụ', icon: 'fa-solid fa-burger', permission: 6 },
                        { to: '/admin/voucher', label: 'Voucher', icon: 'fa-solid fa-tags', permission: 5 },
                    ],
                },
                {
                    title: 'Tài khoản & nội dung',
                    items: [
                        { to: '/admin/nhan-vien', label: 'Nhân viên', icon: 'fa-solid fa-user-tie', permission: 3 },
                        { to: '/admin/khach-hang', label: 'Khách hàng', icon: 'fa-solid fa-users', permission: 4 },
                        { to: '/admin/phan-quyen', label: 'Phân quyền', icon: 'fa-solid fa-user-shield', permission: 9 },
                        { to: '/admin/audit-log', label: 'Audit log', icon: 'fa-solid fa-clock-rotate-left', permission: 9 },
                        { to: '/admin/bai-viet', label: 'Bài viết', icon: 'fa-solid fa-newspaper', permission: 13 },
                        { to: '/admin/slide', label: 'Slide', icon: 'fa-solid fa-images', permission: 15 },
                        { to: '/admin/binh-luan', label: 'Bình luận', icon: 'fa-solid fa-comments', permission: 14 },
                    ],
                },
                {
                    title: 'Thống kê',
                    items: [
                        { to: '/admin/thong-ke/van-hanh-sau', label: 'Vận hành sâu', icon: 'fa-solid fa-chart-line', permission: 7 },
                        { to: '/admin/thong-ke/don-hang', label: 'Đơn hàng', icon: 'fa-solid fa-chart-column', permission: 7 },
                        { to: '/admin/thong-ke/ve', label: 'Vé bán', icon: 'fa-solid fa-chart-pie', permission: 7 },
                        { to: '/admin/thong-ke/phim', label: 'Phim', icon: 'fa-solid fa-ranking-star', permission: 7 },
                        { to: '/admin/thong-ke/khach-hang-dang-ky', label: 'Đăng ký', icon: 'fa-solid fa-user-plus', permission: 7 },
                    ],
                },
            ],
        };
    },
    computed: {
        sections() {
            return this.allSections
                .map((section) => ({
                    ...section,
                    items: section.items.filter((item) => this.canAccess(item)),
                }))
                .filter((section) => section.items.length > 0);
        },
    },
    mounted() {
        this.loadPermissions();
    },
    methods: {
        readStoredPermissions() {
            try {
                return JSON.parse(localStorage.getItem('admin_permissions') || '[]').map((id) => Number(id));
            } catch (e) {
                return [];
            }
        },
        canAccess(item) {
            if (this.isMaster) {
                return !item.permission || this.canAccessPermission(item.permission);
            }

            if (this.isManager) {
                return !MANAGER_RESTRICTED_PATHS.includes(item.to)
                    && (!item.permission || this.canAccessPermission(item.permission));
            }

            return STAFF_MENU_PATHS.includes(item.to);
        },
        canAccessPermission(permissionId) {
            return this.isMaster || this.permissionIds.includes(Number(permissionId));
        },
        loadPermissions() {
            axios
                .get(apiUrl('admin/quyen-cua-toi'), {
                    headers: {
                        Authorization: 'Bearer ' + localStorage.getItem('key_admin'),
                    },
                })
                .then((res) => {
                    if (!res.data.status) {
                        return;
                    }

                    const payload = res.data.data || {};
                    this.isMaster = !!payload.is_master;
                    this.roleId = Number(payload.role_id || 0);
                    this.isManager = !!payload.is_manager || this.roleId === MANAGER_ROLE_ID;
                    this.permissionIds = (payload.permission_ids || []).map((id) => Number(id));
                    localStorage.setItem('admin_is_master', this.isMaster ? '1' : '0');
                    localStorage.setItem('admin_role_id', String(this.roleId || ''));
                    localStorage.setItem('admin_role_name', payload.role_name || (this.isMaster ? 'Admin' : 'Nhân viên'));
                    localStorage.setItem('admin_is_manager', this.isManager ? '1' : '0');
                    localStorage.setItem('admin_permissions', JSON.stringify(this.permissionIds));
                })
                .catch(() => {});
        },
        goDashboard() {
            if (this.$route.path !== '/admin/dashboard') {
                this.$router.push('/admin/dashboard');
            }
            this.closeSidebar();
        },
        closeSidebar() {
            document.body.classList.remove('cinema-sidebar-open');
        },
    },
};
</script>

<style></style>
