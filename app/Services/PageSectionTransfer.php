<?php

namespace App\Services;

use App\Models\Page;
use App\Support\SectionCatalog;
use Illuminate\Support\Facades\DB;

/**
 * Exports a page's sections as JSON and imports them back after checking every section.
 */
class PageSectionTransfer
{
    /**
     * @return array{page: string, sections: list<array<string, mixed>>}
     */
    public function export(Page $page): array
    {
        return [
            'page' => $page->slug,
            'sections' => $page->sections()->get()->map(fn ($section): array => [
                'key' => $section->key,
                'type' => $section->type,
                'is_visible' => (bool) $section->is_visible,
                'content' => $section->content ?? (object) [],
            ])->all(),
        ];
    }

    /**
     * Nothing is saved unless every section passes.
     *
     * @return array{errors: list<string>, imported: int}
     */
    public function import(Page $page, string $json, bool $replaceAll): array
    {
        $parsed = SectionCatalog::parseJson($json);
        if ($parsed['error']) {
            return ['errors' => [$parsed['error']], 'imported' => 0];
        }

        $sections = $parsed['data']['sections'] ?? null;
        if (! is_array($sections) || ! array_is_list($sections)) {
            return ['errors' => ['The JSON needs a "sections" list: { "sections": [ { "type": "...", "content": { ... } } ] }.'], 'imported' => 0];
        }

        $allowed = SectionCatalog::allowedTypes($page->slug);
        $errors = [];
        $rows = [];

        foreach ($sections as $index => $section) {
            $number = $index + 1;
            $type = is_array($section) ? ($section['type'] ?? null) : null;

            if (! is_string($type) || ! in_array($type, $allowed, true)) {
                $errors[] = "Section {$number}: type must be one of ".implode(', ', $allowed).'.';

                continue;
            }

            $content = $section['content'] ?? [];
            if (! is_array($content) || ($content !== [] && array_is_list($content))) {
                $errors[] = "Section {$number}: content must be an object { ... }.";

                continue;
            }

            foreach (SectionCatalog::validate($type, $content) as $problem) {
                $errors[] = "Section {$number} ({$type}): {$problem}";
            }

            $key = SectionCatalog::isBlock($type)
                ? (is_string($section['key'] ?? null) && str_starts_with($section['key'], $type.'-') ? $section['key'] : SectionCatalog::keyFor($type))
                : $type;

            $rows[] = [
                'key' => $key,
                'type' => $type,
                'is_visible' => (bool) ($section['is_visible'] ?? true),
                'content' => $content,
            ];
        }

        $duplicates = collect($rows)->pluck('key')->duplicates();
        if ($duplicates->isNotEmpty()) {
            $errors[] = 'These sections appear more than once: '.$duplicates->unique()->implode(', ').'.';
        }

        if ($errors !== []) {
            return ['errors' => $errors, 'imported' => 0];
        }

        DB::transaction(function () use ($page, $rows, $replaceAll): void {
            if ($replaceAll) {
                $page->sections()->whereNotIn('key', array_column($rows, 'key'))->get()->each->delete();
            }

            $nextSort = $replaceAll ? 0 : (int) $page->sections()->max('sort_order');

            foreach ($rows as $position => $row) {
                $page->sections()->updateOrCreate(
                    ['key' => $row['key']],
                    [...$row, 'sort_order' => $replaceAll ? $position + 1 : ++$nextSort],
                );
            }
        });

        return ['errors' => [], 'imported' => count($rows)];
    }
}
