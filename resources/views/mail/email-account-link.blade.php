{{--
    Odkaz na dokončení účtu pro hlídání na e-mail (R202) — App\Mail\EmailAccountLinkMail.

    @author Roman Hlaváček
    @created 2026-12-16
--}}
<x-mail::message>
# {{ __('app.email_watch.account.heading') }}

{{ __('app.email_watch.account.intro') }}

<x-mail::button :url="$accountUrl">
{{ __('app.email_watch.account.button') }}
</x-mail::button>

{{ $expiry }}

{{ __('app.email_watch.account.ignore') }}
</x-mail::message>
