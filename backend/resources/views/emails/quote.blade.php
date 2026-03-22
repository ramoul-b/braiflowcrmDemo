@if(!empty($bodyText))
    <p>{!! nl2br(e($bodyText)) !!}</p>
@endif
<p>{{ __('emails.quote.title', ['number' => $quote->number ?: $quote->id]) }}</p>
