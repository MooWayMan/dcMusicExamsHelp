<x-mail::message>
# Hi {{ $member->firstName() }}, you're in

Thanks for joining{{ $member->school_name !== '' ? ' for '.$member->school_name : '' }}. There's nothing else to set up.

**Digital exams:** use **120** as the referral code every time you book. If a parent is booking, ask them to use it, then send me the pupil's name as soon as you can.

**Face-to-face in Liverpool or Wirral:** book as normal. If you're bringing 10 or more, please talk to me before anyone books.

Any exam booked from now on counts, as long as the exam itself is in {{ config('commission.year') }}. This is a trial year, and I hope to carry on if it goes well.

If you have a question, just reply to this email and I'll answer it myself.

Paul Sheridan<br>
musicExams.help, centre 120

---

## The rules you agreed to (version {{ $rules['version'] }})

@foreach ($rules['sections'] as $section)
### {{ $section['title'] }}

@foreach ($section['blocks'] as $block)
@isset($block['list'])
@foreach ($block['list'] as $line)
- {{ $line }}
@endforeach

@else
@isset($block['lead'])
**{{ $block['lead'] }}** {{ $block['text'] }}
@else
{{ $block['text'] }}
@endisset

@endisset
@endforeach
@endforeach
</x-mail::message>
