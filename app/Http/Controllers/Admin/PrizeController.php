<?php

// app/Http/Controllers/Admin/PrizeController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrizeWorkflow;
use App\Services\AwardWinners;
use App\Services\PrizeLedger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PrizeController extends Controller
{
    public function index(PrizeLedger $ledger): Response
    {
        return Inertia::render('admin/Prizes/Index', [
            'prizes' => $ledger->rows()->all(),
        ]);
    }

    public function winners(AwardWinners $winners): Response
    {
        return Inertia::render('admin/AwardWinners/Index', [
            'table' => $winners->table(),
        ]);
    }

    /**
     * Save what one winner asked for (the Choice box on the Prizes page).
     */
    public function choice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            ...PrizeWorkflow::winnerRules(),
            'prize_choice' => 'nullable|string|max:'.PrizeWorkflow::CHOICE_MAX,
        ]);

        $record = PrizeWorkflow::forWinner(
            (int) $validated['quarter'],
            (int) $validated['year'],
            $validated['award_key'],
            $validated['winner_full_name'],
        );

        $record->setChoice($validated['prize_choice'] ?? null);
        $record->updated_by = $request->user()->id;
        $record->save();

        return response()->json(['prize_choice' => $record->prize_choice]);
    }
}
