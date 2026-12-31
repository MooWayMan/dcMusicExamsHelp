{{-- resources/views/group-email/text.blade.php --}}
@foreach ($blocks as $block)
@switch($block['type'])
@case('heading')
{{ $block['text'] }}

@break
@case('text')
{{ $block['text'] }}

@break
@case('button')
{{ $block['text'] }}: {{ $block['url'] ?? '' }}

@break
@case('image')
@if (filled($block['alt'] ?? null))
[{{ $block['alt'] }}]{{ filled($block['url'] ?? null) ? ' '.$block['url'] : '' }}

@endif
@break
@case('columns')
@foreach ($block['items'] as $item)
{{ $item['title'] }}
{{ $item['text'] }}
@if (filled($item['url'] ?? null) && filled($item['label'] ?? null))
{{ $item['label'] }}: {{ $item['url'] }}
@endif

@endforeach
@break
@case('divider')
----------

@break
@endswitch
@endforeach
----------
{{ $why }}
Unsubscribe: {{ $unsubscribeUrl }}

Paul Sheridan, musicExams.help, centre 120
{{ config('group_emails.from.address') }}
