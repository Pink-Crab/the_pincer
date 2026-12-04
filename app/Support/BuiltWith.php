<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;
use Statamic\Entries\Collection as EntryCollection;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Site;
use Statamic\Fields\Blueprint;
use Statamic\Fields\Field;
use Statamic\Fields\Fields;

/**
 * Describes this site from the live Statamic registry for the /built-with/ pages: collections, their routes and
 * collection trees, blueprints and field handles, Bard sets, global sets, asset containers and public routes.
 *
 * It reads structure only. It never returns field values from globals, form submissions, users, config or the
 * environment, and anything listed in config('pincer.built_with') as hidden is left out.
 */
class BuiltWith
{
    /** How deep nested Bard and Replicator sets are followed. */
    private const MAX_DEPTH = 4;

    /** @return array<int, array<string, mixed>> */
    public function collections(): array
    {
        return Collection::all()
            ->reject(fn (EntryCollection $c) => in_array($c->handle(), $this->hidden('collections'), true))
            ->sortBy(fn (EntryCollection $c) => $c->title())
            ->map(fn (EntryCollection $c) => $this->describeCollection($c))
            ->values()
            ->all();
    }

    /** @return array<string, mixed>|null */
    public function collection(string $handle): ?array
    {
        if (! $this->isHandle($handle) || in_array($handle, $this->hidden('collections'), true)) {
            return null;
        }

        $collection = Collection::findByHandle($handle);

        return $collection ? $this->describeCollection($collection) : null;
    }

    /** @return array<string, mixed>|null */
    public function container(string $handle): ?array
    {
        if (! $this->isHandle($handle) || in_array($handle, $this->hidden('containers'), true)) {
            return null;
        }

        $container = AssetContainer::findByHandle($handle);
        if (! $container) {
            return null;
        }

        return [
            'handle' => $container->handle(),
            'title' => $container->title(),
            'fields' => $this->fields($container->blueprint()),
        ];
    }

    /** @return array<int, array<string, mixed>> Handles and fields only; values are never read. */
    public function globals(): array
    {
        return GlobalSet::all()
            ->reject(fn ($set) => in_array($set->handle(), $this->hidden('globals'), true))
            ->map(fn ($set) => [
                'handle' => $set->handle(),
                'title' => $set->title(),
                'fields' => $fields = $this->fields($set->blueprint()),
                'summary' => collect($fields)->pluck('handle')->implode(', '),
                'count_label' => count($fields).' fields',
            ])
            ->values()
            ->all();
    }

    /** @return array<int, array<string, string>> Only routes added by this site's own App\ code; never the control panel, vendor or catch-all routes. */
    public function routes(?string $method = null): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with(ltrim($route->getActionName(), '\\'), 'App\\') && ! str_starts_with(ltrim($route->uri(), '/'), 'cp'))
            ->flatMap(fn ($route) => collect($route->methods())
                ->reject(fn ($m) => $m === 'HEAD')
                ->map(fn ($m) => [
                    'method' => $m,
                    'uri' => '/'.ltrim($route->uri(), '/'),
                    'label' => $m.' /'.ltrim($route->uri(), '/'),
                    'handler' => $this->handler($route->getActionName()),
                ]))
            ->when($method, fn ($routes) => $routes->where('method', strtoupper($method)))
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function describeCollection(EntryCollection $collection): array
    {
        $entries = Entry::query()->where('collection', $collection->handle())->where('published', true)->get();
        $sample = $entries->first(fn ($e) => $e->url() !== null);
        $route = $this->route($collection);

        return [
            'handle' => $collection->handle(),
            'title' => $collection->title(),
            'route' => $route ?: null,
            'template' => (string) ($collection->template() ?? ''),
            'structured' => $collection->hasStructure(),
            'revisions' => $collection->revisionsEnabled(),
            'entries' => $entries->count(),
            'summary' => ($route ?: 'No route of its own').($collection->hasStructure() ? ' · tree' : ''),
            'entries_label' => $entries->count().($entries->count() === 1 ? ' entry' : ' entries'),
            'sample' => $sample ? [
                'title' => (string) $sample->get('title'),
                'url' => $sample->url(),
                'file' => $this->relative($sample->path()),
            ] : null,
            'tree' => $collection->hasStructure() ? $this->tree($collection, $entries->keyBy(fn ($e) => $e->id())->all()) : [],
            'blueprints' => $collection->entryBlueprints()
                ->map(fn (Blueprint $b) => [
                    'handle' => $b->handle(),
                    'title' => $b->title(),
                    'fields' => $this->fields($b),
                    'sets' => $this->sets($b),
                ])
                ->values()
                ->all(),
        ];
    }

    /** The collection's route; a collection mounted on a page shows that page's path in place of {mount}. */
    private function route(EntryCollection $collection): ?string
    {
        $route = $collection->route(Site::default()->handle());
        if (! $route) {
            return null;
        }

        return str_replace('{mount}', rtrim((string) $collection->uri(Site::default()->handle()), '/'), $route);
    }

    /**
     * @param  array<string, mixed>  $published  The collection's published entries by id, loaded once by the caller.
     * @return array<int, array<string, mixed>>
     */
    private function tree(EntryCollection $collection, array $published): array
    {
        $tree = $collection->structure()?->in(Site::default()->handle())?->tree() ?? [];
        $rows = [];
        $walk = function (array $branches, int $depth) use (&$walk, &$rows, $published) {
            foreach ($branches as $branch) {
                $entry = $published[$branch['entry'] ?? ''] ?? null;
                if ($entry) {
                    $rows[] = ['depth' => $depth, 'title' => (string) $entry->get('title'), 'url' => $entry->url()];
                }
                $walk($branch['children'] ?? [], $depth + 1);
            }
        };
        $walk($tree, 0);

        return $rows;
    }

    /** @return array<int, array<string, mixed>> */
    private function fields(Blueprint $blueprint): array
    {
        return $blueprint->fields()->all()
            ->map(fn (Field $f) => [
                'handle' => $f->handle(),
                'display' => (string) $f->display(),
                'type' => $f->type(),
                'required' => $f->isRequired(),
                'label' => $f->display().($f->isRequired() ? ' · required' : ''),
            ])
            ->values()
            ->all();
    }

    /** @return array<int, array<string, mixed>> Bard (and Replicator) sets, read from each field's own config. */
    private function sets(Blueprint $blueprint): array
    {
        $found = [];
        foreach ($blueprint->fields()->all() as $field) {
            $this->collectSets($field, $field->handle(), $found, 0);
        }

        return $found;
    }

    private function collectSets(Field $field, string $path, array &$found, int $depth): void
    {
        $sets = $field->get('sets');
        if (! is_array($sets) || $depth > self::MAX_DEPTH) {
            return;
        }

        foreach ($sets as $groupHandle => $group) {
            foreach (($group['sets'] ?? []) as $setHandle => $set) {
                $items = new Fields($set['fields'] ?? []);
                $inner = $items->all()->map(fn (Field $f) => [
                    'handle' => $f->handle(),
                    'display' => (string) $f->display(),
                    'type' => $f->type(),
                ])->values();
                $found[] = [
                    'field' => $path,
                    'handle' => (string) $setHandle,
                    'display' => (string) ($set['display'] ?? $setHandle),
                    'fields' => $inner->all(),
                    'path' => $path.' › '.$setHandle,
                    'summary' => ($set['display'] ?? $setHandle).': '.$inner->pluck('handle')->implode(', '),
                ];
                foreach ($items->all() as $inner) {
                    $this->collectSets($inner, $path.'.'.$setHandle.'.'.$inner->handle(), $found, $depth + 1);
                }
            }
        }
    }

    private function handler(string $action): string
    {
        if ($action === 'Closure') {
            return 'Closure';
        }

        return class_basename(explode('@', $action)[0]).(str_contains($action, '@') ? '@'.explode('@', $action)[1] : '');
    }

    private function relative(?string $path): ?string
    {
        return $path ? ltrim(str_replace(base_path(), '', $path), '/') : null;
    }

    private function isHandle(string $value): bool
    {
        return (bool) preg_match('/^[a-z0-9_]+$/', $value);
    }

    /** @return array<int, string> */
    private function hidden(string $kind): array
    {
        return (array) config('pincer.built_with.hidden_'.$kind, []);
    }
}
