<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Ptah\Support\ServerOnly;

/**
 * What this screen answers to the search of the top bar (1.73.0, see
 * Ptah\Support\GlobalSearch): its own search, over its own query — company,
 * locks, scope — as text.
 */
trait HasCrudGlobalSearch
{
    /**
     * @return list<array{id: mixed, title: string, detail: string}>
     */
    #[ServerOnly]
    public function searchHits(string $term, int $limit): array
    {
        $model = $this->resolveEloquentModel();

        if ($model === null) {
            return [];
        }

        $this->search = $term;
        [$query] = $this->buildBaseQuery($model);

        $cols = array_filter($this->comparableColumns(), static fn (array $col): bool => ($col['colsNomeFisico'] ?? '') !== 'id'
            && ! in_array($col['colsTipo'] ?? '', ['boolean', 'image', 'file'], true)
            && ! in_array($col['colsRenderer'] ?? '', ['boolean', 'image'], true));

        $hits = [];
        foreach ($query->orderByDesc($model->getQualifiedKeyName())->limit($limit)->get()->unique(fn ($record) => $record->getKey()) as $record) {
            $texts = [];
            foreach ($cols as $col) {
                $text = $this->cellText($this->formatCell($col, $record));

                if ($text !== '' && $text !== '—' && $text !== '-') {
                    $texts[] = $text;
                }
                if (count($texts) === 3) {
                    break;
                }
            }

            $hits[] = ['id' => $record->getKey(), 'title' => $texts[0] ?? '#'.$record->getKey(), 'detail' => implode(' · ', array_slice($texts, 1))];
        }

        return $hits;
    }

    /** The text of a cell, without its markup. */
    private function cellText(string $html): string
    {
        $text = html_entity_decode((string) preg_replace(['~</?(?:strong|em|u)>~', '/<[^>]*>/'], ['', ' '], $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', $text)), 0, 120);
    }
}
