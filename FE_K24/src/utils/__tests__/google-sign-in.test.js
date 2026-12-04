import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import { googleAuthError, googleProfileErrors } from '../../services/google-auth.js';

function componentFixture(client = {}, clientId = 'web-client-id') {
    const source = readFileSync(new URL('../../components/Client/GoogleSignIn.vue', import.meta.url), 'utf8');
    const script = source.split('<script>')[1].split('</script>')[0]
        .replace(/^import .*;\r?$/gm, '')
        .replace(/const googleAuth = .*;\r?$/m, '')
        .replace('import.meta.env.VITE_GOOGLE_CLIENT_ID', 'clientId')
        .replace('export default', 'component =');
    const sessions = [], routes = [];
    const scope = { clientId, googleAuth: { confirmSession: async () => {}, ...client }, googleAuthError, googleProfileErrors,
        markGoogleSession: (user) => sessions.push(user), loadGoogleIdentity: async () => {}, component: null };
    vm.runInNewContext(script, scope);
    const component = scope.component;
    const instance = { ...component.data(), $emit() {}, $nextTick: async () => {}, $refs: { stepHeading: { focus() {} } },
        $toast: { success() {} }, $router: { replace: async (path) => routes.push(path) } };
    for (const [name, action] of Object.entries(component.methods)) instance[name] = action.bind(instance);
    return { component, instance, sessions, routes };
}

test('an unconfigured Google button performs no SDK or backend work', () => {
    const { component, instance } = componentFixture({}, '');
    let calls = 0;
    instance.prepareGoogle = () => calls++;
    component.mounted.call(instance);
    assert.equal(calls, 0);
});

test('registration response shows profile completion without creating a logged-in session', async () => {
    const { instance, sessions, routes } = componentFixture();
    await instance.acceptResult({ status: false, next: 'register', flow_token: 'flow', profile: { ho_va_ten: 'Khách Hàng', email: 'new@example.invalid' } });
    assert.equal(instance.step, 'register');
    assert.equal(instance.email, 'new@example.invalid');
    assert.equal(instance.profile.ho_va_ten, 'Khách Hàng');
    assert.deepEqual(sessions, []);
    assert.deepEqual(routes, []);
});

test('only a confirmed cookie session produces navigation and client session state', async () => {
    const { instance, sessions, routes } = componentFixture();
    await assert.rejects(instance.acceptResult({ status: true, token: 'untrusted-token' }));
    assert.deepEqual(sessions, []);
    const user = { id: 1, ho_va_ten: 'Khách Hàng', email: 'member@example.invalid' };
    await instance.acceptResult({ status: true, session: 'cookie', user });
    assert.deepEqual(sessions, [user]);
    assert.deepEqual(routes, ['/']);
});

test('callbacks from old flows or unmounted components never reach the backend', async () => {
    let calls = 0;
    const { component, instance } = componentFixture({ authenticate: async () => { calls++; } });
    instance.attempt = 2;
    await instance.receiveCredential({ credential: 'old-token' }, 1);
    component.beforeUnmount.call(instance);
    await instance.receiveCredential({ credential: 'unmounted-token' }, instance.attempt);
    assert.equal(calls, 0);
});

test('link validation failure keeps the link form but clears the submitted password', async () => {
    const { instance, sessions } = componentFixture({ link: async () => { throw { response: { status: 422,
        data: { message: 'Mật khẩu không đúng.', errors: { password: ['Mật khẩu không đúng.'] } } } }; } });
    instance.step = 'link'; instance.flowToken = 'flow'; instance.password = 'incorrect';
    await instance.submitDetails();
    assert.equal(instance.step, 'link');
    assert.equal(instance.password, '');
    assert.equal(instance.fieldErrors.password, 'Mật khẩu không đúng.');
    assert.equal(instance.busy, false);
    assert.deepEqual(sessions, []);
});

test('an expired flow displays restart state and prevents accidental resubmission', async () => {
    let calls = 0;
    const { instance } = componentFixture({ link: async () => { calls++; throw { response: { status: 410, data: { message: 'Phiên đã hết hạn.' } } }; } });
    instance.step = 'link'; instance.flowToken = 'expired'; instance.password = 'password';
    await instance.submitDetails();
    assert.equal(instance.expired, true);
    instance.password = 'password';
    await instance.submitDetails();
    assert.equal(calls, 1);
});

test('invalid profile is explained before a registration request is sent', async () => {
    let calls = 0;
    const { instance } = componentFixture({ register: async () => { calls++; } });
    instance.step = 'register'; instance.flowToken = 'flow';
    await instance.submitDetails();
    assert.equal(calls, 0);
    assert.ok(instance.fieldErrors.so_dien_thoai);
    assert.ok(instance.fieldErrors.dong_y_dieu_khoan);
});

test('a password login in progress disables both Google callback and profile submissions', async () => {
    let calls = 0;
    const { instance } = componentFixture({ authenticate: async () => { calls++; }, link: async () => { calls++; } });
    instance.disabled = true;
    await instance.receiveCredential({ credential: 'token' }, instance.attempt);
    instance.step = 'link'; instance.password = 'password';
    await instance.submitDetails();
    assert.equal(calls, 0);
});

test('selecting another Google account clears personal details and requires fresh consent', async () => {
    const { instance } = componentFixture();
    instance.step = 'register'; instance.flowToken = 'old-flow'; instance.email = 'old@example.invalid';
    instance.profile = { ho_va_ten: 'Khách Cũ', so_dien_thoai: '0912345678', cccd: '123456789012', ngay_sinh: '2000-01-01', dong_y_dieu_khoan: true };
    instance.prepareGoogle = async () => {};
    await instance.restart();
    assert.equal(instance.email, '');
    assert.equal(instance.flowToken, '');
    assert.equal(instance.profile.dong_y_dieu_khoan, false);
    for (const key of ['ho_va_ten', 'so_dien_thoai', 'cccd', 'ngay_sinh']) assert.equal(instance.profile[key], '');
});

test('blocked cookies never show successful login and allow restarting a consumed link flow', async () => {
    const error = Object.assign(new Error('Trình duyệt chưa lưu được phiên đăng nhập.'), { restart: true });
    const { instance, sessions, routes } = componentFixture({
        link: async () => ({ status: true, session: 'cookie', user: { id: 1, email: 'member@example.invalid' } }),
        confirmSession: async () => { throw error; },
    });
    instance.step = 'link'; instance.password = 'valid-password'; instance.flowToken = 'consumed-flow';
    await instance.submitDetails();
    assert.equal(instance.expired, true);
    assert.match(instance.error, /Trình duyệt chưa lưu/);
    assert.deepEqual(sessions, []);
    assert.deepEqual(routes, []);
});

test('session confirmation finishing after unmount cannot change login state or navigate', async () => {
    let confirm;
    const { instance, component, sessions, routes } = componentFixture({
        confirmSession: () => new Promise((resolve) => { confirm = resolve; }),
    });
    const pending = instance.acceptResult({ status: true, session: 'cookie', user: { id: 1, email: 'member@example.invalid' } });
    assert.equal(typeof confirm, 'function');
    component.beforeUnmount.call(instance);
    confirm();
    await pending;
    assert.deepEqual(sessions, []);
    assert.deepEqual(routes, []);
});
