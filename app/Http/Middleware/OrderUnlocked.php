<?php

namespace App\Http\Middleware;

use App\Models\Order;
use App\Services\OrderLockService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OrderUnlocked
{
    public function __construct(
        private OrderLockService $lockService
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $order = $request->route('order');
        $user = auth()->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($order instanceof Order && !$this->lockService->canAccess($order->id, $user)) {
            $lockStatus = $this->lockService->getLockStatus($order->id, $user);
            
            return redirect()
                ->route('orders.locked', $order)
                ->with('lockStatus', $lockStatus);
        }

        return $next($request);
    }
}
