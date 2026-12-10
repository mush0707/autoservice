import { IconBuildingWarehouse, IconClipboardList, IconHome, IconTool, IconUsers } from '@tabler/icons-vue'

/** The five sections of the sidebar (TR-699); each shows only to a person whose roles hold its route's permission
 *  (routes/web.php, config/permissions.php). */
export const NAV = [
  { to: '/', key: 'nav.home', icon: IconHome, permission: 'home.view', exact: true },
  { to: '/warehouse', key: 'nav.warehouse', icon: IconBuildingWarehouse, permission: 'warehouse.view' },
  { to: '/orders', key: 'nav.orders', icon: IconClipboardList, permission: 'orders.view' },
  { to: '/service', key: 'nav.service', icon: IconTool, permission: 'service.view' },
  { to: '/clients', key: 'nav.clients', icon: IconUsers, permission: 'clients.view' },
] as const

export const KIT = { to: '/ui', key: 'nav.kit', permission: 'ui.view' } as const

/** Is the page at `url` (Inertia's page.url, with its query) the item `to`? */
export function isActive(url: string, to: string, exact?: boolean) {
  const path = url.split(/[?#]/)[0] || '/'
  return exact ? path === to : path === to || path.startsWith(`${to}/`)
}
