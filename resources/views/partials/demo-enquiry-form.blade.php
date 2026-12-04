<div class="enquiry__form-wrap">
    @if (session('enquiry_sent'))
        <p class="enquiry__success" role="status">Local demo enquiry submitted. Reference {{ session('enquiry_sent') }}. This does not make a booking.</p>
    @endif
    <h2>Send a demo enquiry</h2>
    <p>This form is for a fictional PinkCrab demonstration. No pub booking can be made.</p>
    @if ($errors->any())
        <div class="enquiry__errors" role="alert">
            <p>Please check the fields below.</p>
            @if ($errors->has('form')) <p>{{ $errors->first('form') }}</p> @endif
            @if ($errors->has('turnstile')) <p>{{ $errors->first('turnstile') }}</p> @endif
        </div>
    @endif
    <form class="enquiry-form" method="post" action="{{ route('pincer.demo-enquiry') }}">
        @csrf
        <input type="hidden" name="_enquiry_nonce" value="{{ $nonce }}">
        <div class="enquiry-form__honeypot" aria-hidden="true">
            <label for="enquiry-website">Leave this blank</label>
            <input id="enquiry-website" type="text" name="website" tabindex="-1" autocomplete="off">
        </div>
        <x-enquiry-field name="enquiry_type" id="enquiry-type" label="What is your enquiry about?" kind="select" required
            :options="$types"
            :value="old('enquiry_type', $prefill)" />
        <x-enquiry-field name="name" id="enquiry-name" label="Your name" required
            autocomplete="name" :maxlength="100" :value="old('name')" />
        <x-enquiry-field name="email" id="enquiry-email" label="Email address" kind="email" required
            autocomplete="email" :maxlength="254" :value="old('email')" />
        <x-enquiry-field name="preferred_date" id="enquiry-date" label="Preferred date" kind="date"
            :min="now()->toDateString()" :value="old('preferred_date')" />
        <x-enquiry-field name="message" id="enquiry-message" label="Your message" kind="textarea" required
            :minlength="10" :maxlength="2000" :value="old('message')" />
        <div class="enquiry-form__turnstile">
            <div id="enquiry-turnstile" data-sitekey="{{ $siteKey }}"></div>
            <p id="enquiry-turnstile-status" role="status" aria-live="polite">Complete the security check before sending.</p>
        </div>
        <p class="enquiry-form__disclaimer">This local demo test is addressed to PinkCrab, not a pub.</p>
        <button class="button" type="submit">Send demo enquiry</button>
    </form>
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (() => {
            const widget = document.getElementById('enquiry-turnstile');
            const status = document.getElementById('enquiry-turnstile-status');
            let widgetId;

            const showStatus = (message) => {
                if (status) status.textContent = message;
            };

            window.pincerTurnstileLoaded = () => {
                if (!widget || !window.turnstile) {
                    showStatus('The security check could not load. Please reload the page and try again.');
                    return;
                }

                widgetId = window.turnstile.render(widget, {
                    sitekey: widget.dataset.sitekey,
                    action: 'pincer_enquiry',
                    callback: () => showStatus('Security check complete.'),
                    'expired-callback': () => {
                        showStatus('The security check expired. Please complete it again.');
                        if (widgetId !== undefined) window.turnstile.reset(widgetId);
                    },
                    'error-callback': () => {
                        showStatus('The security check could not be completed. Please retry it.');
                        if (widgetId !== undefined) window.turnstile.reset(widgetId);
                    },
                    'timeout-callback': () => {
                        showStatus('The security check timed out. Please complete it again.');
                        if (widgetId !== undefined) window.turnstile.reset(widgetId);
                    },
                });
            };
        })();
    </script>
    <script async defer src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&amp;onload=pincerTurnstileLoaded"></script>
</div>
