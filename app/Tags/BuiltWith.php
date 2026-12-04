<?php

namespace App\Tags;

use App\Support\BuiltWith as Inspector;
use Statamic\Tags\Tags;

/**
 * {{ built_with:collections }}, {{ built_with:collection handle="events" }}, {{ built_with:container handle="pub_images" }},
 * {{ built_with:globals }} and {{ built_with:routes method="POST" }}. Structure only; see App\Support\BuiltWith.
 */
class BuiltWith extends Tags
{
    protected static $handle = 'built_with';

    public function collections()
    {
        return $this->loop($this->inspector()->collections());
    }

    public function collection()
    {
        $item = $this->inspector()->collection((string) $this->params->get('handle', ''));

        return $item ?: $this->parseNoResults();
    }

    public function container()
    {
        $item = $this->inspector()->container((string) $this->params->get('handle', ''));

        return $item ?: $this->parseNoResults();
    }

    public function globals()
    {
        return $this->loop($this->inspector()->globals());
    }

    public function routes()
    {
        $method = $this->params->get('method');

        return $this->loop($this->inspector()->routes($method ? (string) $method : null));
    }

    private function loop(array $items)
    {
        return $items === [] ? $this->parseNoResults() : $this->parseLoop($items);
    }

    private function inspector(): Inspector
    {
        return app(Inspector::class);
    }
}
