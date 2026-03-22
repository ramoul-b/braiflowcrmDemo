@component('mail::message')
@isset($greeting)
# {{ $greeting }}
@else
@if($level === 'error')
# {{ __('Whoops!') }}
@else
# {{ __('Hello!') }}
@endif
@endisset

@foreach ($introLines as $line)
{{ $line }}

@endforeach

@isset($actionText)
@component('mail::button', ['url' => $actionUrl, 'color' => $level === 'error' ? 'error' : 'primary'])
{{ $actionText }}
@endcomponent
@endisset

@foreach ($outroLines as $line)
{{ $line }}

@endforeach

{{ __('Regards,') }}  
{{ config('mail.from.name', 'Brainflow') }}
@endcomponent
