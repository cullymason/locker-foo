import type { NavItem } from '@/types';
import { LayoutGrid, ShoppingBagIcon } from 'lucide-vue-next';
import DashboardController from '@/actions/App/Http/Controllers/DashboardController';
import { index as ordersIndex } from '@/actions/App/Http/Controllers/OrderController';

export function useNavigation() {
    const getMainNavItems = (): NavItem[] => [
        {
            title: 'Dashboard',
            href: DashboardController(),
            icon: LayoutGrid,
        },
        {
            title: 'Orders',
            href: ordersIndex(),
            icon: ShoppingBagIcon,
        },
    ];

    return {
        getMainNavItems,
    };
}