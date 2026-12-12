/** The props Laravel shares with every page (app/Http/Middleware/HandleInertiaRequests.php). */
export interface Person {
  id: number
  name: string
  email: string
  roles: { key: string; name_hy: string }[]
  permissions: string[]
}

export interface SharedProps {
  auth: { user: Person | null }
  locale: 'hy' | 'en'
  /** B-EXIT-2: the requests waiting for «Ելք» — null to one who cannot answer them (the nav's badge, the «Ելք» tab). */
  exitRequests?: number | null
  /** B-DEMO-6: the demo's counts per kind — null to one without `system.demo.purge` and once nothing is left. */
  demoRows?: Partial<Record<string, number>> | null
  [key: string]: unknown
}

declare module '@inertiajs/core' {
  export interface InertiaConfig {
    sharedPageProps: SharedProps
    errorValueType: string
  }
}
