<script setup lang="ts">
import { onMounted, ref } from 'vue';

import { Link } from '@inertiajs/vue3';

import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';

import { ChevronRight } from 'lucide-vue-next';

const props = defineProps<{ items: NavItem[] }>();
const navItems = ref([...props.items]); // local reactive copy

const { isCurrentUrl } = useCurrentUrl();

// Toggle a parent group open/close
function toggleGroup(item: NavItem) {
  if (item.children) item.open = !item.open;
}

// Check if a child (or grandchild) is active
function isChildActive(item: NavItem): boolean {
  if (!item.children) return false;

  return item.children.some((child) => {
    let match = false;

    if (child.activeMatch instanceof RegExp) {
      match = child.activeMatch.test(window.location.pathname);
    } else if (typeof child.activeMatch === 'string') {
      match = child.activeMatch === window.location.pathname;
    } else {
      match = isCurrentUrl(child.href || '');
    }

    return match || isChildActive(child);
  });
}


// Auto-open parent groups if any child is active
onMounted(() => {
  navItems.value.forEach((item) => {
    if (isChildActive(item)) {
      item.open = true;
    }
  });
});

function getCurrentPath(): string {
  return window.location.pathname;
}
</script>

<template>
  <SidebarGroup class="px-2 py-0">
    <SidebarGroupLabel>Platform</SidebarGroupLabel>

    <SidebarMenu>
      <SidebarMenuItem v-for="item in navItems" :key="item.title">
        <!-- Parent button: just open/close, no navigation -->
        <SidebarMenuButton v-if="item.children" :tooltip="item.title" @click="toggleGroup(item)">
          <component :is="item.icon" />
          <span>{{ item.title }}</span>
          <span class="ml-auto inline-block transition-transform duration-300"
            :class="item.open ? 'rotate-90' : 'rotate-0'">
            <ChevronRight :size="18" />
          </span>
        </SidebarMenuButton>

        <!-- Leaf link: uses Inertia Link for SPA navigation -->
        <SidebarMenuButton v-else as-child :is-active="item.activeMatch instanceof RegExp
          ? item.activeMatch.test(getCurrentPath())
          : isCurrentUrl(item.href || '')" :tooltip="item.title">
          <Link :href="item.href || '#'" preserve-scroll preserve-state>
            <component :is="item.icon" />
            <span>{{ item.title }}</span>
          </Link>
        </SidebarMenuButton>

        <!-- Children -->
        <SidebarGroup v-if="item.children && item.open">
          <SidebarMenuItem v-for="child in item.children" :key="child.title">
            <SidebarMenuButton as-child :is-active="child.activeMatch instanceof RegExp
              ? child.activeMatch.test(getCurrentPath())
              : isCurrentUrl(child.href || '#')">
              <Link :href="child.href || '#'" preserve-scroll preserve-state>
                <span>{{ child.title }}</span>
              </Link>
            </SidebarMenuButton>
          </SidebarMenuItem>
        </SidebarGroup>
      </SidebarMenuItem>
    </SidebarMenu>
  </SidebarGroup>
</template>
