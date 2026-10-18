<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    LayoutGrid,
    Users,
    Dumbbell,
    UserCheck,
    Receipt,
} from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const page = usePage();
const user = computed(() => page.props.auth.user);

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Check-In',
        href: '/check-in',
        icon: UserCheck,
    },
    {
        title: 'Pelanggan',
        href: '/customers',
        icon: Users,
    },
    {
        title: 'Riwayat Pembelian',
        href: '/purchase-history',
        icon: Receipt,
    },
    {
        title: 'Paket & Produk',
        href: '/products',
        icon: Dumbbell,
    },
];

const filteredNavItems = computed(() => {
    const role = user.value?.role || 'staff';

    if (role === 'admin') {
        return mainNavItems;
    }

    // Staff can only see Check-In, Pelanggan, and Riwayat Pembelian
    return mainNavItems.filter(
        (item) =>
            item.title === 'Check-In' ||
            item.title === 'Pelanggan' ||
            item.title === 'Riwayat Pembelian',
    );
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="filteredNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
