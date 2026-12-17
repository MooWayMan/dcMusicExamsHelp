<?php

// app/Http/Controllers/Admin/MyTrinityBookersController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MyTrinityBookers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * The "Fill bookers from MyTrinity" panel on an order page: preview what a
 * paste of the MyTrinity session tables would fill in, then apply it. The
 * rules live in App\Services\MyTrinityBookers.
 */
class MyTrinityBookersController extends Controller
{
    public function preview(Request $request, Order $order, MyTrinityBookers $bookers): JsonResponse
    {
        $text = $request->validate(['text' => 'required|string|max:200000'])['text'];

        try {
            return response()->json($bookers->plan($order, $text));
        } catch (InvalidArgumentException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function apply(Request $request, Order $order, MyTrinityBookers $bookers): JsonResponse
    {
        $text = $request->validate(['text' => 'required|string|max:200000'])['text'];

        try {
            return response()->json($bookers->apply($order, $text));
        } catch (InvalidArgumentException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }
}
