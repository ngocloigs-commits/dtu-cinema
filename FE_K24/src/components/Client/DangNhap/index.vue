<template>
    <div class="section-authentication-signin d-flex align-items-center justify-content-center my-5 my-lg-0">
        <div class="container-fluid">
            <div class="row row-cols-1 row-cols-lg-2 row-cols-xl-3">
                <div class="col mx-auto">
                    <div class="card radius-10">
                        <div class="card-body">
                            <div class="border p-4 rounded">
                                <div class="text-center">
                                    <h3 class="text-uppercase">Đăng Nhập <span
                                            class="text-primary fw-bold">DTUCinema</span></h3>
                                    <p>Bạn chưa có tài khoản?
                                        <router-link to="/client/dang-ky">
                                            <a href="/client/dang-ky">Đăng ký ngay</a>
                                        </router-link>
                                    </p>
                                </div>
                                <GoogleSignIn :disabled="submitting" @busy="googleBusy = $event" />
                                <form class="form-body" @submit.prevent="dangNhap">
                                    <fieldset :disabled="submitting || googleBusy" class="border-0 p-0 m-0">
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="form-label">Email</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-transparent">
                                                    <i class="fa-solid fa-envelope"></i>
                                                </span>
                                                <input v-model="user.email" type="email"
                                                    class="form-control border-start-0" placeholder="Email">
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Mật khẩu</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-transparent">
                                                    <i class="fa-solid fa-lock"></i>
                                                </span>
                                                <input v-model="user.password" type="password"
                                                    class="form-control border-start-0" placeholder="Mật khẩu">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                        </div>
                                        <div class="col-md-6 text-end">
                                            <router-link to="">
                                                Quên mật khẩu
                                            </router-link>
                                        </div>
                                        <div class="col-12">
                                            <div class="d-grid">
                                                <button type="submit" class="btn btn-success btn-pill"><i
                                                        class="bx bxs-lock-open"></i>Đăng Nhập</button>
                                            </div>
                                        </div>
                                    </div>
                                    </fieldset>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import axios from 'axios';
import apiUrl from '../../../utils/api'
import GoogleSignIn from '../GoogleSignIn.vue';
import { markPasswordSession } from '../../../utils/client-session';
export default {
    components: { GoogleSignIn },
    data() {
        return {
            user: {
                email: '',
                password: '',
            },
            submitting: false,
            googleBusy: false,
        }
    },
    methods: {
        dangNhap() {
            if (this.submitting || this.googleBusy) return;
            this.submitting = true;
            axios.post(apiUrl('client/dang-nhap'), this.user)
                .then((res) => {
                    if (res.data.status) {
                        markPasswordSession(res.data.token);
                        this.$router.push('/');
                        this.$toast.success(res.data.message);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch((error) => this.$toast.error(error?.response?.data?.message || 'Không thể đăng nhập lúc này. Vui lòng thử lại.'))
                .finally(() => { this.submitting = false; });
        }
    },
}
</script>
<style></style>
