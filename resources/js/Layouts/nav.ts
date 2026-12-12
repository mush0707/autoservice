import { IconBuildingWarehouse, IconClipboardList, IconHome, IconTool, IconUsers } from '@tabler/icons-vue'

/** The five sections of the sidebar (TR-699); each shows only to a person whose roles hold its route's permission
 *  (routes/web.php, config/permissions.php). The kit's page /ui has no item: it is reached by its address only (D-AS-2). */
export const NAV = [
  { to: '/admin', key: 'nav.home', icon: IconHome, permission: 'home.view', exact: true },
  // B-NAV-7 (AS-023): the requests waiting for «Ելք» in its badge; one who only answers them reaches «Ելք» itself
  { to: '/warehouse', key: 'nav.warehouse', icon: IconBuildingWarehouse, permission: 'warehouse.view', alt: { permission: 'warehouse.exit', to: '/warehouse/exit' }, badge: 'exitRequests' },
  { to: '/orders', key: 'nav.orders', icon: IconClipboardList, permission: 'orders.view' },
  { to: '/service', key: 'nav.service', icon: IconTool, permission: 'service.view' },
  { to: '/clients', key: 'nav.clients', icon: IconUsers, permission: 'clients.view' },
] as const

/** B-NAV-7: an item's count from the shared props (a number above 0), else nothing. */
export function navBadge(props: Record<string, unknown>, key: string | undefined): number | null {
  const n = key ? props[key] : null
  return typeof n === 'number' && n > 0 ? n : null
}

/** Is the page at `url` (Inertia's page.url, with its query) the item `to`? */
export function isActive(url: string, to: string, exact?: boolean) {
  const path = url.split(/[?#]/)[0] || '/'
  return exact ? path === to : path === to || path.startsWith(`${to}/`)
}
