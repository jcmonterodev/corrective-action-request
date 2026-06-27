import { computed, ref, watch } from 'vue';

import { useForm } from '@inertiajs/vue3';

export interface PermissionGroup {
  key: string;
  name: string;
}

export function useUserPermissionForm(userPermission: any) {
  const permissionGroups = ref<PermissionGroup[]>([
    { key: 'CarRequests', name: 'CAR Requests' },
    { key: 'MyActions', name: 'My Actions' },
    { key: 'ActivityLogs', name: 'Activity Logs' },
    { key: 'UserPermission', name: 'User Permission' },
    { key: 'User', name: 'User Management' },
  ]);

  const form = useForm({
    name: userPermission?.name ?? '',
    permissions: userPermission?.permissions ?? [],
    status: userPermission?.status ?? 'active',
  });

  const groupedPermissions = computed(() => {
    const result: Record<string, string[]> = {};
    form.permissions.forEach((p: string) => {
      const g = permissionGroups.value.find((x) => p.endsWith(x.key));
      if (!g) return;
      const action = p.replace(g.key, '');
      if (!result[g.name]) result[g.name] = [];
      result[g.name].push(action.charAt(0).toUpperCase() + action.slice(1));
    });
    return result;
  });

  const setPermissions = (p: string[]) => (form.permissions = p);

  type FormFields = 'name' | 'permissions' | 'status';

const rules: Record<FormFields, (value: any) => true | string> = {
  name: (v: string) => !!v || 'Permission Name is required.',
  permissions: (v: any[]) => v.length > 0 || 'Select at least one permission.',
  status: (v: string) => !!v || 'Status is required.', // optional
};

const validate = () => {
  (Object.keys(rules) as FormFields[]).forEach((key) => {
    const result = rules[key](form[key]);
    form.errors[key] = result === true ? undefined : result;
  });
  return !Object.values(form.errors).some(Boolean);
};


  watch(
  form,
  (newForm) => {
    Object.keys(newForm.errors).forEach((key) => {
      const value = newForm[key as FormFields]; // cast to valid field
      if (value && (!Array.isArray(value) || value.length > 0)) {
        (newForm.errors as Record<string, string | undefined>)[key] = undefined;
      }
    });
  },
  { deep: true }
);

  return { form, permissionGroups, groupedPermissions, setPermissions, validate };
}
