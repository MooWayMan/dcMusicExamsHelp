<?php

// app/Http/Controllers/Admin/TrinityStaffController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TrinityStaff;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Who does what at Trinity. Kept up to date by hand, on the page itself. */
class TrinityStaffController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/TrinityTeam/Index', [
            'statuses' => collect(TrinityStaff::STATUSES)
                ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
                ->values(),
            'people' => TrinityStaff::query()->orderBy('name')->orderBy('id')->get()->map(fn (TrinityStaff $person) => [
                ...$person->only(['id', 'name', 'job_title', 'ask_about', 'email', 'phone', 'status', 'notes', 'reports_to_id']),
                'last_heard' => $person->last_heard_on?->format('j M Y'),
                'last_heard_on' => $person->last_heard_on?->toDateString(),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $person = TrinityStaff::create($this->details($request));

        return back()->with('success', "{$person->name} has been added.");
    }

    public function update(Request $request, TrinityStaff $trinityStaff): RedirectResponse
    {
        $trinityStaff->update($this->details($request, $trinityStaff));

        return back()->with('success', "{$trinityStaff->name} has been updated.");
    }

    public function destroy(TrinityStaff $trinityStaff): RedirectResponse
    {
        $trinityStaff->delete();

        return back()->with('success', "{$trinityStaff->name} has been removed.");
    }

    private function details(Request $request, ?TrinityStaff $person = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'job_title' => ['nullable', 'string', 'max:150'],
            'ask_about' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(array_keys(TrinityStaff::STATUSES))],
            'last_heard_on' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reports_to_id' => [
                'nullable',
                'integer',
                'exists:trinity_staff,id',
                function (string $attribute, mixed $value, Closure $fail) use ($person) {
                    if ($person !== null && ((int) $value === $person->id || $person->isAbove(TrinityStaff::find($value)))) {
                        $fail('They can’t report to themselves or to someone under them.');
                    }
                },
            ],
        ]);
    }
}
