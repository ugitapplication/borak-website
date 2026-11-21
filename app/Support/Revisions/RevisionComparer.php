<?php

namespace App\Support\Revisions;

use App\Models\ContentRevision;

/**
 * Compares two revisions of the same record.
 *
 * Returns structured differences for the admin UI: scalar/SEO field
 * changes, relation/media changes (projects), and a block-level diff
 * (pages) that classifies blocks as added, removed, modified or
 * reordered. No external diff library is used.
 */
final class RevisionComparer
{
    /**
     * @return array<string, mixed>
     */
    public function compare(ContentRevision $from, ContentRevision $to): array
    {
        $a = is_array($from->snapshot) ? $from->snapshot : [];
        $b = is_array($to->snapshot) ? $to->snapshot : [];

        if (($a['kind'] ?? null) === 'page' || ($b['kind'] ?? null) === 'page') {
            return $this->comparePages($from, $to, $a, $b);
        }

        if (($a['kind'] ?? null) === 'person' || ($b['kind'] ?? null) === 'person') {
            return $this->comparePeople($from, $to, $a, $b);
        }

        if (($a['kind'] ?? null) === 'company_profile' || ($b['kind'] ?? null) === 'company_profile') {
            return $this->compareCompanyProfiles($from, $to, $a, $b);
        }

        return $this->compareProjects($from, $to, $a, $b);
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     * @return array<string, mixed>
     */
    private function comparePages(ContentRevision $from, ContentRevision $to, array $a, array $b): array
    {
        $fields = [];

        foreach ([
            'title' => 'Title',
            'slug' => 'Slug',
            'excerpt' => 'Excerpt',
            'content' => 'Content',
            'content_type' => 'Composition mode',
            'template' => 'Template',
        ] as $key => $label) {
            $fields[] = $this->field($label, $a[$key] ?? null, $b[$key] ?? null);
        }

        foreach ([
            'meta_title' => 'Meta title',
            'meta_description' => 'Meta description',
            'canonical_url' => 'Canonical URL',
        ] as $key => $label) {
            $fields[] = $this->field($label, data_get($a, 'seo.'.$key), data_get($b, 'seo.'.$key));
        }

        return [
            'from' => $this->meta($from),
            'to' => $this->meta($to),
            'kind' => 'page',
            'fields' => array_values(array_filter($fields, fn (array $f) => $f['changed'])),
            'unchanged_fields' => count(array_filter($fields, fn (array $f) => ! $f['changed'])),
            'blocks' => $this->compareBlocks(
                is_array($a['blocks'] ?? null) ? $a['blocks'] : [],
                is_array($b['blocks'] ?? null) ? $b['blocks'] : [],
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     * @return array<string, mixed>
     */
    private function comparePeople(ContentRevision $from, ContentRevision $to, array $a, array $b): array
    {
        $fa = is_array($a['fields'] ?? null) ? $a['fields'] : [];
        $fb = is_array($b['fields'] ?? null) ? $b['fields'] : [];
        $keys = array_values(array_unique(array_merge(array_keys($fa), array_keys($fb))));
        sort($keys);

        $fields = [];

        foreach ($keys as $key) {
            $fields[] = $this->field(str($key)->replace('_', ' ')->title()->toString(), $fa[$key] ?? null, $fb[$key] ?? null);
        }

        $fields[] = $this->field('Photo', data_get($a, 'media.photo'), data_get($b, 'media.photo'));

        return [
            'from' => $this->meta($from),
            'to' => $this->meta($to),
            'kind' => 'person',
            'fields' => array_values(array_filter($fields, fn (array $f) => $f['changed'])),
            'unchanged_fields' => count(array_filter($fields, fn (array $f) => ! $f['changed'])),
            'blocks' => ['added' => [], 'removed' => [], 'modified' => [], 'reordered' => [], 'order_changed' => false],
        ];
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     * @return array<string, mixed>
     */
    private function compareCompanyProfiles(ContentRevision $from, ContentRevision $to, array $a, array $b): array
    {
        $fa = is_array($a['fields'] ?? null) ? $a['fields'] : [];
        $fb = is_array($b['fields'] ?? null) ? $b['fields'] : [];
        $keys = array_values(array_unique(array_merge(array_keys($fa), array_keys($fb))));
        sort($keys);

        $fields = [];

        foreach ($keys as $key) {
            $fields[] = $this->field(str($key)->replace('_', ' ')->title()->toString(), $fa[$key] ?? null, $fb[$key] ?? null);
        }

        $fields[] = $this->field('Social image', data_get($a, 'media.og_image'), data_get($b, 'media.og_image'));

        foreach (['meta_title', 'meta_description', 'canonical_url'] as $key) {
            $fields[] = $this->field(str($key)->replace('_', ' ')->title()->toString(), data_get($a, 'seo.'.$key), data_get($b, 'seo.'.$key));
        }

        return [
            'from' => $this->meta($from),
            'to' => $this->meta($to),
            'kind' => 'company_profile',
            'fields' => array_values(array_filter($fields, fn (array $f) => $f['changed'])),
            'unchanged_fields' => count(array_filter($fields, fn (array $f) => ! $f['changed'])),
            'blocks' => ['added' => [], 'removed' => [], 'modified' => [], 'reordered' => [], 'order_changed' => false],
        ];
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     * @return array<string, mixed>
     */
    private function compareProjects(ContentRevision $from, ContentRevision $to, array $a, array $b): array
    {
        $fa = is_array($a['fields'] ?? null) ? $a['fields'] : [];
        $fb = is_array($b['fields'] ?? null) ? $b['fields'] : [];
        $keys = array_values(array_unique(array_merge(array_keys($fa), array_keys($fb))));
        sort($keys);

        $fields = [];

        foreach ($keys as $key) {
            $fields[] = $this->field(str($key)->replace('_', ' ')->title()->toString(), $fa[$key] ?? null, $fb[$key] ?? null);
        }

        $fields[] = $this->field('Category', data_get($a, 'category.name'), data_get($b, 'category.name'));
        $fields[] = $this->field('Amenities', $a['amenities'] ?? [], $b['amenities'] ?? []);
        $fields[] = $this->field('Media', $a['media'] ?? [], $b['media'] ?? []);

        foreach (['seo_title', 'seo_description', 'canonical_url'] as $key) {
            $fields[] = $this->field(str($key)->replace('_', ' ')->title()->toString(), data_get($a, 'seo.'.$key), data_get($b, 'seo.'.$key));
        }

        return [
            'from' => $this->meta($from),
            'to' => $this->meta($to),
            'kind' => 'project',
            'fields' => array_values(array_filter($fields, fn (array $f) => $f['changed'])),
            'unchanged_fields' => count(array_filter($fields, fn (array $f) => ! $f['changed'])),
            'blocks' => ['added' => [], 'removed' => [], 'modified' => [], 'reordered' => [], 'order_changed' => false],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $a
     * @param  list<array<string, mixed>>  $b
     * @return array<string, mixed>
     */
    private function compareBlocks(array $a, array $b): array
    {
        $indexA = [];
        $orderA = [];

        foreach (array_values($a) as $i => $block) {
            $id = $this->blockId($block, $i);
            $indexA[$id] = $block;
            $orderA[] = $id;
        }

        $indexB = [];
        $orderB = [];

        foreach (array_values($b) as $i => $block) {
            $id = $this->blockId($block, $i);
            $indexB[$id] = $block;
            $orderB[] = $id;
        }

        $added = [];
        $removed = [];
        $modified = [];
        $reordered = [];

        foreach ($indexB as $id => $block) {
            if (! isset($indexA[$id])) {
                $added[] = $this->blockSummary($block);

                continue;
            }

            if ($this->blockSignature($indexA[$id]) !== $this->blockSignature($block)) {
                $modified[] = [
                    'before' => $this->blockSummary($indexA[$id]),
                    'after' => $this->blockSummary($block),
                ];
            }
        }

        foreach ($indexA as $id => $block) {
            if (! isset($indexB[$id])) {
                $removed[] = $this->blockSummary($block);
            }
        }

        $commonA = array_values(array_filter($orderA, fn ($id) => isset($indexB[$id])));
        $commonB = array_values(array_filter($orderB, fn ($id) => isset($indexA[$id])));
        $orderChanged = $commonA !== $commonB;

        if ($orderChanged) {
            foreach ($commonB as $pos => $id) {
                $posA = array_search($id, $commonA, true);
                if ($posA !== false && $posA !== $pos) {
                    $reordered[] = array_merge($this->blockSummary($indexB[$id]), [
                        'from_position' => $posA + 1,
                        'to_position' => $pos + 1,
                    ]);
                }
            }
        }

        return [
            'added' => $added,
            'removed' => $removed,
            'modified' => $modified,
            'reordered' => $reordered,
            'order_changed' => $orderChanged,
        ];
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function blockId(array $block, int $index): string
    {
        $uuid = $block['uuid'] ?? null;

        return is_string($uuid) && $uuid !== '' ? 'uuid:'.$uuid : 'idx:'.$index.':'.($block['block_type'] ?? '');
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function blockSignature(array $block): string
    {
        $copy = $block;
        unset($copy['sort_order']);

        return ContentFingerprint::of($copy);
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    private function blockSummary(array $block): array
    {
        return [
            'uuid' => $block['uuid'] ?? null,
            'block_type' => $block['block_type'] ?? null,
            'label' => $block['label'] ?? null,
            'is_enabled' => (bool) ($block['is_enabled'] ?? true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function field(string $label, mixed $from, mixed $to): array
    {
        return [
            'label' => $label,
            'from' => $from,
            'to' => $to,
            'changed' => ContentFingerprint::of($from) !== ContentFingerprint::of($to),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function meta(ContentRevision $revision): array
    {
        return [
            'id' => $revision->getKey(),
            'revision_number' => $revision->revision_number,
            'created_at' => $revision->created_at?->toDateTimeString(),
            'author' => $revision->author?->name,
            'summary' => $revision->summary,
        ];
    }
}
