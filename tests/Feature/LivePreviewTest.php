<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\User;
use Tests\TestCase;

/** Statamic's real Live Preview endpoint renders an unsaved change on the front end and leaves the public page alone. */
class LivePreviewTest extends TestCase
{
    private const DRAFT = 'A draft line that only Live Preview should show.';

    public function test_a_changed_entry_renders_in_preview_while_the_public_page_stays_the_same(): void
    {
        $entry = Entry::query()->where('collection', 'pages')->where('slug', 'about')->first();
        $original = (string) $entry->get('standfirst');
        $this->assertNotSame(self::DRAFT, $original);

        $user = User::make()->id('preview-test')->email('preview-test@pink-pincer.invalid')->makeSuper();

        $response = $this->actingAs($user)->postJson('/cp/collections/pages/entries/'.$entry->id().'/preview', [
            'preview' => array_merge(Arr::except($entry->data()->all(), ['strip_image']), ['standfirst' => self::DRAFT]),
        ])->assertOk()->assertJsonStructure(['token', 'url']);

        $previewUrl = $response->json('url');
        $this->assertStringContainsString('/about', $previewUrl);
        $this->assertStringContainsString('token=', $previewUrl);

        $this->get($previewUrl)->assertOk()->assertSee(self::DRAFT, false);
        // The preview sets values on the entry object held in this process; a visitor is a separate request, so boot a fresh app for them.
        $this->refreshApplication();
        $this->get('/about')->assertOk()->assertDontSee(self::DRAFT, false)->assertSee(e($original), false);

        $this->assertSame($original, (string) Entry::find($entry->id())->get('standfirst'), 'nothing was saved');
    }

    public function test_preview_needs_a_signed_in_editor(): void
    {
        $entry = Entry::query()->where('collection', 'pages')->where('slug', 'about')->first();

        $this->postJson('/cp/collections/pages/entries/'.$entry->id().'/preview', ['preview' => ['standfirst' => self::DRAFT]])
            ->assertUnauthorized();
    }

    public function test_pages_keep_revisions_for_a_draft_working_copy(): void
    {
        $this->assertTrue(Collection::findByHandle('pages')->revisionsEnabled());
    }
}
