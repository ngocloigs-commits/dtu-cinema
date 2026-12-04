<template>
    <header>
        <nav class="navbar navbar-expand-xl navbar-dark cinema-client-nav">
            <div class="container">
                <router-link to="/" class="navbar-brand cinema-brand text-decoration-none">
                    <span class="cinema-brand-mark"><i class="fa-solid fa-clapperboard"></i></span>
                    <span class="cinema-brand-text"><span>DTU</span>Cinema</span>
                </router-link>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#navbarSupportedContent1" aria-controls="navbarSupportedContent1"
                    aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent1">
                    <ul class="navbar-nav mx-auto mb-2 mb-lg-0 align-items-lg-center gap-lg-2">
                        <li class="nav-item">
                            <router-link to="/" class="nav-link">
                                <i class="fa-solid fa-house-chimney me-1"></i> Trang chủ
                            </router-link>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" role="button" data-bs-toggle="dropdown"
                                aria-expanded="false">
                                <i class="fa-solid fa-film me-1"></i> Phim
                            </a>
                            <ul class="dropdown-menu">
                                <li>
                                    <router-link to="/client/phim/dang-chieu" class="dropdown-item">
                                        <i class="fa-solid fa-fire me-2"></i>Phim đang chiếu
                                    </router-link>
                                </li>
                                <li>
                                    <router-link to="/client/phim/sap-chieu" class="dropdown-item">
                                        <i class="fa-solid fa-calendar-days me-2"></i>Phim sắp chiếu
                                    </router-link>
                                </li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <router-link to="/client/bai-viet" class="nav-link">
                                <i class="fa-solid fa-newspaper me-1"></i> Bài viết
                            </router-link>
                        </li>
                        <li class="nav-item">
                            <router-link to="/client/about" class="nav-link">
                                <i class="fa-solid fa-circle-info me-1"></i> Về chúng tôi
                            </router-link>
                        </li>
                    </ul>

                    <form class="cinema-nav-search" @submit.prevent="submitSearch">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input
                            v-model="searchKeyword"
                            type="search"
                            autocomplete="off"
                            placeholder="Tìm phim, thể loại, quốc gia..."
                        >
                        <button type="submit" :disabled="!searchKeyword.trim()" aria-label="Tìm kiếm phim">
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </form>

                    <div class="d-flex align-items-center gap-2 my-3 my-lg-0">
                        <button type="button" class="cinema-theme-toggle" :title="themeButtonLabel"
                            :aria-label="themeButtonLabel" @click="toggleTheme">
                            <i :class="isDarkMode ? 'fa-solid fa-sun' : 'fa-solid fa-moon'"></i>
                        </button>
                        <div class="dropdown">
                            <template v-if="isLoggedIn">
                            <a class="d-flex align-items-center nav-link dropdown-toggle dropdown-toggle-nocaret px-0"
                                href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <img src="../../../assets/images/avatars/avatar-7.png"
                                    class="user-img cinema-user-avatar rounded-circle" alt="avatar người dùng" />
                                <div class="user-info ps-3 d-none d-sm-block">
                                    <p class="user-name mb-0 text-light fw-bold">{{ ho_va_ten || 'Thành viên' }}</p>
                                    <small class="text-white-50">Tài khoản khách hàng</small>
                                </div>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <router-link to="/client/profile" class="dropdown-item">
                                        <i class="bx bx-user me-2"></i>Thông tin cá nhân
                                    </router-link>
                                </li>
                                <li>
                                    <a class="dropdown-item" @click="dangXuat()">
                                        <i class="bx bx-log-out-circle me-2"></i>Đăng xuất
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" @click="dangXuatAll()">
                                        <i class="bx bx-power-off me-2"></i>Đăng xuất tất cả
                                    </a>
                                </li>
                            </ul>
                            </template>
                            <template v-else>
                            <div class="d-flex align-items-center gap-2">
                                <router-link to="/client/dang-nhap" class="btn btn-outline-light btn-sm">
                                    <i class="fa-solid fa-right-to-bracket me-1"></i> Đăng nhập
                                </router-link>
                                <router-link to="/client/dang-ky" class="btn btn-warning btn-sm">
                                    Đăng ký
                                </router-link>
                            </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
    </header>
</template>
<script>
import axios from "axios";
import apiUrl from "../../../utils/api";
import { getCinemaTheme, toggleCinemaTheme } from "../../../utils/theme";
import { hasClientSession, clearClientSession, CLIENT_SESSION_EVENT } from "../../../utils/client-session";
export default {
    data() {
        return {
            ho_va_ten: null,
            email_kh: null,
            themeMode: getCinemaTheme(),
            searchKeyword: "",
            sessionVersion: 0,
        };
    },
    computed: {
        isLoggedIn() {
            this.sessionVersion;
            return hasClientSession();
        },
        isDarkMode() {
            return this.themeMode === 'dark';
        },
        themeButtonLabel() {
            return this.isDarkMode ? 'Chuyển sang giao diện sáng' : 'Chuyển sang giao diện tối';
        },
    },
    mounted() {
        this.checkLogin();
        this.ho_va_ten = localStorage.getItem("ho_va_ten");
        this.syncSearchKeyword();
        window.addEventListener('cinema-theme-change', this.syncThemeMode);
        window.addEventListener(CLIENT_SESSION_EVENT, this.syncSession);
        window.addEventListener('storage', this.syncSession);
    },
    beforeUnmount() {
        window.removeEventListener('cinema-theme-change', this.syncThemeMode);
        window.removeEventListener(CLIENT_SESSION_EVENT, this.syncSession);
        window.removeEventListener('storage', this.syncSession);
    },
    watch: {
        '$route.query.keyword'() {
            this.syncSearchKeyword();
        },
    },
    methods: {
        syncSession() {
            this.sessionVersion += 1;
            this.ho_va_ten = localStorage.getItem('ho_va_ten');
            this.email_kh = localStorage.getItem('email_kh');
        },
        syncSearchKeyword() {
            if (this.$route.path === '/client/tim-kiem') {
                this.searchKeyword = String(this.$route.query.keyword || "");
            }
        },
        submitSearch() {
            const keyword = this.searchKeyword.trim();
            if (!keyword) return;
            this.$router.push({
                path: "/client/tim-kiem",
                query: { keyword },
            });
        },
        syncThemeMode(event) {
            this.themeMode = event.detail || getCinemaTheme();
        },
        toggleTheme() {
            this.themeMode = toggleCinemaTheme();
        },
        checkLogin() {
            const token = localStorage.getItem("key_client");
            if (!hasClientSession()) return;
            axios.get(apiUrl('client/check-token'), {
                headers: {
                    Authorization: 'Bearer ' + token
                }
            })
                .then((res) => {
                    if (res.data.status) {
                        this.ho_va_ten = res.data.ho_ten;
                        this.email_kh = res.data.email;
                    } else {
                        clearClientSession();
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((error) => {
                    this.ho_va_ten = null;
                    // Keep the marker on network failure; the API remains authoritative.
                });
        },
        dangXuat() {
            axios
                .post(
                    apiUrl("client/dang-xuat"),
                    {},
                    {
                        headers: {
                            Authorization: "Bearer " + localStorage.getItem("key_client"),
                        },
                    }
                )
                .then((res) => {
                    if (res.data.status) {
                        clearClientSession();
                        this.ho_va_ten = null;
                        this.email_kh = null;
                        this.$router.push("/client/dang-nhap");
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
        dangXuatAll() {
            axios
                .post(
                    apiUrl("client/dang-xuat-all"),
                    {},
                    {
                        headers: {
                            Authorization: "Bearer " + localStorage.getItem("key_client"),
                        },
                    }
                )
                .then((res) => {
                    if (res.data.status) {
                        clearClientSession();
                        this.ho_va_ten = null;
                        this.email_kh = null;
                        this.$router.push("/client/dang-nhap");
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((res) => {
                    const list = Object.values(res.response.data.errors);
                    list.forEach((v) => {
                        this.$toast.error(v[0]);
                    });
                });
        },
    },
};
</script>
<style>
.cinema-brand {
    background: transparent !important;
    box-shadow: none !important;
    padding: 0 !important;
}
</style>
