<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, Order, LockStatus } from '@/types';
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import axios from 'axios';
import { onMounted, onUnmounted, ref } from 'vue';
import { store, destroy } from '@/actions/App/Http/Controllers/LockController';

interface Props {
    order: Order;
    lockStatus: LockStatus;
}

const { order, lockStatus: initialLockStatus } = defineProps<Props>();

const lockStatus = ref(initialLockStatus);

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Orders',
        href: '/orders',
    },
    {
        title: order.name,
        href: `/orders/${order.id}/edit`,
    },
];

const unlockOrder = () => {
    axios.delete(destroy(order).url)
};

const lockOrder = () => {
    axios.post(store(order).url)
}

onMounted(() => {
    // Only lock if we don't already have the lock
    if (!lockStatus.value?.isCurrentUser) {
        lockOrder()
    }
});

onUnmounted(() => {
    unlockOrder();
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head :title="`Edit Order: ${order.name}`" />
        <div class="px-4 py-6">
            <div v-if="lockStatus.locked && !lockStatus.isCurrentUser"
                 class="mb-4 p-4 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg border border-yellow-200 dark:border-yellow-700">
                <div class="flex items-center">
                    <span class="text-yellow-800 dark:text-yellow-200">
                        ⚠️ This order is currently being edited by {{ lockStatus.user?.name }}
                    </span>
                </div>
            </div>

            <Heading :title="`Order: ${order.name}`" description="Edit order details" />

            <div class="flex flex-col lg:flex-row lg:space-x-12">
                <div class="flex-1 md:max-w-2xl">
                    <section class="max-w-xl space-y-12"></section>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped></style>
