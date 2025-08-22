<?php

namespace App\Services;

use App\Events\OrderLocked;
use App\Events\OrderUnlocked;
use App\Models\User;
use Illuminate\Support\Facades\Redis;

class OrderLockService
{
    private const LOCK_TTL = 600; // 10 minutes
    private const LOCK_KEY_PREFIX = 'order_lock:';

    public function lockOrder(int $orderId, User $user): bool
    {
        $key = $this->getLockKey($orderId);
        $currentLock = $this->getLock($orderId);

        if ($currentLock && $currentLock['user_id'] !== $user->id) {
            return false;
        }

        $lockData = [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'locked_at' => now()->toISOString(),
        ];

        try {
            Redis::setex($key, self::LOCK_TTL, json_encode($lockData));
            OrderLocked::dispatch($orderId, $user, $lockData['locked_at']);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function unlockOrder(int $orderId, User $user): bool
    {
        $key = $this->getLockKey($orderId);
        $currentLock = $this->getLock($orderId);

        if (!$currentLock || $currentLock['user_id'] !== $user->id) {
            return false;
        }

        try {
            Redis::del($key);
            OrderUnlocked::dispatch($orderId, $user);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getLock(int $orderId): ?array
    {
        $key = $this->getLockKey($orderId);
        $lockData = Redis::get(self::LOCK_KEY_PREFIX . $orderId);

        if (!$lockData) {
            return null;
        }

        $decoded = json_decode($lockData, true);

        return is_array($decoded) ? $decoded : null;
    }

    public function isLocked(int $orderId): bool
    {
        return $this->getLock($orderId) !== null;
    }

    public function canAccess(int $orderId, User $user): bool
    {
        $lock = $this->getLock($orderId);

        return !$lock || $lock['user_id'] === $user->id;
    }

    public function getLockStatus(int $orderId, User $user): array
    {
        $lock = $this->getLock($orderId);

        if (!$lock) {
            return ['locked' => false];
        }

        return [
            'locked' => true,
            'user' => [
                'id' => $lock['user_id'],
                'name' => $lock['user_name'],
            ],
            'isCurrentUser' => $lock['user_id'] === $user->id,
            'locked_at' => $lock['locked_at'],
        ];
    }

    private function getLockKey(int $orderId): string
    {
        return self::LOCK_KEY_PREFIX . $orderId;
    }
}
