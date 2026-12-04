<?php

namespace Tests\Feature;

use App\Support\BuiltWith;
use Mockery;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Tests\TestCase;

/** /built-with/ is read from Statamic's own registry, not from copied lists, and leaves sensitive things out. */
class BuiltWithTest extends TestCase
{
    public function test_every_collection_in_statamic_is_listed_with_its_route(): void
    {
        $html = $this->get('/built-with')->assertOk()->getContent();

        foreach (Collection::all() as $collection) {
            $this->assertStringContainsString('<code>'.$collection->handle().'</code>', $html, $collection->handle());
            if ($route = $collection->route('default')) {
                $shown = str_replace('{mount}', rtrim((string) $collection->uri('default'), '/'), $route);
                $this->assertStringContainsString(e($shown), $html, $route);
            }
        }
    }

    public function test_a_topic_shows_the_field_handles_of_its_blueprint(): void
    {
        $html = $this->get('/built-with/events')->assertOk()->getContent();

        $blueprint = Collection::findByHandle('events')->entryBlueprint();
        $this->assertNotEmpty($blueprint->fields()->all());
        foreach ($blueprint->fields()->all() as $field) {
            $this->assertStringContainsString('<code>'.$field->handle().'</code>', $html, $field->handle());
        }
    }

    public function test_the_menu_dish_bard_set_and_its_fields_are_read_from_the_blueprint(): void
    {
        $this->get('/built-with/menus')
            ->assertOk()
            ->assertSee('menu_content › menu_item', false)
            ->assertSee('dish_name, description, price, dietary', false);
    }

    public function test_the_collection_tree_is_read_from_the_structure(): void
    {
        $this->get('/built-with/spaces')
            ->assertOk()
            ->assertSee('COLLECTION TREE', false)
            ->assertSee('The Snug', false);
    }

    public function test_mounted_collections_show_their_page_path_and_link_up_to_it(): void
    {
        $this->get('/built-with/events')->assertOk()->assertSee('<code>/whats-on/{slug}</code>', false);
        $this->get('/built-with/events')->assertSee('<li><a href="/built-with">Built with Statamic</a></li>', false);
    }

    public function test_the_tree_is_built_from_one_query_without_a_lookup_per_branch(): void
    {
        $branchIds = ['bdf4a842-08d6-4362-9b04-53438359bc1b', '086a4678-2684-46fb-a0d2-cb382427c21b'];
        $original = Entry::getFacadeRoot();
        $spy = Mockery::mock($original)->makePartial();
        $spy->shouldReceive('find')->with(Mockery::on(fn ($id) => in_array($id, $branchIds, true)))->never();
        $spy->shouldReceive('find')->passthru();
        Entry::swap($spy);

        try {
            $spaces = app(BuiltWith::class)->collection('spaces');
        } finally {
            Entry::swap($original);
        }

        $this->assertSame(
            [['depth' => 0, 'title' => 'The Dining Room', 'url' => '/spaces/the-dining-room'], ['depth' => 0, 'title' => 'The Snug', 'url' => '/spaces/the-snug']],
            $spaces['tree'],
        );
    }

    public function test_the_tree_stays_live_and_leaves_out_unpublished_entries(): void
    {
        $tree = base_path('content/trees/collections/spaces.yaml');
        $treeBytes = file_get_contents($tree);
        $snug = Entry::find('086a4678-2684-46fb-a0d2-cb382427c21b');
        $snugBytes = file_get_contents($snug->path());

        try {
            $snug->published(false)->save();
            Entry::make()->collection('spaces')->slug('pin898-cellar')->published(true)
                ->data(['title' => 'The Cellar', 'capacity_seated' => 8, 'summary' => 'A test room.'])->save();

            $titles = array_column(app(BuiltWith::class)->collection('spaces')['tree'], 'title');
            $this->assertContains('The Cellar', $titles);
            $this->assertNotContains('The Snug', $titles);
        } finally {
            Entry::query()->where('collection', 'spaces')->where('slug', 'pin898-cellar')->get()->each->delete();
            $snug->published(true)->save();
            file_put_contents($snug->path(), $snugBytes);
            file_put_contents($tree, $treeBytes);
        }
    }

    public function test_a_topic_uses_the_collection_named_in_its_entry_not_the_entry_own_collection(): void
    {
        $this->get('/built-with/people')->assertOk()->assertSee('<code>people</code>', false)->assertSee('<code>person</code>', false);
    }

    public function test_only_this_sites_own_routes_are_listed_and_never_the_control_panel(): void
    {
        $html = $this->get('/built-with/forms')->assertOk()->getContent();

        $this->assertStringContainsString('POST /demo-enquiry', $html);
        $this->assertStringNotContainsString('/cp/', $html);
        $this->assertStringNotContainsString('{segments', $html);
    }

    public function test_values_secrets_and_users_are_never_shown(): void
    {
        foreach (['/built-with', '/built-with/forms', '/built-with/images', '/built-with/publishing'] as $uri) {
            $main = $this->mainOf($this->get($uri)->assertOk()->getContent());
            $this->assertStringNotContainsString((string) config('app.key'), $main);
            $this->assertStringNotContainsString('DB_', $main);
            $this->assertStringNotContainsString('MAIL_', $main);
            $this->assertStringNotContainsString('14867072', $main, 'global values stay out of the notes');
            $this->assertStringNotContainsString('Blueprint user', $main);
        }
    }

    public function test_a_collection_can_be_hidden_by_config(): void
    {
        config(['pincer.built_with.hidden_collections' => ['people']]);

        $main = $this->mainOf($this->get('/built-with')->assertOk()->getContent());
        $this->assertStringNotContainsString('<code>people</code>', $main);
        $this->assertStringContainsString('<code>events</code>', $main);
        $this->assertStringNotContainsString('<code>person</code>', $this->mainOf($this->get('/built-with/people')->getContent()));
    }

    public function test_a_topic_ignores_a_handle_that_is_not_a_collection(): void
    {
        $this->assertNull(app(BuiltWith::class)->collection('../../.env'));
        $this->assertNull(app(BuiltWith::class)->container('..'));
        $this->assertNull(app(BuiltWith::class)->collection('nope'));
    }

    public function test_the_page_has_its_own_title_and_description_and_the_honest_split(): void
    {
        $this->get('/built-with')
            ->assertOk()
            ->assertSee('<title>Built with Statamic · The Pink Pincer</title>', false)
            ->assertSee('planned and built by MultiVac', false)
            ->assertSee('What MultiVac did on this site', false)
            ->assertSee('What the box does for a real site', false)
            ->assertSeeInOrder([
                'MultiVac edited the Pincer’s pages and entries through the CMS, wrote the made-up talk listing as an event entry and tested the pages on the dev box',
                'Its dev site has a backup too.',
                'The box backs a dev site up whenever the owner asks, and can do it automatically every night and after a big change.',
                'made-up talk night in the pub diary',
            ], false)
            ->assertDontSee('Nothing after the build has happened', false)
            ->assertDontSee('Q&amp;A in the control panel', false)
            ->assertDontSee('some didn’t', false)
            ->assertSee('Before an rsync or SFTP deploy to production, it backs up the files the deploy will change', false)
            ->assertSee('If that backup fails, nothing goes out unless the owner says so.', false)
            ->assertSee('A git deploy copies nothing first', false)
            ->assertDontSee('None of that has been done for the Pincer', false)
            ->assertDontSee('A backup of the live site is taken before each production deploy', false)
            ->assertDontSee('daily backup', false)
            ->assertDontSee('Turnstile', false)
            ->assertSee('href="https://in-a-box.online?utm_source=pink-pincer&amp;utm_medium=referral&amp;utm_campaign=demo"', false)
            ->assertSee('href="https://pinkcrab.co.uk?utm_source=pink-pincer&amp;utm_medium=referral&amp;utm_campaign=demo"', false)
            ->assertSee('href="https://statamic.com"', false);

        $this->assertSame(1, preg_match('#<meta name="description" content="[^"]{60,200}">#', $this->get('/built-with')->getContent()));
    }

    public function test_a_build_note_title_differs_from_the_pub_page_of_the_same_name(): void
    {
        $this->get('/menus')->assertOk()->assertSee('<title>Menus · The Pink Pincer</title>', false);
        $this->get('/built-with/menus')->assertOk()->assertSee('<title>Menus · Build notes · The Pink Pincer</title>', false);
    }

    public function test_the_blueprint_facade_and_the_page_agree_on_the_docs_blueprint(): void
    {
        $handles = Blueprint::in('collections/docs')->first()->fields()->all()->map->handle()->all();

        $this->assertContains('described_collection', $handles);
        $this->assertNotContains('route_example', $handles, 'no hand-typed copies of what Statamic already knows');
    }

    private function mainOf(string $html): string
    {
        preg_match('#<main.*?</main>#s', $html, $m);

        return $m[0] ?? '';
    }
}
