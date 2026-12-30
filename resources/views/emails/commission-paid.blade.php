<x-mail::message>
# Hi {{ $firstName }}, you've been paid

I've sent you **{{ $total }}** commission by bank transfer, dated {{ $payment->paid_on->format('j F Y') }}. Thank you for booking through centre 120.

<x-mail::table>
| Pupil | Exam | Date | Commission |
|:------|:-----|:-----|-----------:|
@foreach ($lines as $line)
| {{ $line['pupil'] }} | {{ $line['exam'] }} | {{ $line['date'] }} | {{ $line['amount'] }} |
@endforeach
| **Total** | | | **{{ $total }}** |
</x-mail::table>

@if ($tookBack)
An amount with a minus sign is commission I'd already paid on an exam that no longer counts, for example because the fee was refunded.

@endif
If anything looks wrong, reply to this email within three months and I'll check it.

Paul Sheridan<br>
musicExams.help, centre 120
</x-mail::message>
