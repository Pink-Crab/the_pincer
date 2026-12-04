<?php

namespace App\Tags;

use App\Support\EventOccurrences;
use Illuminate\Support\Carbon;
use Statamic\Facades\Entry;
use Statamic\Tags\Tags;

class Events extends Tags
{
    /** {{ events }} is the same as {{ events:upcoming }}. */
    public function index()
    {
        return $this->upcoming();
    }

    /** {{ events:upcoming limit="6" offset="1" }} */
    public function upcoming()
    {
        $limit = (int) $this->params->get('limit', 10);
        $offset = (int) $this->params->get('offset', 0);

        $items = array_slice($this->occurrences(null, $limit + $offset), $offset, $limit);

        return $items === [] ? $this->parseNoResults() : $this->parseLoop($items);
    }

    /**
     * {{ events:next field="event" }} (the entries field to read) or {{ events:next entry="<id>" }}: the next night of one event,
     * returned as `occurs_at` only so it cannot shadow the page's own variables.
     */
    public function next()
    {
        $id = (string) $this->params->get('entry', '');
        if ($id === '') {
            $picked = (array) $this->context->raw((string) $this->params->get('field', 'event'));
            $id = (string) (reset($picked) ?: '');
        }
        $items = $id === '' ? [] : $this->occurrences($id, 1);

        return $items === [] ? $this->parseNoResults() : $this->parse(['occurs_at' => $items[0]['occurs_at']]);
    }

    /** @return array<int, array<string, mixed>> */
    private function occurrences(?string $entryId, int $limit): array
    {
        $query = Entry::query()->where('collection', 'events')->where('published', true);
        if ($entryId) {
            $query->where('id', $entryId);
        }

        $from = Carbon::now();
        $items = [];

        foreach ($query->get() as $entry) {
            $starts = $entry->get('starts_at');
            if (! $starts) {
                continue;
            }
            $until = $entry->get('repeat_until');

            foreach (EventOccurrences::between(
                Carbon::parse($starts),
                (string) $entry->get('repeats', EventOccurrences::REPEAT_NONE),
                $from,
                $limit,
                $until ? Carbon::parse($until) : null,
                array_map('strval', (array) $entry->get('skip_dates', [])),
            ) as $when) {
                $items[] = array_merge($entry->toAugmentedArray(), ['occurs_at' => $when]);
            }
        }

        usort($items, fn ($a, $b) => $a['occurs_at'] <=> $b['occurs_at']);

        return array_slice($items, 0, $limit);
    }
}
