<x-mail::message>
# Hi {{ $member->firstName() }}, you're in

Thanks for joining{{ $member->school_name !== '' ? ' for '.$member->school_name : '' }}. You don't have to do anything else to earn commission.

**Digital exams:** use **120** as the referral code every time you book. 

**If a parent books:** ask them to use 120, then send me the pupil's name as soon as you can. I can't see who teaches the pupil, so without the name you won't earn the commission.

**Face-to-face in Liverpool or Wirral:** book as normal. If you're bringing 5 or more and would like a time slot just for them, please talk to me before anyone books.

Any exam booked from now on counts, as long as the exam itself is in {{ config('commission.year') }}. This is a trial year, and I hope to carry on if it goes well.

@if ($hasAccount)
**Your dashboard:** see your pupils' bookings, results and commission in one place.

<x-mail::button :url="$dashboardUrl">
Open your dashboard
</x-mail::button>
@else
**Your free dashboard:** see your pupils' bookings, results and commission in one place. You only need to choose a password.

<x-mail::button :url="$dashboardUrl">
Choose a password
</x-mail::button>

That button is just for you, so please don't forward this email.
@endif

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
