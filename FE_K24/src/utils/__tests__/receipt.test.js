import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const source = readFileSync(new URL('../../components/Admin/InVe/index.vue', import.meta.url), 'utf8');
const script = source.split('<script>')[1].split('</script>')[0]
    .replace(/^import .*;?\r?$/gm, '').replace('export default', 'component =');
const env = { component: null };
vm.runInNewContext(script, env);

test('receipt shows quantities, line totals and discount without recomputing paid amount incorrectly', () => {
    const component = env.component;
    const receipt = { ds_ve: [{gia_ve:100000},{gia_ve:100000}],
        ds_dv: [{gia:50000,so_luong:2,thanh_tien:100000}],
        tt_phim: {tong_tien:300000,giam_gia:20000,tien_thuc_nhan:280000} };
    receipt.serviceTotal = component.methods.serviceTotal.bind(receipt);
    receipt.tong_truoc_giam = component.computed.tong_truoc_giam.call(receipt);
    assert.equal(receipt.serviceTotal(receipt.ds_dv[0]),100000);
    assert.equal(receipt.tong_truoc_giam,300000);
    assert.equal(component.computed.tong_tien.call(receipt),280000);
    assert.equal(receipt.serviceTotal({gia:50000,so_luong:2}),100000);
    assert.match(source,/break-inside: avoid/);
    assert.match(source,/value\.so_luong/);
    assert.match(source,/Giảm giá/);
});
