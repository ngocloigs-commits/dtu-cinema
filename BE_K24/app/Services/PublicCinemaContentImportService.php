<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/** Imports a reviewed public snapshot without replacing local business data. */
class PublicCinemaContentImportService
{
    private const PAGE = 'https://dtucinema.deloydz.io.vn/';
    private const API = 'https://becinemadtu.deloydz.io.vn/api/client/trang-chu/get-data';
    private const ARTICLE_FIELDS = ['tieu_de', 'mo_ta_ngan', 'noi_dung', 'hinh_anh', 'tag'];
    private const TAGS = ['p', 'strong', 'em', 'small', 'h2', 'h3', 'h4', 'a', 'ul', 'ol', 'li', 'br', 'blockquote', 'b', 'i'];

    public function import(array $manifest, bool $dryRun = false): array
    {
        if (!app()->environment(['local', 'testing']) || config('database.connections.'.config('database.default').'.driver') !== 'sqlite') {
            throw new RuntimeException('Public snapshot import is limited to local/testing SQLite.');
        }
        if (($manifest['source_page'] ?? null) !== self::PAGE || ($manifest['source_api'] ?? null) !== self::API
            || ($manifest['rights_status'] ?? null) !== 'unverified') {
            throw new InvalidArgumentException('Expected a reviewed snapshot from the cinema public API.');
        }
        $this->timestamp($manifest['retrieved_at'] ?? null);
        $articles = $this->prepare($manifest['articles'] ?? null, true);
        $slides = $this->prepare($manifest['slides'] ?? null, false);
        $result = ['dry_run'=>$dryRun, 'source_page'=>self::PAGE, 'rights_status'=>'unverified',
            'articles_created'=>0, 'articles_updated'=>0, 'slides_created'=>0, 'slides_updated'=>0, 'mappings'=>[]];
        DB::beginTransaction();
        try {
            foreach (['articles'=>['bai_viets', $articles], 'slides'=>['slides', $slides]] as $kind=>[$table, $rows]) {
                $existing = DB::table($table)->orderBy('id')->lockForUpdate()->get()->groupBy(fn ($row) => $this->key($row->tieu_de));
                foreach ($rows as $row) {
                    $matches = $existing->get($this->key($row['tieu_de']));
                    if ($matches && $matches->count() > 1) throw new RuntimeException('Ambiguous local content title.');
                    $old = $matches?->first();
                    $sourceId = $row['_source_id'];
                    unset($row['_source_id']);
                    if ($old) {
                        $changes = [];
                        foreach ($kind === 'articles' ? self::ARTICLE_FIELDS : ['tieu_de', 'hinh_anh'] as $field) {
                            if (trim((string) ($old->$field ?? '')) === '') $changes[$field] = $row[$field];
                        }
                        if ($changes) {
                            DB::table($table)->where('id', $old->id)->update($changes);
                            $result[$kind.'_updated']++;
                        }
                        $id = $old->id;
                    } else {
                        $id = DB::table($table)->insertGetId($row);
                        $result[$kind.'_created']++;
                    }
                    $result['mappings'][] = ['kind'=>$kind, 'source_id'=>$sourceId, 'local_id'=>$id, 'title'=>$row['tieu_de']];
                }
            }
            $dryRun ? DB::rollBack() : DB::commit();
            return $result;
        } catch (\Throwable $error) {
            DB::rollBack();
            throw $error;
        }
    }

    private function prepare(mixed $rows, bool $article): array
    {
        if (!is_array($rows) || !array_is_list($rows) || count($rows) > 100) throw new InvalidArgumentException('Invalid content list.');
        $prepared = []; $keys = [];
        foreach ($rows as $row) {
            if (!is_array($row) || (int) ($row['tinh_trang'] ?? 0) !== 1) throw new InvalidArgumentException('Only published public content is accepted.');
            $clean = [];
            foreach ($article ? self::ARTICLE_FIELDS : ['tieu_de', 'hinh_anh'] as $field) {
                if (!is_string($row[$field] ?? null) || trim($row[$field]) === '') throw new InvalidArgumentException('Missing content field: '.$field);
                if (strlen($row[$field]) > ($field === 'noi_dung' ? 200000 : 4000)) throw new InvalidArgumentException('Content exceeds the import limit.');
                $clean[$field] = $field === 'noi_dung' ? $this->html($row[$field]) : trim(strip_tags($row[$field]));
                if ($clean[$field] === '') throw new InvalidArgumentException('Empty content after cleaning: '.$field);
            }
            $clean['hinh_anh'] = $this->publicUrl($row['hinh_anh']);
            $key = $this->key($clean['tieu_de']);
            if (isset($keys[$key])) throw new InvalidArgumentException('Duplicate content title in snapshot.');
            $keys[$key] = true;
            $clean['tinh_trang'] = 1;
            $clean['created_at'] = $this->timestamp($row['created_at'] ?? null, true);
            $clean['updated_at'] = $this->timestamp($row['updated_at'] ?? null, true);
            $clean['_source_id'] = $row['id'] ?? null;
            $prepared[] = $clean;
        }
        return $prepared;
    }

    private function html(string $html): string
    {
        // Older source records contain literal backslashes around quoted HTML attributes.
        $html = str_replace(['\\"', "\\'"], ['"', "'"], $html);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            $dom->loadHTML('<?xml encoding="UTF-8"><div id="content-import-root">'.$html.'</div>', LIBXML_NONET | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            $root = $dom->getElementById('content-import-root');
            if (!$root) throw new InvalidArgumentException('Could not parse article content.');
            $this->cleanChildren($root);
            $safe = '';
            foreach ($root->childNodes as $child) $safe .= $dom->saveHTML($child);
            if (trim(strip_tags($safe)) === '') throw new InvalidArgumentException('Article has no readable content.');
            return $safe;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function cleanChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE) {
                $parent->removeChild($child);
                continue;
            }
            if (!$child instanceof DOMElement) continue;
            $tag = strtolower($child->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'template'], true)) {
                $parent->removeChild($child);
                continue;
            }
            $href = $tag === 'a' ? $child->getAttribute('href') : '';
            foreach (iterator_to_array($child->attributes) as $attribute) $child->removeAttributeNode($attribute);
            $this->cleanChildren($child);
            if (!in_array($tag, self::TAGS, true)) {
                while ($child->firstChild) $parent->insertBefore($child->firstChild, $child);
                $parent->removeChild($child);
                continue;
            }
            if ($href !== '') {
                try {
                    $child->setAttribute('href', $this->publicUrl($href));
                    $child->setAttribute('target', '_blank');
                    $child->setAttribute('rel', 'noopener noreferrer');
                } catch (InvalidArgumentException) { /* Keep link text, discard an unsafe destination. */ }
            }
        }
    }

    private function publicUrl(string $value): string
    {
        $value = trim($value);
        $url = parse_url($value);
        $host = strtolower($url['host'] ?? '');
        if (!filter_var($value, FILTER_VALIDATE_URL) || ($url['scheme'] ?? '') !== 'https' || $host === ''
            || isset($url['user']) || isset($url['pass']) || preg_match('/[\x00-\x20\\\\]/', $value)
            || $host === 'localhost' || str_ends_with($host, '.local') || !str_contains($host, '.')
            || (filter_var($host, FILTER_VALIDATE_IP) && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE))) {
            throw new InvalidArgumentException('Only public HTTPS content URLs are accepted.');
        }
        return $value;
    }

    private function key(string $title): string { return Str::lower(Str::squish($title)); }

    private function timestamp(mixed $value, bool $nullable = false): ?string
    {
        if ($nullable && $value === null) return null;
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $value)) throw new InvalidArgumentException('Invalid source timestamp.');
        try { return CarbonImmutable::parse($value)->setTimezone('Asia/Ho_Chi_Minh')->format('Y-m-d H:i:s'); }
        catch (\Throwable) { throw new InvalidArgumentException('Invalid source timestamp.'); }
    }
}
