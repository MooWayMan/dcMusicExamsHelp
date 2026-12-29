<x-mail::message>
# {{ $member->name }} has joined the commission scheme

- **Email:** {{ $member->email }}
- **Joining as:** {{ $member->school_name !== '' ? 'a school, '.$member->school_name : 'a teacher' }}
- **Exam pupils a year:** {{ $pupils }}
- **Came from:** {{ $member->source ?? 'not known' }}

<x-mail::button :url="route('admin.commission-members.index')">
See everyone who has joined
</x-mail::button>
</x-mail::message>
