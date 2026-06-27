// resources/js/composables/useCan.js
import { usePage } from '@inertiajs/vue3'

export function useCan() {
  const page = usePage()

  const permissions =
    (page.props.auth as { permissions?: string[] })?.permissions ?? []
    
  return (permission: string): boolean => {
    return permissions.includes(permission)
  }
}
