<?php

// app/Http/Controllers/Admin/CommissionMemberController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommissionMember;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Who has joined the teacher commission scheme. Read only.
 */
class CommissionMemberController extends Controller
{
    public function index(): Response
    {
        $members = CommissionMember::query()
            ->orderByDesc('agreed_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (CommissionMember $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'email' => $m->email,
                'joining_as' => $m->joining_as === CommissionMember::SCHOOL ? "School: {$m->school_name}" : 'Teacher',
                'pupils' => CommissionMember::PUPILS_PER_YEAR[$m->pupils_per_year] ?? $m->pupils_per_year,
                'joined' => $m->agreed_at->timezone('Europe/London')->format('d M Y'),
                'rules' => "Version {$m->rules_version}",
                'source' => $m->source ?? 'Not known',
            ]);

        return Inertia::render('admin/CommissionMembers/Index', ['members' => $members]);
    }
}
