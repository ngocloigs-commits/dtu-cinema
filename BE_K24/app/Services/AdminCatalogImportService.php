<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/** Local import of reviewed service and general-voucher snapshots, never customer data. */
class AdminCatalogImportService
{
    public function import(array $manifest, bool $dryRun = false): array
    {
        if (!app()->environment(['local', 'testing']) || config('database.connections.'.config('database.default').'.driver') !== 'sqlite') {
            throw new RuntimeException('Catalog imports are limited to local/testing SQLite.');
        }
        if (($manifest['source_url'] ?? null) !== 'https://dtucinema.deloydz.io.vn/'
            || ($manifest['source_api'] ?? null) !== 'https://becinemadtu.deloydz.io.vn/api') {
            throw new InvalidArgumentException('Unexpected catalog source.');
        }
        $this->date($manifest['retrieved_at'] ?? null);
        $summary = ['dry_run'=>$dryRun, 'services_created'=>0, 'vouchers_created'=>0, 'skipped'=>[], 'mappings'=>[]];
        $services = $this->prepare($manifest['services'] ?? null, 'services', $summary);
        $vouchers = $this->prepare($manifest['vouchers'] ?? null, 'vouchers', $summary);
        DB::beginTransaction();
        try {
            foreach (['services'=>['dich_vus', 'ten_dich_vu', $services], 'vouchers'=>['vouchers', 'ma_code', $vouchers]] as $kind=>[$table, $field, $rows]) {
                $existing = DB::table($table)->orderBy('id')->lockForUpdate()->get()->groupBy(fn ($row) => $this->key($row->$field));
                foreach ($rows as $row) {
                    $sourceId = $row['_source_id']; unset($row['_source_id']);
                    $matches = $existing->get($this->key($row[$field]));
                    if ($matches && $matches->count() > 1) throw new RuntimeException('Ambiguous local catalog entry: '.$row[$field]);
                    if ($matches) {
                        $id = $matches->first()->id;
                        $summary['skipped'][] = ['kind'=>$kind, 'name'=>$row[$field], 'reason'=>'already_exists'];
                    } else {
                        $id = DB::table($table)->insertGetId($row);
                        $summary[$kind.'_created']++;
                    }
                    $summary['mappings'][] = ['kind'=>$kind, 'source_id'=>$sourceId, 'local_id'=>$id, 'name'=>$row[$field]];
                }
            }
            $dryRun ? DB::rollBack() : DB::commit();
            return $summary;
        } catch (\Throwable $error) {
            DB::rollBack();
            throw $error;
        }
    }

    private function prepare(mixed $rows, string $kind, array &$summary): array
    {
        if (!is_array($rows) || !array_is_list($rows) || count($rows) > 500) throw new InvalidArgumentException('Invalid catalog list.');
        $prepared = []; $seen = [];
        foreach ($rows as $row) {
            if (!is_array($row)) throw new InvalidArgumentException('Invalid catalog entry.');
            $field = $kind === 'services' ? 'ten_dich_vu' : 'ma_code';
            $name = $this->text($row[$field] ?? null, 255);
            if (str_starts_with(Str::upper($name), 'QA-') || ($kind === 'services' && Str::upper($row['loai_dich_vu'] ?? '') === 'QA')) {
                $summary['skipped'][] = ['kind'=>$kind, 'name'=>$name, 'reason'=>'test_data'];
                continue;
            }
            if ($kind === 'vouchers' && (!empty($row['id_khach_hang']) || ($row['loai_voucher'] ?? null) === 'birthday')) {
                $summary['skipped'][] = ['kind'=>$kind, 'name'=>$name, 'reason'=>'personal_voucher'];
                continue;
            }
            $key = $this->key($name);
            if (isset($seen[$key])) throw new InvalidArgumentException('Duplicate catalog name: '.$name);
            $seen[$key] = true;
            $values = $kind === 'services' ? $this->service($row, $name) : $this->voucher($row, $name);
            $values['created_at'] = $this->date($row['created_at'] ?? null, true);
            $values['updated_at'] = $this->date($row['updated_at'] ?? null, true);
            $values['_source_id'] = $row['id'] ?? null;
            $prepared[] = $values;
        }
        return $prepared;
    }

    private function service(array $row, string $name): array
    {
        $url = $this->text($row['hinh_anh'] ?? null, 2000);
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (!filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PASS) !== null
            || $host === 'localhost' || str_ends_with($host, '.local') || !str_contains($host, '.')
            || (filter_var($host, FILTER_VALIDATE_IP) && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE))) {
            throw new InvalidArgumentException('Service image must use a public HTTPS URL.');
        }
        return ['ten_dich_vu'=>$name, 'loai_dich_vu'=>isset($row['loai_dich_vu']) ? $this->text($row['loai_dich_vu'], 255) : null,
            'hinh_anh'=>$url, 'gia'=>$this->integer($row['gia'] ?? null),
            'so_luong_ton'=>$this->integer($row['so_luong_ton'] ?? null),
            'nguong_canh_bao_ton'=>$this->integer($row['nguong_canh_bao_ton'] ?? null),
            'can_quan_ly_ton_kho'=>$this->integer($row['can_quan_ly_ton_kho'] ?? null, 1),
            'mo_ta'=>$this->text($row['mo_ta'] ?? null, 10000, true), 'tinh_trang'=>$this->integer($row['tinh_trang'] ?? null, 1)];
    }

    private function voucher(array $row, string $code): array
    {
        if (!preg_match('/^[a-zA-Z0-9_-]{1,255}$/', $code) || !in_array($row['loai_voucher'] ?? null, [null, 'general'], true)) {
            throw new InvalidArgumentException('Invalid general voucher.');
        }
        $start = $this->date($row['thoi_gian_bat_dau'] ?? null);
        $end = $this->date($row['thoi_gian_ket_thuc'] ?? null);
        if ($start > $end) throw new InvalidArgumentException('Voucher end precedes start.');
        return ['ma_code'=>$code, 'loai_voucher'=>$row['loai_voucher'] ?? null, 'id_khach_hang'=>null,
            'thoi_gian_bat_dau'=>$start, 'thoi_gian_ket_thuc'=>$end,
            'so_giam_gia'=>$this->integer($row['so_giam_gia'] ?? null, 100),
            'so_tien_toi_da'=>$this->integer($row['so_tien_toi_da'] ?? null),
            'so_tien_giam_gia'=>$this->integer($row['so_tien_giam_gia'] ?? null),
            'so_lan_su_dung'=>$this->integer($row['so_lan_su_dung'] ?? null),
            'so_lan_da_dung'=>$this->integer($row['so_lan_da_dung'] ?? null),
            'tinh_trang'=>$this->integer($row['tinh_trang'] ?? null, 1)];
    }

    private function integer(mixed $value, int $maximum = 2147483647): int
    {
        if (is_bool($value)) $value = (int) $value;
        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < 0 || (int) $value > $maximum) {
            throw new InvalidArgumentException('Invalid catalog numeric value.');
        }
        return (int) $value;
    }

    private function text(mixed $value, int $max, bool $empty = false): string
    {
        if (!is_string($value) || mb_strlen($value) > $max || (!$empty && trim($value) === '')) throw new InvalidArgumentException('Invalid catalog text.');
        return trim($value);
    }

    private function date(mixed $value, bool $nullable = false): ?string
    {
        if ($value === null && $nullable) return null;
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})?$/', $value)) {
            throw new InvalidArgumentException('Invalid catalog date.');
        }
        try {
            $date = CarbonImmutable::parse($value, 'Asia/Ho_Chi_Minh');
            if ($date->format('Y-m-d') !== substr($value, 0, 10)) throw new InvalidArgumentException('Invalid date.');
            return $date->setTimezone('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s');
        } catch (\Throwable) { throw new InvalidArgumentException('Invalid catalog date.'); }
    }

    private function key(string $value): string { return Str::lower(Str::squish($value)); }
}
