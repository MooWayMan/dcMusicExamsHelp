{{-- resources/views/group-email/html.blade.php --}}
{{-- Tables and inline styles only: Outlook and Gmail ignore the rest. --}}
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>{{ $subject }}</title>
<style>
@media only screen and (max-width: 600px) {
  .col { display: block !important; width: 100% !important; box-sizing: border-box; }
  .pad { padding-left: 20px !important; padding-right: 20px !important; }
}
</style>
</head>
<body style="margin:0;padding:0;background-color:{{ $colours['surface-soft'] }};">
@if ($previewText !== '')
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $previewText }}{!! str_repeat('&#847;&zwnj;&nbsp;', 60) !!}</div>
@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:{{ $colours['surface-soft'] }};">
<tr><td align="center" style="padding:20px 10px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background-color:{{ $colours['surface'] }};font-family:{!! $font !!};border:1px solid {{ $colours['border'] }};">
@if ($design['header'] !== 'none')
@php($tone = $tones[$design['header_tone']])
<tr><td class="pad" align="center" style="padding:22px 36px;background-color:{{ $tone['bg'] }};">
@if ($design['header'] === 'logo')
{{-- The lettering is for when pictures are blocked: the name shows in the logo's place. --}}
<a href="{{ url('/') }}" style="color:{{ $tone['text'] }};text-decoration:none;"><img src="{{ config('group_emails.logo') }}" alt="musicExams.help" height="56" style="display:inline-block;height:56px;width:auto;border:0;font-size:28px;line-height:56px;font-weight:bold;color:{{ $tone['text'] }};"></a>
@else
<a href="{{ url('/') }}" style="font-size:22px;font-weight:bold;color:{{ $tone['text'] }};text-decoration:none;">musicExams.help</a>
@endif
</td></tr>
@endif
@foreach ($blocks as $block)
@php($tone = $tones[$block['tone']])
@php($row = 'background-color:'.$tone['bg'].';color:'.$tone['text'].';')
@php($top = $block['starts'] ? 24 : 12)
@php($bottom = $block['ends'] ? 24 : 6)
@switch($block['type'])
@case('heading')
<tr><td class="pad" align="{{ $block['align'] }}" style="padding:{{ $top }}px 36px {{ $bottom }}px 36px;{{ $row }}font-size:{{ ['small' => 19, 'medium' => 25, 'large' => 32][$block['size']] }}px;line-height:1.25;font-weight:bold;">{{ $block['text'] }}</td></tr>
@break
@case('text')
<tr><td class="pad" align="{{ $block['align'] }}" style="padding:{{ $top }}px 36px {{ $block['ends'] ? 10 : 0 }}px 36px;{{ $row }}font-size:{{ ['small' => 14, 'medium' => 17, 'large' => 20][$block['size']] }}px;line-height:1.55;">{{ $markdown($block['text'], $tone['link']) }}</td></tr>
@break
@case('button')
@php($onColour = in_array($block['tone'], ['blue', 'dark'], true))
<tr><td class="pad" align="{{ $block['align'] }}" style="padding:{{ $top }}px 36px {{ $block['ends'] ? 28 : 18 }}px 36px;{{ $row }}">
<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
<td align="center" bgcolor="{{ $onColour ? $colours['surface'] : $colours[$design['button_colour']] }}" style="border-radius:{{ $radius }}px;background-color:{{ $onColour ? $colours['surface'] : $colours[$design['button_colour']] }};">
<a href="{{ $block['url'] ?? '' }}" style="display:inline-block;padding:{{ ['small' => '9px 18px', 'medium' => '13px 26px', 'large' => '16px 34px'][$block['size']] }};font-size:{{ ['small' => 15, 'medium' => 17, 'large' => 20][$block['size']] }}px;font-weight:bold;color:{{ $onColour ? $colours['text'] : $colours['text-inverse'] }};text-decoration:none;">{{ $block['text'] }}</a>
</td></tr></table>
</td></tr>
@break
@case('image')
@php($width = ['small' => 200, 'medium' => 360, 'large' => 528][$block['size']])
@if (filled($block['image'] ?? null))
<tr><td class="pad" align="{{ $block['align'] }}" style="padding:{{ $top }}px 36px {{ $bottom }}px 36px;{{ $row }}">
@if (filled($block['url'] ?? null))<a href="{{ $block['url'] }}">@endif
<img src="{{ $block['image'] }}" alt="{{ $block['alt'] ?? '' }}" width="{{ $width }}" style="display:inline-block;width:100%;max-width:{{ $width }}px;height:auto;border:0;">
@if (filled($block['url'] ?? null))</a>@endif
</td></tr>
@endif
@break
@case('columns')
<tr><td class="pad" style="padding:{{ $top - 10 }}px 26px {{ $bottom }}px 26px;{{ $row }}">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
@foreach ($block['items'] as $item)
<td class="col" align="{{ $block['align'] }}" valign="top" width="{{ intdiv(100, max(1, count($block['items']))) }}%" style="padding:10px;color:{{ $tone['text'] }};font-size:15px;line-height:1.5;">
@if (filled($item['image'] ?? null))<img src="{{ $item['image'] }}" alt="{{ $item['alt'] ?? '' }}" width="240" style="display:inline-block;width:100%;max-width:240px;height:auto;border:0;padding-bottom:10px;"><br>@endif
@if ($item['title'] !== '')<div style="font-size:18px;font-weight:bold;padding-bottom:6px;">{{ $item['title'] }}</div>@endif
{{ $markdown($item['text'], $tone['link']) }}
@if (filled($item['url'] ?? null) && filled($item['label'] ?? null))<a href="{{ $item['url'] }}" style="font-weight:bold;color:{{ $tone['link'] }};text-decoration:underline;">{{ $item['label'] }}</a>@endif
</td>
@endforeach
</tr></table>
</td></tr>
@break
@case('divider')
<tr><td class="pad" style="padding:14px 36px;{{ $row }}"><div style="border-top:1px solid {{ $tone['line'] }};font-size:0;line-height:0;">&nbsp;</div></td></tr>
@break
@case('space')
@php($height = ['small' => 12, 'medium' => 28, 'large' => 52][$block['size']])
<tr><td height="{{ $height }}" style="height:{{ $height }}px;font-size:0;line-height:0;{{ $row }}">&nbsp;</td></tr>
@break
@endswitch
@endforeach
<tr><td class="pad" align="center" style="padding:24px 36px;background-color:{{ $colours['surface-soft'] }};border-top:1px solid {{ $colours['border'] }};color:{{ $colours['text-soft'] }};font-size:13px;line-height:1.6;">
{{ $why }}<br>
<a href="{{ $unsubscribeUrl }}" style="color:{{ $colours['text-soft'] }};font-weight:bold;text-decoration:underline;">Unsubscribe</a><br><br>
Paul Sheridan, musicExams.help, centre 120<br>
<a href="mailto:{{ config('group_emails.from.address') }}" style="color:{{ $colours['text-soft'] }};">{{ config('group_emails.from.address') }}</a> &nbsp;|&nbsp; <a href="{{ route('privacy') }}" style="color:{{ $colours['text-soft'] }};">Privacy</a>
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
