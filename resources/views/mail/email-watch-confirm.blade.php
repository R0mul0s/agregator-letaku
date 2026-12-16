{{--
    Potvrzení hlídání na e-mail (R202) — App\Mail\EmailWatchConfirmMail.

    @author Roman Hlaváček
    @created 2026-12-16
--}}
<x-mail::message>
# {{ __('app.email_watch.confirm.heading', ['name' => $productName]) }}

{{ __('app.email_watch.confirm.intro', ['name' => $productName, 'frequency' => $frequencyText]) }}

<x-mail::button :url="$confirmUrl">
{{ __('app.email_watch.confirm.button') }}
</x-mail::button>

{{ $expiry }}

{{ __('app.email_watch.confirm.ignore') }}
</x-mail::message>
