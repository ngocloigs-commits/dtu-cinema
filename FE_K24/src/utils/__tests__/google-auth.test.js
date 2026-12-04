import test from 'node:test';
import assert from 'node:assert/strict';
import { createGoogleAuthClient, googleProfileErrors, loadGoogleIdentity } from '../../services/google-auth.js';

test('Google login sends the credential only to the customer endpoint with cookie and CSRF request settings', async () => {
    const requests = [];
    const client = createGoogleAuthClient({
        http: { post: async (...args) => { requests.push(args); return { data: { status: true, session: 'cookie' } }; } },
        resolveUrl: (path) => `https://cinema.invalid/api/${path}`,
    });
    assert.equal((await client.authenticate('signed-google-id-token')).session, 'cookie');
    assert.deepEqual(requests[0].slice(0, 2), ['https://cinema.invalid/api/client/auth/google', { credential: 'signed-google-id-token' }]);
    assert.equal(requests[0][2].withCredentials, true);
    assert.equal(requests[0][2].headers['X-Requested-With'], 'XMLHttpRequest');
    assert.ok(requests[0][2].timeout > 0);
});

test('an existing email produces the link step without converting it into a successful login', async () => {
    const pending = { status: false, next: 'link', flow_token: 'opaque-flow', profile: { email: 'member@example.invalid' } };
    const client = createGoogleAuthClient({ http: { post: async () => { throw { response: { status: 409, data: pending } }; } }, resolveUrl: (p) => p });
    assert.deepEqual(await client.authenticate('signed-token'), pending);
});

test('session confirmation uses only the cookie and checks the expected account', async () => {
    const requests = [];
    const client = createGoogleAuthClient({ http: { get: async (...args) => {
        requests.push(args);
        return { data: { status: true, email: 'member@example.invalid' } };
    } }, resolveUrl: (p) => p });
    await client.confirmSession('member@example.invalid');
    assert.equal(requests[0][0], 'client/check-token');
    assert.equal(requests[0][1].withCredentials, true);
    assert.equal(requests[0][1].headers.Authorization, undefined);
    await assert.rejects(client.confirmSession('another@example.invalid'), (error) => error.restart === true);
});

test('a blocked or missing session cookie returns a recoverable login error', async () => {
    for (const get of [async () => ({ data: { status: false } }), async () => { throw new Error('Network unavailable'); }]) {
        const client = createGoogleAuthClient({ http: { get }, resolveUrl: (p) => p });
        await assert.rejects(client.confirmSession('member@example.invalid'), (error) =>
            error.restart === true && /Trình duyệt chưa lưu được phiên đăng nhập/.test(error.message));
    }
});

test('registration and linking do not add a Google token, password or email to unrelated payloads', async () => {
    const requests = [];
    const client = createGoogleAuthClient({ http: { post: async (...args) => { requests.push(args); return { data: { status: true } }; } }, resolveUrl: (p) => p });
    const profile = { ho_va_ten: 'Khách Hàng', so_dien_thoai: '0912345678', cccd: '123456789012', ngay_sinh: '2000-01-01', dong_y_dieu_khoan: true };
    await client.register('flow-one', profile);
    await client.link('flow-two', ' existing password ');
    assert.deepEqual(requests[0][1], { flow_token: 'flow-one', ...profile });
    assert.deepEqual(requests[1][1], { flow_token: 'flow-two', password: ' existing password ' });
});

test('profile completion requires valid identity fields, consent and age at least sixteen', () => {
    const profile = { ho_va_ten: 'Khách Hàng', so_dien_thoai: '0912345678', cccd: '123456789012', ngay_sinh: '2010-11-17', dong_y_dieu_khoan: true };
    const today = new Date(2026, 10, 17);
    assert.deepEqual(googleProfileErrors(profile, today), {});
    assert.ok(googleProfileErrors({ ...profile, ngay_sinh: '2010-11-18' }, today).ngay_sinh);
    assert.ok(googleProfileErrors({ ...profile, ngay_sinh: '2000-02-31' }, today).ngay_sinh);
    const errors = googleProfileErrors({ ...profile, ho_va_ten: 'Tên123', so_dien_thoai: '123', cccd: '', dong_y_dieu_khoan: false }, today);
    for (const key of ['ho_va_ten', 'so_dien_thoai', 'cccd', 'dong_y_dieu_khoan']) assert.ok(errors[key]);
});

function browserFixture() {
    const scripts = [];
    const win = {};
    const doc = {
        head: { appendChild(script) { scripts.push(script); } },
        createElement() { return { remove() { this.removed = true; } }; },
    };
    return { win, doc, scripts };
}

test('Google SDK loader deduplicates concurrent loads and returns the loaded identity API', async () => {
    const { win, doc, scripts } = browserFixture();
    const first = loadGoogleIdentity({ win, doc });
    const second = loadGoogleIdentity({ win, doc });
    assert.equal(scripts.length, 1);
    assert.equal(scripts[0].src, 'https://accounts.google.com/gsi/client?hl=vi');
    win.google = { accounts: { id: { initialize() {}, renderButton() {} } } };
    scripts[0].onload();
    assert.equal(await first, win.google.accounts.id);
    assert.equal(await second, win.google.accounts.id);
});

test('Google SDK load failure is recoverable on the next attempt', async () => {
    const { win, doc, scripts } = browserFixture();
    const first = loadGoogleIdentity({ win, doc });
    scripts[0].onerror();
    await assert.rejects(first, /Google/);
    assert.equal(scripts[0].removed, true);
    const second = loadGoogleIdentity({ win, doc });
    assert.equal(scripts.length, 2);
    win.google = { accounts: { id: {} } };
    scripts[1].onload();
    await second;
});
