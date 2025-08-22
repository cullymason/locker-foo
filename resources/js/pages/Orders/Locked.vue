<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, Order, LockStatus } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { useEcho } from '@laravel/echo-vue';
import { ref, onMounted, onUnmounted } from 'vue';
import { formatDuration } from '@/lib/duration';

interface Props {
    order: Order;
}

const { order } = defineProps<Props>();

const page = usePage();
const currentUserId = page.props.auth.user?.id;

// Get lock status from session data (passed via redirect)
const lockStatus = ref<LockStatus | null>(null);

// Track if order is currently available for editing
const isAvailable = ref(false);

onMounted(() => {
    // In a real app, you might get this from the session or make an API call
    // For now, we'll check if there's session data
    const sessionData = window.history.state?.lockStatus;
    if (sessionData) {
        lockStatus.value = sessionData;
    }
});

// Listen for unlock events to show "Edit Now" button
const unlockedChannel = useEcho(
    'orders',
    'OrderUnlocked',
    (e) => {
        if (e.orderId === order.id) {
            isAvailable.value = true;
            lockStatus.value = { locked: false };
        }
    }
);

// Listen for lock events to hide "Edit Now" button if someone else locks it again
const lockedChannel = useEcho(
    'orders',
    'OrderLocked',
    (e) => {
        if (e.orderId === order.id && e.user.id !== currentUserId) {
            isAvailable.value = false;
            lockStatus.value = {
                locked: true,
                user: e.user,
                isCurrentUser: false,
                locked_at: e.locked_at,
            };
        }
    }
);

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Orders',
        href: '/orders',
    },
    {
        title: order.name,
        href: `/orders/${order.id}/edit`,
    },
    {
        title: 'Locked',
        href: '',
    },
];

// Live duration timer
const now = ref(Date.now());
let interval: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    // Update current time every second for live duration
    interval = setInterval(() => {
        now.value = Date.now();
    }, 1000);
});

onUnmounted(() => {
    if (interval) {
        clearInterval(interval);
    }
    
    if (lockedChannel && typeof lockedChannel.disconnect === 'function') {
        lockedChannel.disconnect();
    }
    
    if (unlockedChannel && typeof unlockedChannel.disconnect === 'function') {
        unlockedChannel.disconnect();
    }
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head :title="`${order.name} - Locked`" />
        <div class="px-4 py-6">
            <div class="max-w-2xl mx-auto">
                <div class="bg-yellow-50 dark:bg-yellow-900/20 rounded-lg border border-yellow-200 dark:border-yellow-700 p-6">
                    <div class="flex items-center mb-4">
                        <div class="flex-shrink-0">
                            <span class="text-4xl">🔒</span>
                        </div>
                        <div class="ml-4">
                            <Heading 
                                :title="`${order.name} is Currently Locked`" 
                                description="This order is being edited by another user"
                            />
                        </div>
                    </div>

                    <div v-if="lockStatus?.user" class="mb-6">
                        <div class="text-lg font-medium text-yellow-800 dark:text-yellow-200 mb-2">
                            Currently being edited by: <strong>{{ lockStatus.user.name }}</strong>
                        </div>
                        <div v-if="lockStatus.locked_at" class="text-sm text-yellow-700 dark:text-yellow-300">
                            Locked for: {{ formatDuration(lockStatus.locked_at, now) }}
                        </div>
                    </div>

                    <div class="space-y-4">
                        <p v-if="!isAvailable" class="text-yellow-800 dark:text-yellow-200">
                            The order you're trying to access is currently being edited by another user. 
                            You cannot make changes until they finish editing and release the lock.
                        </p>

                        <div v-if="isAvailable" class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-700 mb-4">
                            <div class="flex items-center mb-2">
                                <span class="text-2xl mr-2">✅</span>
                                <h3 class="text-lg font-medium text-green-800 dark:text-green-200">Order is now available!</h3>
                            </div>
                            <p class="text-green-700 dark:text-green-300 text-sm">
                                The order has been unlocked and is ready for editing.
                            </p>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-3">
                            <Link 
                                href="/orders" 
                                class="inline-flex items-center px-4 py-2 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition-colors"
                            >
                                ← Back to Orders
                            </Link>

                            <Link 
                                v-if="isAvailable"
                                :href="`/orders/${order.id}/edit`"
                                class="inline-flex items-center px-4 py-2 bg-green-600 text-white font-medium rounded-lg hover:bg-green-700 transition-colors animate-pulse"
                            >
                                ✏️ Edit Now!
                            </Link>
                            
                            <button 
                                v-else
                                @click="window.location.reload()" 
                                class="inline-flex items-center px-4 py-2 bg-gray-600 text-white font-medium rounded-lg hover:bg-gray-700 transition-colors"
                            >
                                🔄 Check Again
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-8 text-center">
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        Order created {{ new Date(order.created_at).toLocaleDateString() }}
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Optional: Add any custom styling for the locked page */
</style>