<?php

// app/Http/Controllers/CommissionSchemeController.php

namespace App\Http\Controllers;

use App\Models\CommissionMember;
use App\Services\CommissionScheme;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CommissionSchemeController extends Controller
{
    // Names go into an email sent to whatever address was typed, so nothing
    // that could become a link is accepted in one.
    private const NO_LINKS = 'not_regex:/[\[\]<>]|:\/\/|www\./i';

    public function __construct(private CommissionScheme $scheme) {}

    public function show(Request $request): Response
    {
        return Inertia::render('TeacherCommission', $this->scheme->pageProps($request->user()));
    }

    public function rules(): Response
    {
        return Inertia::render('CommissionRules', ['rules' => $this->scheme->rules()]);
    }

    public function join(Request $request): JsonResponse
    {
        // Honeypot: see dev-rules.md "Public forms".
        if (filled($request->input('website_url'))) {
            return response()->json(['success' => true, 'emailed' => true]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', self::NO_LINKS],
            'email' => ['required', 'email', 'max:255'],
            'joining_as' => ['required', Rule::in(CommissionMember::JOINING_AS)],
            'school_name' => ['nullable', 'required_if:joining_as,'.CommissionMember::SCHOOL, 'string', 'max:150', self::NO_LINKS],
            'pupils_per_year' => ['required', Rule::in(array_keys(CommissionMember::PUPILS_PER_YEAR))],
            'agreed' => ['accepted'],
            // The version they were shown, so nobody is recorded as agreeing
            // to rules that changed while the page was open.
            'rules_version' => ['required', 'integer', Rule::in([$this->scheme->rulesVersion()])],
            'marketing_consent' => ['required', 'boolean'],
            'source' => ['nullable', 'string', 'max:255'],
        ], [
            'name.not_regex' => 'Please enter just your name.',
            'school_name.required_if' => 'Please enter the school’s name.',
            'school_name.not_regex' => 'Please enter just the school’s name.',
            'marketing_consent.required' => 'Please choose yes or no to Trinity news.',
            'agreed.accepted' => 'Please tick the box to agree to the scheme rules.',
            'rules_version.in' => 'The scheme rules have been updated. Please refresh this page and read them again.',
        ]);

        $emailed = $this->scheme->join($data);
        $this->scheme->rememberJoined($data['name'], $data['email'], $data['joining_as']);

        return response()->json(['success' => true, 'emailed' => $emailed]);
    }
}
