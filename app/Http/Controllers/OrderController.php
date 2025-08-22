<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Models\Order;
use App\Services\OrderLockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        private OrderLockService $lockService
    ) {}

    public function index(): Response
    {
        $currentUser = auth()->user();
        
        $orders = Order::all()->map(function ($order) use ($currentUser) {
            return [
                ...$order->toArray(),
                'lockStatus' => $this->lockService->getLockStatus($order->id, $currentUser),
            ];
        });

        return Inertia::render('Orders/Index', ['orders' => $orders]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreOrderRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order): Response
    {
        return Inertia::render('Orders/Show', [
            'order' => $order
        ]);
    }

    public function edit(Order $order): Response
    {
        $user = auth()->user();
        
        // Middleware already checked access, so we can proceed directly
        $this->lockService->lockOrder($order->id, $user);

        return Inertia::render('Orders/Edit', [
            'order' => $order,
            'lockStatus' => $this->lockService->getLockStatus($order->id, $user),
        ]);
    }

    public function locked(Order $order): Response
    {
        $lockStatus = session('lockStatus', $this->lockService->getLockStatus($order->id, auth()->user()));
        
        return Inertia::render('Orders/Locked', [
            'order' => $order,
            'lockStatus' => $lockStatus,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateOrderRequest $request, Order $order): RedirectResponse
    {
        $order->update($request->validated());

        return redirect()->route('orders.edit', $order)->with('success', 'Order updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order): RedirectResponse
    {
        $order->delete();

        return redirect()->route('orders.index')->with('success', 'Order deleted successfully.');
    }

}
