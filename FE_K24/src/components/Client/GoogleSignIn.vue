<template>
    <section class="google-auth mb-4" aria-label="Đăng nhập bằng Google" :aria-busy="busy">
        <template v-if="!clientId">
            <button type="button" class="btn btn-outline-secondary w-100" disabled>Tiếp tục với Google</button>
            <p class="small text-muted text-center mt-2 mb-0">Đăng nhập Google chưa được bật.</p>
        </template>
        <template v-else>
            <div v-show="step === 'choose'">
                <div ref="googleButton" v-show="ready && !busy && !disabled" class="google-auth-button"></div>
                <button v-if="disabled && !busy" type="button" class="btn btn-outline-secondary w-100" disabled>Tiếp tục với Google</button>
                <p v-if="busy" class="small text-muted text-center my-2" role="status">{{ ready ? 'Đang xác minh tài khoản…' : 'Đang kết nối Google…' }}</p>
                <button v-if="!ready && !busy && !disabled" type="button" class="btn btn-outline-secondary w-100" @click="prepareGoogle">Thử lại đăng nhập Google</button>
            </div>
            <form v-if="step !== 'choose'" @submit.prevent="submitDetails" novalidate>
                <fieldset :disabled="disabled || busy" class="border-0 p-0 m-0">
                <h4 ref="stepHeading" tabindex="-1" class="h6">{{ step === 'register' ? 'Hoàn thiện tài khoản' : 'Liên kết tài khoản Google' }}</h4>
                <p class="small text-muted text-break">{{ email }}</p>
                <template v-if="step === 'register'">
                    <p class="small">Bổ sung thông tin để tạo tài khoản DTUCinema.</p>
                    <div class="mb-3">
                        <label for="google-name" class="form-label">Họ và tên</label>
                        <input id="google-name" v-model="profile.ho_va_ten" class="form-control" autocomplete="name" maxlength="255" :aria-invalid="Boolean(fieldErrors.ho_va_ten)" aria-describedby="google-name-error">
                        <small id="google-name-error" class="text-danger">{{ fieldErrors.ho_va_ten }}</small>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="google-phone" class="form-label">Số điện thoại</label>
                            <input id="google-phone" v-model="profile.so_dien_thoai" class="form-control" type="tel" inputmode="numeric" autocomplete="tel" maxlength="10" :aria-invalid="Boolean(fieldErrors.so_dien_thoai)" aria-describedby="google-phone-error">
                            <small id="google-phone-error" class="text-danger">{{ fieldErrors.so_dien_thoai }}</small>
                        </div>
                        <div class="col-sm-6">
                            <label for="google-cccd" class="form-label">CCCD</label>
                            <input id="google-cccd" v-model="profile.cccd" class="form-control" inputmode="numeric" maxlength="12" :aria-invalid="Boolean(fieldErrors.cccd)" aria-describedby="google-cccd-error">
                            <small id="google-cccd-error" class="text-danger">{{ fieldErrors.cccd }}</small>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="google-birthday" class="form-label">Ngày sinh</label>
                        <input id="google-birthday" v-model="profile.ngay_sinh" class="form-control" type="date" autocomplete="bday" :aria-invalid="Boolean(fieldErrors.ngay_sinh)" aria-describedby="google-birthday-error">
                        <small id="google-birthday-error" class="text-danger">{{ fieldErrors.ngay_sinh }}</small>
                    </div>
                    <div class="form-check mb-3">
                        <input id="google-terms" v-model="profile.dong_y_dieu_khoan" class="form-check-input" type="checkbox" :aria-invalid="Boolean(fieldErrors.dong_y_dieu_khoan)" aria-describedby="google-terms-error">
                        <label for="google-terms" class="form-check-label">Tôi đồng ý Điều khoản &amp; Chính sách của DTUCinema.</label>
                        <small id="google-terms-error" class="text-danger d-block">{{ fieldErrors.dong_y_dieu_khoan }}</small>
                    </div>
                </template>
                <template v-else>
                    <p class="small">Email này đã có tài khoản. Nhập mật khẩu DTUCinema hiện tại để xác nhận liên kết.</p>
                    <label for="google-existing-password" class="form-label">Mật khẩu DTUCinema</label>
                    <input id="google-existing-password" v-model="password" class="form-control" type="password" autocomplete="current-password" :aria-invalid="Boolean(fieldErrors.password)" aria-describedby="google-password-error">
                    <small id="google-password-error" class="text-danger d-block mb-3">{{ fieldErrors.password }}</small>
                </template>
                <button type="submit" class="btn btn-success w-100" :disabled="busy">{{ busy ? 'Đang xử lý…' : step === 'register' ? 'Tạo tài khoản với Google' : 'Liên kết và đăng nhập' }}</button>
                <button type="button" class="btn btn-link w-100 mt-1" :disabled="busy" @click="restart">Chọn tài khoản Google khác</button>
                </fieldset>
            </form>
        </template>
        <p v-if="error" class="small text-danger mt-2 mb-0" role="alert">{{ error }}</p>
        <button v-if="expired" type="button" class="btn btn-outline-secondary btn-sm w-100 mt-2" :disabled="disabled || busy" @click="restart">Bắt đầu lại</button>
        <div class="google-auth-divider mt-4"><span>hoặc dùng email</span></div>
    </section>
</template>

<script>
import axios from 'axios';
import apiUrl from '../../utils/api';
import { markGoogleSession } from '../../utils/client-session';
import { createGoogleAuthClient, googleAuthError, googleProfileErrors, loadGoogleIdentity } from '../../services/google-auth';

const googleAuth = createGoogleAuthClient({ http: axios, resolveUrl: apiUrl });

export default {
    props: { disabled: Boolean },
    emits: ['busy'],
    data() {
        return {
            clientId: (import.meta.env.VITE_GOOGLE_CLIENT_ID || '').trim(),
            active: true, attempt: 0, ready: false, busy: false, step: 'choose',
            error: '', fieldErrors: {}, expired: false, flowToken: '', email: '', password: '',
            profile: { ho_va_ten: '', so_dien_thoai: '', cccd: '', ngay_sinh: '', dong_y_dieu_khoan: false },
        };
    },
    watch: { busy(value) { this.$emit('busy', value); } },
    mounted() { if (this.clientId) this.prepareGoogle(); },
    beforeUnmount() { this.active = false; this.attempt++; this.password = ''; this.flowToken = ''; this.$emit('busy', false); },
    methods: {
        async prepareGoogle() {
            if (this.busy || this.disabled || !this.active) return;
            const attempt = ++this.attempt;
            this.busy = true;
            this.ready = false;
            this.error = '';
            try {
                const [identity, challenge] = await Promise.all([loadGoogleIdentity(), googleAuth.challenge()]);
                if (!this.active || attempt !== this.attempt) return;
                // A fresh, one-use server nonce starts each explicit sign-in attempt.
                // https://developers.google.com/identity/gsi/web/reference/js-reference#nonce
                identity.initialize({ client_id: this.clientId, nonce: challenge.nonce, auto_select: false,
                    callback: (response) => this.receiveCredential(response, attempt) });
                const container = this.$refs.googleButton;
                container.replaceChildren();
                identity.renderButton(container, { type: 'standard', theme: 'outline', size: 'large',
                    text: 'continue_with', locale: 'vi', width: Math.max(200, Math.min(400, this.$el.clientWidth || 200)) });
                this.ready = true;
            } catch (error) {
                if (this.active && attempt === this.attempt) this.error = googleAuthError(error);
            } finally {
                if (this.active && attempt === this.attempt) this.busy = false;
            }
        },
        async receiveCredential(response, attempt) {
            if (!this.active || attempt !== this.attempt || this.busy || this.disabled || this.step !== 'choose') return;
            if (!response?.credential) { this.error = 'Google chưa xác nhận tài khoản. Vui lòng thử lại.'; return; }
            this.busy = true;
            this.error = '';
            try {
                const result = await googleAuth.authenticate(response.credential);
                if (this.active && attempt === this.attempt) await this.acceptResult(result, attempt);
            } catch (error) {
                if (this.active && attempt === this.attempt) { this.showError(error); this.ready = false; }
            } finally {
                if (this.active && attempt === this.attempt) this.busy = false;
            }
        },
        async acceptResult(result, attempt = this.attempt) {
            if (result?.status === true && result.session === 'cookie' && result.user?.id) {
                await googleAuth.confirmSession(result.user.email);
                if (!this.active || attempt !== this.attempt) return;
                markGoogleSession(result.user);
                this.password = ''; this.flowToken = '';
                this.$toast.success(result.message || 'Đăng nhập Google thành công.');
                await this.$router.replace('/');
                return;
            }
            if (['register', 'link'].includes(result?.next) && result.flow_token && result.profile?.email) {
                this.step = result.next; this.flowToken = result.flow_token; this.email = result.profile.email;
                this.profile.ho_va_ten = result.profile.ho_va_ten || '';
                await this.$nextTick();
                this.$refs.stepHeading?.focus();
                return;
            }
            throw new Error(result?.message || 'Phản hồi đăng nhập không hợp lệ. Vui lòng thử lại.');
        },
        async submitDetails() {
            if (this.busy || this.disabled || this.expired) return;
            this.fieldErrors = this.step === 'register' ? googleProfileErrors(this.profile) : {};
            if (this.step === 'link' && !this.password) this.fieldErrors.password = 'Vui lòng nhập mật khẩu hiện tại.';
            if (Object.keys(this.fieldErrors).length) { this.error = 'Vui lòng kiểm tra lại thông tin.'; return; }
            const attempt = this.attempt;
            this.busy = true; this.error = '';
            try {
                const result = this.step === 'register' ? await googleAuth.register(this.flowToken, this.profile)
                    : await googleAuth.link(this.flowToken, this.password);
                if (this.active && attempt === this.attempt) await this.acceptResult(result, attempt);
            } catch (error) {
                if (this.active && attempt === this.attempt) this.showError(error);
            } finally {
                this.password = '';
                if (this.active && attempt === this.attempt) this.busy = false;
            }
        },
        showError(error) {
            this.error = googleAuthError(error);
            this.fieldErrors = Object.fromEntries(Object.entries(error?.response?.data?.errors || {})
                .map(([field, messages]) => [field, Array.isArray(messages) ? messages[0] : messages]));
            this.expired = error?.response?.status === 410 || error?.restart === true;
        },
        async restart() {
            if (this.busy || this.disabled) return;
            this.attempt++; this.step = 'choose'; this.flowToken = ''; this.password = '';
            this.email = '';
            this.profile = { ho_va_ten: '', so_dien_thoai: '', cccd: '', ngay_sinh: '', dong_y_dieu_khoan: false };
            this.error = ''; this.fieldErrors = {}; this.expired = false;
            await this.$nextTick();
            await this.prepareGoogle();
        },
    },
};
</script>

<style scoped>
.google-auth-button { display: flex; justify-content: center; min-height: 44px; }
.google-auth-divider { display: flex; align-items: center; gap: 0.75rem; color: var(--bs-secondary-color, #6c757d); font-size: 0.875rem; }
.google-auth-divider::before, .google-auth-divider::after { content: ''; flex: 1; border-top: 1px solid var(--bs-border-color, #dee2e6); }
</style>
