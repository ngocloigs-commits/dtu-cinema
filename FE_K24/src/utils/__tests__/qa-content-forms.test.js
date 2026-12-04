import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

function component(path, axios = {}) {
    const source = readFileSync(new URL(path, import.meta.url), 'utf8');
    const script = source.split('<script>')[1].split('</script>')[0]
        .replace(/^import .*;?\r?$/gm, '').replace('export default', 'component =');
    const notices = [];
    let closed = false;
    const sandbox = { component: null, axios, apiUrl: (path) => path,
        localStorage: { getItem: () => 'FAKE_TEST_TOKEN' }, createToaster: () => ({}),
        document: { querySelector: () => ({ click: () => { closed = true; } }) },
        FormData, console };
    vm.runInNewContext(script, sandbox);
    const instance = { $route: { params: { id_phim: 1 } }, $toast: {
        error: (text) => notices.push(text), success: (text) => notices.push(text),
    } };
    Object.assign(instance, sandbox.component.data.call(instance));
    for (const [name, method] of Object.entries(sandbox.component.methods)) instance[name] = method.bind(instance);
    return { instance, source, notices, isClosed: () => closed };
}

test('article required errors stay beside form and no request or modal close occurs', async () => {
    const { instance, isClosed, source } = component('../../components/Admin/BaiViet/index.vue', {
        post: () => { throw Error('Empty article must not submit'); },
    });
    await instance.themBaiViet();
    assert.ok(instance.articleErrors.tieu_de);
    assert.ok(instance.articleErrors.noi_dung);
    assert.equal(isClosed(), false);
    assert.ok(!source.match(/data-bs-dismiss="modal"\s+@click="themBaiViet/));
});

test('article server rejection preserves entered values and displays field error', async () => {
    const { instance, isClosed } = component('../../components/Admin/BaiViet/index.vue', {
        post: async () => { throw { response: { status: 422, data: { errors: { tieu_de: ['Tiêu đề đã tồn tại.'] } } } }; },
    });
    instance.create_bai_viet = { tieu_de: 'Tiêu đề cũ', noi_dung: 'Nội dung', hinh_anh: 'https://example.invalid/a.jpg' };
    await instance.themBaiViet();
    assert.equal(instance.articleErrors.tieu_de[0], 'Tiêu đề đã tồn tại.');
    assert.equal(instance.create_bai_viet.tieu_de, 'Tiêu đề cũ');
    assert.equal(isClosed(), false);
    assert.equal(instance.articleSaving, false);
});

test('article file selection rejects invalid MIME or oversized files', () => {
    const { instance } = component('../../components/Admin/BaiViet/index.vue');
    for (const file of [{ type: 'application/pdf', size: 100 }, { type: 'image/png', size: 2097153 }]) {
        instance.selectArticleImage({ target: { files: [file], value: 'selected' } }, 'createImage');
        assert.equal(instance.createImage, null);
        assert.ok(instance.articleErrors.hinh_anh_file);
    }
});

test('role missing or duplicate fields leave modal open and expose field errors', async () => {
    const { instance, isClosed } = component('../../components/Admin/PhanQuyen/index.vue', {
        post: async () => { throw { response: { data: { errors: { slug_chuc_vu: ['Slug đã tồn tại.'] } } } }; },
    });
    await instance.taoChucVu();
    assert.ok(instance.roleErrors.ten_chuc_vu);
    assert.ok(instance.roleErrors.slug_chuc_vu);
    instance.create_chuc_vu = { ten_chuc_vu: 'Vai trò', slug_chuc_vu: 'vai-tro', tinh_trang: 1 };
    await instance.taoChucVu();
    assert.equal(instance.roleErrors.slug_chuc_vu[0], 'Slug đã tồn tại.');
    assert.equal(isClosed(), false);
});

test('review without stars or content shows the intended guidance before submission', () => {
    const { instance, notices } = component('../../components/Client/ChiTietPhim/index.vue', {
        post: () => { throw Error('Incomplete review must not submit'); },
    });
    instance.hasClientToken = () => true;
    instance.selectedRating = '';
    instance.guiDanhGia();
    assert.equal(notices.pop(), 'Vui lòng chọn số sao đánh giá.');
    instance.selectedRating = 5;
    instance.noi_dung_danh_gia = ' ';
    instance.guiDanhGia();
    assert.equal(notices.pop(), 'Vui lòng nhập nội dung đánh giá.');
});
