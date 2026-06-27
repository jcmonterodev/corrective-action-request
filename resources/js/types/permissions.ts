import { usePage } from '@inertiajs/vue3';

import type { User } from './auth';

interface PageProps {
  name: string;
  sidebarOpen: boolean;
  auth: {
    user: User; // replace with your User type if defined
    permissions: string[];
  };
  [key: string]: any; 
}

export function usePermissions() {
  const { props } = usePage<PageProps>();
  const currentUserPermissions = props.auth.permissions;

  function canView(permission?: string): boolean {
      if (!permission) return true; // no permission means allow
      return currentUserPermissions.includes(permission);
  }
  return { canView };
}

export interface UserPermission {
    id: number;
    name: string;
    permissions: string[];
    status: 'active' | 'inactive';
}