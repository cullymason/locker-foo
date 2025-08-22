<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderLockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;

class LockController extends Controller
{
    public function __construct(
        private OrderLockService $lockService
    ) {}

    public function store(Order $order): RedirectResponse
    {
        $this->lockService->lockOrder($order->id, auth()->user());

        return back();
    }

    public function destroy(Order $order): JsonResponse
    {
        $this->lockService->unlockOrder($order->id, auth()->user());

        return response()->json(['success' => true]);
    }
}
