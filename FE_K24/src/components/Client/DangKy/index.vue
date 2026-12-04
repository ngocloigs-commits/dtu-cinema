<template>
    <div class="d-flex align-items-center justify-content-center my-5 my-lg-0"
        style="background-position: center; min-height: 100vh;">

        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">

                    <div class="card">
                        <div class="card-body">
                            <div class="border p-4 rounded">

                                <!-- TITLE -->
                                <div class="text-center">
                                    <h3 class="text-uppercase">
                                        Đăng ký tài khoản <b class="text-primary">DTUCinema</b>
                                    </h3>
                                    <p>
                                        Bạn đã có tài khoản?
                                        <router-link to="/client/dang-nhap">
                                            Đăng nhập tại đây
                                        </router-link>
                                    </p>
                                </div>

                                <GoogleSignIn :disabled="submitting" @busy="googleBusy = $event" />
                                <!-- FORM -->
                                <fieldset class="form-body border-0 p-0 m-0" :disabled="submitting || googleBusy">
                                    <div class="row g-3">

                                        <!-- HỌ TÊN -->
                                        <div class="col-sm-6">
                                            <label class="form-label">Họ và tên</label>
                                            <input v-model="user.ho_va_ten" type="text" class="form-control">
                                            <small v-if="fieldErrors.ho_va_ten" class="text-danger" role="alert">{{ fieldErrors.ho_va_ten }}</small>
                                        </div>

                                        <!-- EMAIL -->
                                        <div class="col-sm-6">
                                            <label class="form-label">Email</label>
                                            <input v-model="user.email" type="email" class="form-control">
                                            <small v-if="fieldErrors.email" class="text-danger" role="alert">{{ fieldErrors.email }}</small>
                                        </div>

                                        <!-- PHONE -->
                                        <div class="col-sm-4">
                                            <label class="form-label">Số điện thoại</label>
                                            <input v-model="user.so_dien_thoai" type="text" class="form-control">

                                            <small v-if="fieldErrors.so_dien_thoai" class="text-danger" role="alert">
                                                {{ fieldErrors.so_dien_thoai }}
                                            </small>
                                        </div>

                                        <!-- CCCD -->
                                        <div class="col-sm-4">
                                            <label class="form-label">CCCD</label>
                                            <input v-model="user.cccd" type="text" class="form-control">

                                            <small v-if="fieldErrors.cccd" class="text-danger" role="alert">
                                                {{ fieldErrors.cccd }}
                                            </small>
                                        </div>

                                        <!-- NGÀY SINH -->
                                        <div class="col-sm-4">
                                            <label class="form-label">Ngày sinh</label>
                                            <input v-model="user.ngay_sinh" type="date" class="form-control">

                                            <small v-if="fieldErrors.ngay_sinh || (user.ngay_sinh && !isAdult)" class="text-danger" role="alert">
                                                {{ fieldErrors.ngay_sinh || 'Bạn phải đủ 16 tuổi' }}
                                            </small>
                                        </div>

                                        <!-- PASSWORD -->
                                        <div class="col-6">
                                            <label class="form-label">Mật khẩu</label>
                                            <div class="input-group">
                                                <input v-model="user.password"
                                                    :type="showPassword ? 'text' : 'password'"
                                                    class="form-control border-end-0">

                                                <span class="input-group-text bg-transparent"
                                                    @click="showPassword = !showPassword">
                                                    <i :class="showPassword ? 'bx bx-show' : 'bx bx-hide'"></i>
                                                </span>
                                            </div>
                                            <small v-if="fieldErrors.password" class="text-danger" role="alert">{{ fieldErrors.password }}</small>
                                        </div>

                                        <!-- RE PASSWORD -->
                                        <div class="col-6">
                                            <label class="form-label">Nhập lại mật khẩu</label>
                                            <div class="input-group">
                                                <input v-model="user.re_password"
                                                    :type="showRePassword ? 'text' : 'password'"
                                                    class="form-control border-end-0">

                                                <span class="input-group-text bg-transparent"
                                                    @click="showRePassword = !showRePassword">
                                                    <i :class="showRePassword ? 'bx bx-show' : 'bx bx-hide'"></i>
                                                </span>
                                            </div>

                                            <small v-if="fieldErrors.re_password" class="text-danger" role="alert">
                                                {{ fieldErrors.re_password }}
                                            </small>
                                        </div>

                                        <!-- CHECKBOX -->
                                        <div class="col-12">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox"
                                                    v-model="user.dong_y_dieu_khoan">

                                                <label class="form-check-label">
                                                    Tôi đồng ý Điều khoản & Chính sách của
                                                    <b>DTUCinema</b>
                                                </label>
                                            </div>
                                        </div>

                                        <!-- BUTTON -->
                                        <div class="col-12">
                                            <div class="d-grid">
                                                <button @click="dangKyTaiKhoan" type="button"
                                                    class="btn btn-success text-uppercase" :disabled="submitting">

                                                    Đăng Ký
                                                </button>
                                            </div>
                                        </div>

                                    </div>
                                </fieldset>

                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>
</template>

<script>
import axios from "axios";
import apiUrl from "../../../utils/api";
import { normalizeRegistration, registrationErrors } from '../../../utils/account-validation';
import GoogleSignIn from '../GoogleSignIn.vue';

export default {
    components: { GoogleSignIn },
    data() {
        return {
            user: {
                ho_va_ten: "",
                so_dien_thoai: "",
                cccd: "",
                ngay_sinh: "",
                email: "",
                password: "",
                re_password: "",
                dong_y_dieu_khoan: false
            },
            showPassword: false,
            showRePassword: false,
            fieldErrors: {},
            submitting: false,
            googleBusy: false,
        };
    },

    computed: {

        // TUỔI >= 16
        isAdult() {
            if (!this.user.ngay_sinh) return false;

            const birth = new Date(this.user.ngay_sinh);
            const now = new Date();

            let age = now.getFullYear() - birth.getFullYear();

            const m = now.getMonth() - birth.getMonth();
            if (m < 0 || (m === 0 && now.getDate() < birth.getDate())) {
                age--;
            }

            return age >= 16;
        },

        // CCCD 12 số
        isValidCCCD() {
            return /^[0-9]{12}$/.test(this.user.cccd.trim());
        },

        // PHONE VN
        isValidPhone() {
            return /^[0-9]{10}$/.test(this.user.so_dien_thoai.trim());
        },

        // PASSWORD MATCH
        matchPassword() {
            return this.user.password === this.user.re_password;
        },

        // ENABLE BUTTON
        canSubmit() {
            return (
                this.user.ho_va_ten &&
                this.user.email &&
                this.isAdult &&
                this.isValidCCCD &&
                this.isValidPhone &&
                this.matchPassword &&
                this.user.password &&
                this.user.dong_y_dieu_khoan
            );
        }
    },

    methods: {
        dangKyTaiKhoan() {
            if (this.submitting || this.googleBusy) return;
            this.user = normalizeRegistration(this.user);
            this.fieldErrors = registrationErrors(this.user);
            if (!this.isAdult) this.fieldErrors.ngay_sinh = 'Bạn phải đủ 16 tuổi.';
            if (!this.user.dong_y_dieu_khoan) this.$toast.error('Vui lòng đồng ý Điều khoản và Chính sách.');
            if (Object.keys(this.fieldErrors).length || !this.user.dong_y_dieu_khoan) {
                this.$toast.error("Vui lòng kiểm tra lại thông tin!");
                return;
            }
            this.submitting = true;
            axios.post(apiUrl("client/dang-ky"), this.user)
                .then((res) => {

                    if (res.data.status) {
                        this.$toast.success(res.data.message || "Đăng ký thành công!");
                        this.$router.push("/client/dang-nhap");
                    } else {
                        this.$toast.error(res.data.message || "Đăng ký thất bại!");
                    }

                })
                .catch((error) => {
                    this.fieldErrors = Object.fromEntries(Object.entries(error?.response?.data?.errors || {})
                        .map(([field, messages]) => [field, messages[0]]));
                    const message =
                        error?.response?.data?.message ||
                        error?.response?.data?.errors?.cccd?.[0] ||
                        "Đã có lỗi xảy ra";

                    this.$toast.error(Object.values(this.fieldErrors)[0] || message);
                })
                .finally(() => { this.submitting = false; });
        }
    }
};
</script>

<style></style>
