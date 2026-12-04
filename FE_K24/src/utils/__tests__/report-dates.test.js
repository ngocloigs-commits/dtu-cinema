import { readFileSync } from 'node:fs';
import test from 'node:test';
import assert from 'node:assert/strict';
import { reportDateError, vietnamToday } from '../report-dates.js';

test('report date validation rejects blank, future, impossible and reversed dates', () => {
    for (const input of [{}, {begin:'2026-11-16',end:'2026-11-16'}, {begin:'2026-11-01',end:'2026-11-16'},
        {begin:'2026-11-10',end:'2026-11-01'}, {begin:'2026-02-31',end:'2026-11-01'}]) {
        assert.notEqual(reportDateError(input,'2026-11-15'), '');
    }
    assert.equal(reportDateError({begin:'2026-11-01',end:'2026-11-15'},'2026-11-15'), '');
});

test('today changes at midnight Vietnam time without changing the machine clock', () => {
    assert.equal(vietnamToday(new Date('2026-11-30T16:59:59Z')), '2026-11-30');
    assert.equal(vietnamToday(new Date('2026-11-30T17:00:00Z')), '2026-12-01');
});


test('every statistics component imports its date validation functions', () => {
    const root = new URL('../../components/Admin/ThongKe/', import.meta.url);
    const folders = ['TKChiTieuKhachHang', 'TKDichVu', 'TKDonHangTheoNgay', 'TKKhachHangDangKy', 'TKPhim', 'TKSuatChieu', 'TKVanHanhSau', 'TKVe', 'TKVoucher'];
    for (const folder of folders) {
        const source = readFileSync(new URL(folder + '/index.vue', root), 'utf8');
        for (const name of ['reportDateError', 'reportServerError']) {
            assert.match(source, new RegExp('import\\s*\\{[^}]*\\b' + name + '\\b[^}]*\\}\\s*from'), folder + ' must import ' + name);
        }
    }
});
