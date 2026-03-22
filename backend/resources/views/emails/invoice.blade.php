@if(!empty($bodyText))
    <p>{!! nl2br(e($bodyText)) !!}</p>
@endif
<p>{{ __('emails.invoice.title', ['number' => $invoice->sequence_number]) }}</p>
