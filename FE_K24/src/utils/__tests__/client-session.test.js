import test from 'node:test';
import assert from 'node:assert/strict';
import { createClientSession, createClientRequestInterceptor } from '../client-session.js';

function setup() {
    const values = new Map([['key_admin', 'existing-admin']]);
    const storage = {
        getItem: (key) => values.get(key) ?? null,
        setItem: (key, value) => values.set(key, String(value)),
        removeItem: (key) => values.delete(key),
    };
    const session = createClientSession({ storage, createId: () => 'public-login-marker' });
    return { values, session };
}

test('Google session stores a public marker, never the returned credential, and leaves admin intact', () => {
    const { values, session } = setup();
    values.set('key_client', 'old-client-token');
    session.markGoogleSession({ id: 7, ho_va_ten: 'Khách hàng', email: 'customer@example.invalid' });
    assert.equal(values.has('key_client'), false);
    assert.equal(session.hasClientSession(), true);
    assert.equal(session.clientSessionIdentity(), 'cookie:public-login-marker');
    assert.equal(values.get('key_admin'), 'existing-admin');
    session.clearClientSession();
    assert.equal(session.hasClientSession(), false);
    assert.equal(values.has('email_kh'), false);
    assert.equal(values.get('key_admin'), 'existing-admin');
});

test('legacy password login switches away from the Google marker', () => {
    const { session } = setup();
    session.markGoogleSession({});
    session.markPasswordSession('legacy-client-token');
    assert.equal(session.isGoogleSession(), false);
    assert.equal(session.hasClientSession(), true);
    assert.equal(session.clientSessionIdentity(), 'bearer:legacy-client-token');
});

test('cookie requests are scoped to the configured customer API, never Admin or another host', () => {
    const { session } = setup();
    session.markGoogleSession({});
    const intercept = createClientRequestInterceptor({
        clientApiUrl: 'https://api.example.invalid/api/client', session,
    });
    const request = intercept({ url: 'https://api.example.invalid/api/client/profile/get-data',
        headers: { Authorization: 'Bearer null' } });
    assert.equal(request.withCredentials, true);
    assert.equal(request.headers['X-Requested-With'], 'XMLHttpRequest');
    assert.equal(request.headers.Authorization, undefined);
    for (const url of [
        'https://api.example.invalid/api/admin/dang-nhap',
        'https://api.example.invalid/api/client-evil/test',
        'https://other.example.invalid/api/client/profile/get-data',
    ]) {
        const original = { url, headers: { Authorization: 'Bearer admin' } };
        assert.deepEqual(intercept(original), original);
        assert.equal(original.withCredentials, undefined);
    }
});

test('legacy bearer requests remain valid and empty bearer values are removed', () => {
    const { session } = setup();
    session.markPasswordSession('legacy-client-token');
    const intercept = createClientRequestInterceptor({ clientApiUrl: 'http://localhost:8000/api/client', session });
    assert.equal(intercept({ url: 'http://localhost:8000/api/client/check-token',
        headers: { Authorization: 'Bearer legacy-client-token' } }).headers.Authorization, 'Bearer legacy-client-token');
    for (const token of ['null', 'undefined', '']) {
        const request = intercept({ url: 'http://localhost:8000/api/client/check-token',
            headers: { authorization: `Bearer ${token}` } });
        assert.equal(request.headers.authorization, undefined);
    }
    const legacy = intercept({ url: 'http://localhost:8000/api/client/check-token', headers: {} });
    assert.equal(legacy.withCredentials, undefined);
    assert.equal(legacy.headers['X-Requested-With'], undefined);
    const google = intercept({ url: 'http://localhost:8000/api/client/auth/google/challenge', headers: {} });
    assert.equal(google.withCredentials, true);
    assert.equal(google.headers['X-Requested-With'], 'XMLHttpRequest');
});
