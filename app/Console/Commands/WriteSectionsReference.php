<?php

namespace App\Console\Commands;

use App\Support\SectionCatalog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('content:sections-reference {--path=content-plan/SECTIONS-REFERENCE.md : Where to write the file}')]
#[Description('Write the page sections reference from the section catalogue')]
class WriteSectionsReference extends Command
{
    public function handle(): int
    {
        $path = base_path((string) $this->option('path'));
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $this->render());

        $this->info('Wrote '.$this->option('path'));

        return self::SUCCESS;
    }

    protected function render(): string
    {
        $types = SectionCatalog::types();
        $lines = [
            '# Page sections reference',
            '',
            'Generated from `app/Support/SectionCatalog.php` by `php artisan content:sections-reference`. Do not edit by hand; change the catalogue and run the command again.',
            '',
            'Edit content in **Admin → Content → Pages**. Every section has normal form fields. For bulk work, open **Advanced: JSON** on a section, or use **Import / export** at the top of the page to move all sections at once.',
            '',
            'Rules for JSON:',
            '',
            '- Text goes in double quotes. Bangla goes in the same field name with `_bn` at the end, e.g. `title_bn`. Leave Bangla out to show English.',
            '- Links start with `/` for pages on this site, or `https://` for other sites.',
            '- Images are paths: either an uploaded file (`pages/photo.webp`) or a bundled image (`/images/lookbook/hero.webp`). Upload new images through the form.',
            '- A field that is not listed for a section is rejected, so typos are caught before saving.',
            '',
            '## Which sections each page accepts',
            '',
            '| Page | Address | Sections |',
            '| --- | --- | --- |',
        ];

        $addresses = ['home' => '/', 'about' => '/about', 'faq' => '/faq', 'contact' => '/contact', 'wholesale' => '/wholesale', 'size-guide' => '/size-guide'];
        foreach (SectionCatalog::SYSTEM_PAGES as $slug => $sections) {
            $accepted = array_map(fn (string $type): string => '`'.$type.'`', SectionCatalog::allowedTypes($slug));
            $lines[] = "| {$slug} | {$addresses[$slug]} | ".implode(', ', $accepted).' |';
        }
        $lines[] = '| policy-delivery-returns, policy-privacy, policy-terms | /policies/… | `body` |';
        $lines[] = '| Any new page | /pages/{slug} | '.implode(', ', array_map(fn (string $type): string => '`'.$type.'`', SectionCatalog::BLOCKS)).' |';
        $lines[] = '';
        $lines[] = 'Page sections (hero, manifesto, intro, …) appear once per page. Blocks (text, image_text, banner, faq_list, call_to_action) can be added as many times as you like and show below the page\'s own content, in the order you drag them.';
        $lines[] = '';

        foreach ($types as $type => $definition) {
            $lines[] = "## `{$type}` — {$definition['label']}";
            $lines[] = '';
            $lines[] = $definition['description'];
            $lines[] = '';
            $lines[] = '| Field | Kind | Bangla | What it changes |';
            $lines[] = '| --- | --- | --- | --- |';
            foreach ($definition['fields'] as $field) {
                array_push($lines, ...$this->fieldRows($field, ''));
            }
            $lines[] = '';
            $lines[] = 'Example:';
            $lines[] = '';
            $lines[] = '```json';
            $lines[] = (string) json_encode($definition['example'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $lines[] = '```';
            $lines[] = '';
        }

        $lines[] = '## Import file format';
        $lines[] = '';
        $lines[] = '```json';
        $lines[] = (string) json_encode([
            'page' => 'about',
            'sections' => [
                ['type' => 'manifesto', 'is_visible' => true, 'content' => $types['manifesto']['example']],
                ['type' => 'call_to_action', 'is_visible' => true, 'content' => $types['call_to_action']['example']],
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $lines[] = '```';
        $lines[] = '';
        $lines[] = '"Add and update" keeps sections that are not in the file. "Replace" leaves the page with exactly the sections in the file. If any section fails the check, nothing is saved.';
        $lines[] = '';

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $field
     * @return list<string>
     */
    protected function fieldRows(array $field, string $prefix): array
    {
        $kind = match ($field['kind']) {
            'list' => 'list of rows',
            'select' => 'one of: '.implode(', ', array_map(fn (string $option): string => '`'.$option.'`', array_keys($field['options'] ?? []))),
            default => $field['kind'],
        };

        $rows = ['| `'.$prefix.$field['name'].'` | '.$kind.' | '.(($field['bilingual'] ?? false) ? '`'.$field['name'].'_bn`' : '—').' | '.$field['label'].(isset($field['help']) ? '. '.$field['help'] : '').' |'];

        foreach ($field['fields'] ?? [] as $child) {
            array_push($rows, ...$this->fieldRows($child, $prefix.$field['name'].'[].'));
        }

        return $rows;
    }
}
