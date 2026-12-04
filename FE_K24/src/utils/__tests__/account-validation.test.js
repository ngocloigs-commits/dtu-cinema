import test from 'node:test';
import assert from 'node:assert/strict';
import { normalizeRegistration, registrationErrors } from '../account-validation.js';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import { compile, createRenderer } from 'vue';

const valid = { ho_va_ten: 'Khách Thử', email: 'qa@example.invalid', so_dien_thoai: '0912345678',
    cccd: '123456789012', password: 'fixture-pass', re_password: 'fixture-pass' };

test('registration trims identity fields but preserves password bytes for validation', () => {
    const normalized = normalizeRegistration({ ...valid, so_dien_thoai: ' 0912345678 ', cccd: ' 123456789012 ', password: ' fixture-pass ' });
    assert.equal(normalized.so_dien_thoai, valid.so_dien_thoai);
    assert.equal(normalized.cccd, valid.cccd);
    assert.equal(normalized.password, ' fixture-pass ');
    assert.match(registrationErrors(normalized).password, /khoảng trắng/);
});

test('registration shows specific invalid name, phone and password errors', () => {
    assert.deepEqual(registrationErrors(valid), {});
    assert.ok(registrationErrors({ ...valid, ho_va_ten: 'Tên2 $ai' }).ho_va_ten);
    for (const so_dien_thoai of ['phone', '09123', '09!1234567']) {
        assert.ok(registrationErrors({ ...valid, so_dien_thoai }).so_dien_thoai);
    }
    assert.ok(registrationErrors({ ...valid, password: 'short', re_password: 'short' }).password);
    assert.ok(registrationErrors({ ...valid, re_password: 'different' }).re_password);
    assert.deepEqual(registrationErrors({ ...valid, password: 'longer-than-twelve', re_password: 'longer-than-twelve' }), {});
});

for (const role of ['Client', 'Admin']) {
test(`${role} login form submits once through the shared action and prevents page navigation`, () => {
    const source = readFileSync(new URL(`../../components/${role}/DangNhap/index.vue`, import.meta.url), 'utf8');
    const template = source.split('<template>')[1].split('</template>')[0];
    let submitted = 0;
    let prevented = 0;
    const host = () => ({ children: [], props: {}, addEventListener() {}, removeEventListener() {} });
    const renderer = createRenderer({
        createElement: (type) => ({ ...host(), type }), createText: () => host(), createComment: () => host(),
        insert: (child, parent) => parent.children.push(child), remove() {}, setText() {}, setElementText() {},
        parentNode: () => null, nextSibling: () => null, patchProp: (node, key, _previous, value) => { node.props[key] = value; },
    });
    const root = host();
    const app = renderer.createApp({ render: compile(template), data: () => ({ user: { email: '', password: '' }, submitting: false, googleBusy: false }),
        methods: { dangNhap: () => submitted++ } });
    app.component('router-link', { render: () => null });
    app.component('GoogleSignIn', { render: () => null });
    app.mount(root);
    const find = (node, predicate) => {
        if (predicate(node)) return node;
        for (const child of node.children) {
            const found = find(child, predicate);
            if (found) return found;
        }
        return null;
    };
    const form = find(root, (node) => node.type === 'form');
    assert.ok(form, 'Inputs must be inside a native form so Enter triggers submission');
    form.props.onSubmit({ preventDefault: () => prevented++ });
    assert.equal(submitted, 1);
    assert.equal(prevented, 1);
    const button = find(form, (node) => node.type === 'button');
    assert.equal(button.props.type, 'submit');
    assert.equal(button.props.onClick, undefined, 'Submit must have one shared event path');
    assert.equal(button.props.onKeyup, undefined, 'Enter must use native form submission');
    app.unmount();
});
}

test('registration reports fields before sending and trims valid identifiers before submitting', async () => {
    const source = readFileSync(new URL('../../components/Client/DangKy/index.vue', import.meta.url), 'utf8');
    const script = source.split('<script>')[1].split('</script>')[0]
        .replace(/^import .*;?\r?$/gm, '').replace('export default', 'component =');
    const sent = [];
    const scope = { component: null, GoogleSignIn: {}, normalizeRegistration, registrationErrors, apiUrl: (path) => path,
        axios: { post: async (_url, body) => { sent.push(body); return { data: { status: true } }; } } };
    vm.runInNewContext(script, scope);
    const component = scope.component;
    const instance = { ...component.data(), $toast: { error() {}, success() {} }, $router: { push() {} } };
    Object.defineProperty(instance, 'isAdult', { get: () => true });
    instance.user = { ...valid, password: ' fixture-pass', dong_y_dieu_khoan: true };
    component.methods.dangKyTaiKhoan.call(instance);
    assert.equal(sent.length, 0);
    assert.match(instance.fieldErrors.password, /khoảng trắng/);
    instance.user = { ...valid, so_dien_thoai: ' 0912345678 ', cccd: ' 123456789012 ', dong_y_dieu_khoan: true };
    component.methods.dangKyTaiKhoan.call(instance);
    await new Promise((resolve) => setImmediate(resolve));
    assert.equal(sent.length, 1);
    assert.equal(sent[0].so_dien_thoai, '0912345678');
    assert.equal(sent[0].cccd, '123456789012');
    assert.equal(instance.submitting, false);
});
