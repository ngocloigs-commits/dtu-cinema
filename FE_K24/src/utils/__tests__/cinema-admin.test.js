import test from 'node:test';
import assert from 'node:assert/strict';
import { dateInputValue, voucherEditPayload, youtubeEmbedUrl, posterUrl } from '../cinema-admin.js';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import { closeAdminModal, adminValidationErrors } from '../cinema-admin.js';

test('voucher datetime values fit date inputs without changing calendar day', () => {
    assert.equal(dateInputValue('2026-11-15T17:00:00.000000Z'), '2026-11-15');
    assert.equal(dateInputValue('2026-11-15 12:00:00'), '2026-11-15');
    assert.equal(dateInputValue(null), '');
});

test('YouTube watch and share URLs become safe embeds while other URLs do not', () => {
    const expected = 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ';
    assert.equal(youtubeEmbedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ'), expected);
    assert.equal(youtubeEmbedUrl('https://youtu.be/dQw4w9WgXcQ?si=test'), expected);
    assert.equal(youtubeEmbedUrl('https://www.youtube.com/embed/dQw4w9WgXcQ'), expected);
    assert.equal(youtubeEmbedUrl('https://youtube.com.attacker.invalid/embed/dQw4w9WgXcQ'), '');
    assert.equal(youtubeEmbedUrl('javascript:alert(1)'), '');
});

test('uploaded poster uses backend origin rather than frontend origin', () => {
    assert.equal(posterUrl('/uploads/posters/one.png', 'http://127.0.0.1:8000/api/'), 'http://127.0.0.1:8000/uploads/posters/one.png');
    assert.equal(posterUrl('https://images.example.invalid/a.jpg', 'http://127.0.0.1:8000/api/'), 'https://images.example.invalid/a.jpg');
});

test('voucher editor restores exact date inputs from API datetime fields', () => {
    const script = readFileSync(new URL('../../components/Admin/Voucher/index.vue', import.meta.url), 'utf8')
        .split('<script>')[1].split('</script>')[0].replace(/^import .*;?\r?$/gm, '').replace('export default', 'component =');
    const context = { dateInputValue, component: null };
    vm.runInNewContext(script, context);
    const editor = { edit_voucher: {} };
    context.component.methods.editVoucher.call(editor, { id: 7, thoi_gian_bat_dau: '2026-11-15 00:00:00', thoi_gian_ket_thuc: '2026-12-15T23:59:59Z' });
    assert.equal(editor.edit_voucher.thoi_gian_bat_dau, '2026-11-15');
    assert.equal(editor.edit_voucher.thoi_gian_ket_thuc, '2026-12-15');
});

test('voucher changes preserve untouched times and send a changed date deliberately', () => {
    const original = { thoi_gian_bat_dau: '2026-11-15 08:30:00', thoi_gian_ket_thuc: '2026-11-20 23:59:00' };
    const edited = { ma_code: 'QA_ONLY', thoi_gian_bat_dau: '2026-11-15', thoi_gian_ket_thuc: '2026-11-20', so_giam_gia: 20 };
    const unchangedDates = voucherEditPayload(edited, original);
    assert.equal(unchangedDates.thoi_gian_bat_dau, original.thoi_gian_bat_dau);
    assert.equal(unchangedDates.thoi_gian_ket_thuc, original.thoi_gian_ket_thuc);
    assert.equal(unchangedDates.so_giam_gia, 20);
    const movedEnd = voucherEditPayload({ ...edited, thoi_gian_ket_thuc: '2026-11-21' }, original);
    assert.equal(movedEnd.thoi_gian_ket_thuc, '2026-11-21');
    assert.equal(movedEnd.thoi_gian_bat_dau, original.thoi_gian_bat_dau);
});

test('invalid room submission retains form content and visible validation errors', async () => {
    const source = readFileSync(new URL('../../components/Admin/PhongChieu/index.vue', import.meta.url), 'utf8');
    assert.ok(!source.includes('data-bs-dismiss="modal" @click="addPhongChieu()"'));
    const script = source.split('<script>')[1].split('</script>')[0].replace(/^import .*;?\r?$/gm, '').replace('export default', 'component =');
    const context = { component: null, apiUrl: (path) => path, localStorage: { getItem: () => 'fake' },
        closeAdminModal, adminValidationErrors,
        axios: { post: async () => { throw { response: { data: { errors: { ten_phong: ['Vui lòng nhập tên phòng chiếu.'] } } } }; } } };
    vm.runInNewContext(script, context);
    const form = { create_phong_chieu: { ten_phong: '', hang_doc: 2, hang_ngang: 2 }, formErrors: {},
        $toast: { error() {} }, loadDataPhongChieu() { throw Error('Must not reload on failure'); } };
    context.component.methods.addPhongChieu.call(form);
    await new Promise((resolve) => setImmediate(resolve));
    assert.equal(form.formErrors.ten_phong[0], 'Vui lòng nhập tên phòng chiếu.');
    assert.equal(form.create_phong_chieu.hang_doc, 2);
    assert.ok(source.includes('role="alert"'));
});

test('paused showtimes stay in regular list and use a different label from cancelled', () => {
    const script = readFileSync(new URL('../../components/Admin/SuatChieu/index.vue', import.meta.url), 'utf8')
        .split('<script>')[1].split('</script>')[0].replace(/^import .*;?\r?$/gm, '').replace('export default', 'component =');
    const context = { component: null };
    vm.runInNewContext(script, context);
    const list = { list_suat_chieu: [{ id: 1, tinh_trang: 2 }, { id: 2, tinh_trang: 0 }] };
    assert.equal(context.component.computed.activeSuatChieu.call(list)[0].id, 1);
    assert.equal(context.component.computed.cancelledSuatChieu.call(list)[0].id, 2);
    assert.equal(context.component.methods.statusLabel({ tinh_trang: 2 }), 'Tạm Tắt');
});


test('opening another movie discards an unsubmitted poster file', () => {
    const source = readFileSync(new URL('../../components/Admin/Phim/index.vue', import.meta.url), 'utf8');
    const script = source.split('<script>')[1].split('</script>')[0]
        .replace(/^import .*;?\r?$/gm, '').replace('export default', 'component =');
    const context = { component: null };
    vm.runInNewContext(script, context);
    const editor = { update_phim: { id: 1 }, updatePoster: { name: 'movie-a.png' }, formErrors: { hinh_anh: ['old'] },
        $refs: { updatePosterInput: { value: 'movie-a.png' } } };
    assert.equal(typeof context.component.methods.editMovie, 'function');
    context.component.methods.editMovie.call(editor, { id: 2, ten_phim: 'Movie B' });
    assert.equal(editor.update_phim.id, 2);
    assert.equal(editor.updatePoster, null);
    assert.equal(editor.$refs.updatePosterInput.value, '');
    assert.equal(Object.keys(editor.formErrors).length, 0);
    assert.equal((source.match(/@click="editMovie\(item\)"/g) || []).length, 2);
});
