/** The header's «Հեռացնել փորձնական տվյալները» (AS-026, D-AS-53): its logic, apart from the component for Vitest. */

/** The demo's kinds in the order the confirm lists them (DemoDataService::KINDS). */
export const DEMO_KINDS = ['suppliers', 'orders', 'invoices', 'clients', 'cars', 'work_orders', 'sales', 'sale_returns', 'write_offs'] as const
export type DemoKind = (typeof DEMO_KINDS)[number]
export type DemoRows = Partial<Record<DemoKind, number>>

/** B-DEMO-6: the button is drawn only while the shared `demoRows` holds a count above 0 (the server sends null to one
 *  without `system.demo.purge` and once nothing is left). */
export function demoShown(rows: DemoRows | null | undefined): rows is DemoRows {
  return !!rows && DEMO_KINDS.some((k) => (rows[k] ?? 0) > 0)
}

/** The confirm's lines, one per kind above 0, in the server's order: «8 պատվեր». */
export function demoLines(rows: DemoRows, word: (kind: DemoKind, n: number) => string): string[] {
  return DEMO_KINDS.filter((k) => (rows[k] ?? 0) > 0).map((k) => word(k, rows[k]!))
}
