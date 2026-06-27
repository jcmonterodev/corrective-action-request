<script setup lang="ts">
import { computed } from 'vue';

import { Link } from '@inertiajs/vue3';

import NavFooter from '@/components/NavFooter.vue';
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
import activityLogs from '@/routes/activity-logs';
import carRequests from '@/routes/car-requests';
import myActions from '@/routes/my-actions';
import userPermissions from '@/routes/user-permissions';
import users from '@/routes/users';
import { type NavItem } from '@/types';
import { usePermissions } from '@/types/permissions';

import AppLogo from './AppLogo.vue';

import { ClipboardList, Cog, FileText, House, LayoutGrid } from 'lucide-vue-next';

const { canView } = usePermissions();
const mainNavItems: NavItem[] = [
  {
    title: 'Dashboard',
    href: dashboard(),
    icon: House,
  },
  {
    title: 'CAR Requests',
    href: carRequests.index(),
    icon: FileText,
    activeMatch: /\/car-requests/,
    permission: 'viewCarRequests'
  },
  {
    title: 'My Actions',
    href: myActions.index(),
    icon: ClipboardList,
    activeMatch: /\/my-actions/,
    permission: 'viewMyActions'
  },
  {
    title: 'Configuration',
    open: false,
    icon: Cog,
    children: [
      {
        title: 'User Permissions',
        href: userPermissions.index(),
        icon: LayoutGrid,
        activeMatch: /\/user-permissions/,
        permission: 'viewUserPermission'
      },
      {
        title: 'Activity Logs',
        href: activityLogs.index(),
        icon: LayoutGrid,
        activeMatch: /\/activity-logs/,
        permission: 'viewActivityLogs'
      },
      {
        title: 'Users',
        href: users.index(),
        icon: LayoutGrid,
        activeMatch: /\/users/,
        permission: 'viewUser',
      },
    ],
  },
];


const navItems = computed(() => {
  function filterItems(items: NavItem[]): NavItem[] {
    return items
      .map(item => {
        if (item.children) {
          const children = filterItems(item.children);
          if (!children.length) return null;
          return { ...item, children };
        }

        if (item.permission && !canView(item.permission)) {
          return null;
        }

        return item;
      })
      .filter(Boolean) as NavItem[];
  }

  return filterItems(mainNavItems);
});


/* const footerNavItems: NavItem[] = [
  {
    title: 'Github Repo',
    href: 'https://github.com/laravel/vue-starter-kit',
    icon: Folder,
  },
  {
    title: 'Documentation',
    href: 'https://laravel.com/docs/starter-kits#vue',
    icon: BookOpen,
  },
]; */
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
      <NavMain :items="navItems" />
    </SidebarContent>

    <SidebarFooter>
      <!-- <NavFooter :items="footerNavItems" /> -->
      <NavUser />
    </SidebarFooter>
  </Sidebar>
  <slot />
</template>
