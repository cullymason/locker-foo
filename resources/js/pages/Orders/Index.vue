<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, Order } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { edit } from '@/actions/App/Http/Controllers/OrderController';
import { useEcho } from '@laravel/echo-vue';
import { ref, onMounted, onUnmounted } from 'vue';
import { formatDuration } from '@/lib/duration';
const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Orders',
        href: '/Orders',
    },
];

interface Props {
    orders: Order[];
}

const { orders: initialOrders } = defineProps<Props>();

const orders = ref(initialOrders);
const page = usePage();
const currentUserId = page.props.auth.user?.id;

const lockedChannel = useEcho(
    'orders',
    'OrderLocked',
    (e)=> {
        const order = orders.value.find(o => o.id === e.orderId);
        if (order) {
            order.lockStatus = {
                locked: true,
                user: e.user,
                isCurrentUser: e.user.id === currentUserId,
                locked_at: e.locked_at,
            };
        }
    });

const unlockedChannel = useEcho(
    'orders',
    'OrderUnlocked',
    (e)=> {
        const order = orders.value.find(o => o.id === e.orderId);
        if (order) {
            order.lockStatus = {
                locked: false,
                user: e.user,
                isCurrentUser: e.user.id === currentUserId,
            };
        }
    });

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
        <Head title="Orders" />
        <div class="px-4 py-6">
            <Heading title="Orders" description="Manage your orders" />

            <div class="flex flex-col lg:flex-row lg:space-x-12">
                <div class="flex-1 md:max-w-2xl">
                    <section class="max-w-xl space-y-12">
                        <ul class="space-y-4">
                            <li v-for="order in orders" :key="order.id" class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
                                <div class="flex items-center justify-between">
                                    <Link 
                                        v-if="!order.lockStatus?.locked || order.lockStatus.isCurrentUser"
                                        :href="edit.url(order.id)" 
                                        class="font-medium text-blue-600 underline hover:text-blue-800"
                                    >
                                        {{ order.name }}
                                    </Link>
                                    <span 
                                        v-else
                                        class="font-medium text-gray-500 cursor-not-allowed"
                                    >
                                        {{ order.name }}
                                    </span>

                                    <div v-if="order.lockStatus?.locked" class="flex items-center gap-2">
                                        <span
                                            class="text-sm"
                                            :class="{
                                                'text-orange-600 dark:text-orange-400': order.lockStatus.isCurrentUser,
                                                'text-red-600 dark:text-red-400': !order.lockStatus.isCurrentUser,
                                            }"
                                        >
                                            🔒 Editing: {{ order.lockStatus.isCurrentUser ? 'You' : order.lockStatus.user?.name }}
                                            <span v-if="order.lockStatus.locked_at" class="block text-xs opacity-75">
                                                Locked for {{ formatDuration(order.lockStatus.locked_at, now) }}
                                            </span>
                                        </span>
                                    </div>
                                    <div v-else class="flex items-center gap-2">
                                        <span class="text-sm text-green-600 dark:text-green-400"> ✅ Available </span>
                                    </div>
                                </div>

                                <div class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                    Created {{ new Date(order.created_at).toLocaleDateString() }}
                                </div>
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped></style>
