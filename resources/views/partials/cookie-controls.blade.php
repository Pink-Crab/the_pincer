<div data-cookie-controls data-tracking-enabled="{{ $enabled ? 'true' : 'false' }}"
    data-gtm-id="{{ $analytics['gtm_id'] }}" data-clarity-id="{{ $analytics['clarity_id'] }}"
    data-umami-id="{{ $analytics['umami_id'] }}">
    <section class="cookie-banner" aria-labelledby="cookie-heading" data-cookie-banner hidden>
        <div>
            <h2 id="cookie-heading">Your privacy choices</h2>
            <p>We use essential storage to run this demo and cookie-free Umami statistics. With your permission, Google Analytics measures visits and Microsoft Clarity records how pages are used. <a href="/cookie-policy">Read our cookie policy</a>.</p>
        </div>
        <div class="cookie-actions">
            <button type="button" class="button" data-cookie-accept>Accept all optional</button>
            <button type="button" class="button" data-cookie-reject>Reject all optional</button>
            <button type="button" class="cookie-text-button" data-cookie-settings>Choose settings</button>
        </div>
    </section>
    <dialog class="cookie-dialog" aria-labelledby="cookie-settings-heading" data-cookie-dialog>
        <h2 id="cookie-settings-heading">Cookie settings</h2>
        <p>Essential storage keeps the site and enquiry form working. Cookie-free Umami statistics run on the public site. You choose whether these optional services run:</p>
        <form method="dialog" data-cookie-form>
            <label><input type="checkbox" name="analytics"> Google Analytics: understand visits and outbound clicks.</label>
            <label><input type="checkbox" name="recordings"> Microsoft Clarity: understand interactions through heatmaps and session recordings.</label>
            <p>You can change your mind at any time using Cookie settings in the footer. <a href="/cookie-policy">Cookie policy</a>.</p>
            <div class="cookie-actions">
                <button type="submit" class="button">Save my choices</button>
                <button type="button" class="button" data-cookie-reject>Reject all optional</button>
                <button type="button" class="cookie-text-button" data-cookie-close>Close without saving</button>
            </div>
        </form>
    </dialog>
</div>
