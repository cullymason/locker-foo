<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('orders', function (User $user) {
    return $user;
});

Broadcast::channel('orders.{orderId}', function (User $user, int $orderId) {
    return [
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
    ];
});
