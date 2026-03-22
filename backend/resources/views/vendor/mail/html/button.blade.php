@props([
    'url',
    'color' => 'primary',
    'align' => 'center',
])

@php
    $palette = [
        'primary' => ['bg' => '#0f172a', 'border' => '#0f172a', 'text' => '#ffffff'],
        'success' => ['bg' => '#047857', 'border' => '#047857', 'text' => '#ffffff'],
        'error' => ['bg' => '#b91c1c', 'border' => '#b91c1c', 'text' => '#ffffff'],
    ][$color] ?? ['bg' => '#0f172a', 'border' => '#0f172a', 'text' => '#ffffff'];
@endphp

<table class="action" align="{{ $align }}" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="{{ $align }}">
<table width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="{{ $align }}">
<table border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td>
<a href="{{ $url }}"
    class="button button-{{ $color }}"
    target="_blank"
    rel="noopener"
    style="display:inline-block; text-decoration:none; border-radius:4px; border:1px solid {{ $palette['border'] }}; background-color: {{ $palette['bg'] }}; color: {{ $palette['text'] }}; padding:8px 18px; font-weight:600;">
    {{ $slot }}
</a>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>
</table>

