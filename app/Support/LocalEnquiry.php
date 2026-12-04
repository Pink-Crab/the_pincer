<?php

namespace App\Support;

use Illuminate\Http\Request;
use Statamic\Facades\Entry;
use Statamic\Facades\GlobalSet;

final class LocalEnquiry
{
    /** Enquiry types that are not a room. Rooms come from the spaces collection, so an edited room shows up here. */
    private const GENERAL = ['general' => 'General enquiry'];

    private const EVENT = ['event' => 'An event'];

    /** Environments where the enquiry page and its links always exist. */
    private const DEMO_ENVIRONMENTS = ['local', 'testing'];

    /** Hosts the form answers on, and that Turnstile's siteverify may name. */
    public const HOSTS = ['pink-pincer.pinkcrab.space', 'pinkpincer.co.uk', 'www.pinkpincer.co.uk'];

    /** Whether the enquiry page and every "Make an enquiry" link are shown: the demo environments, or PINCER_LOCAL_ENQUIRY_ENABLED. */
    public static function listed(): bool
    {
        return app()->environment(self::DEMO_ENVIRONMENTS) || (bool) config('pincer.local_enquiry_enabled');
    }

    public static function available(Request $request): bool
    {
        if (! config('pincer.local_enquiry_enabled') || ! self::listed()) {
            return false;
        }

        // The dev site's trusted proxy rewrites Host from its own forwarded-host value before PHP.
        // Do not parse X-Forwarded-Host here: only the exact site hostnames and loopback are allowed.
        return in_array(strtolower($request->getHost()), ['127.0.0.1', 'localhost', ...self::HOSTS], true);
    }

    /**
     * Every value the form offers and the server accepts, with its label: general, one per published space (its
     * slug and title, in the collection's order), then event.
     *
     * @return array<string, string>
     */
    public static function types(): array
    {
        $rooms = Entry::query()->where('collection', 'spaces')->where('published', true)->orderBy('order')->get()
            ->mapWithKeys(fn ($space) => [$space->slug() => (string) $space->get('title')])
            ->all();

        return self::GENERAL + $rooms + self::EVENT;
    }

    /**
     * The option to preselect: the room named in ?room= when it is one of the types, else event or general.
     *
     * @param  array<string, string>  $types
     */
    public static function prefill(Request $request, array $types): string
    {
        $room = $request->query('room');
        if (is_string($room) && isset($types[$room]) && ! isset(self::GENERAL[$room]) && ! isset(self::EVENT[$room])) {
            return $room;
        }

        return (string) array_key_first($request->has('event') ? self::EVENT : self::GENERAL);
    }

    /** The business inbox, read from the PinkCrab details global so it is typed in one place. */
    public static function recipient(): ?string
    {
        return GlobalSet::findByHandle('pinkcrab_details')?->inDefaultSite()?->get('email') ?: null;
    }

    /** The enquiry page, from the pub details global's enquire_link, so the page can be renamed in one place. */
    public static function pageUrl(): ?string
    {
        $link = (string) GlobalSet::findByHandle('pub_details')?->inDefaultSite()?->get('enquire_link');

        return str_starts_with($link, 'entry::') ? Entry::find(substr($link, strlen('entry::')))?->url() : null;
    }
}
