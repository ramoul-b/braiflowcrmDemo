<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<body>
    <p>{{ __('emails.portal.greeting') }}</p>
    <p>{{ __('emails.portal.line1') }}</p>
    <p><a href="{{ $link }}">{{ __('emails.portal.action') }}</a></p>
    <p>{{ __('emails.portal.line2') }}</p>
</body>
</html>
