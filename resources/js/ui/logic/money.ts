/** Money in dram: «12 500 ֏», a thin no-break space between thousands, no decimals unless given. */
export function formatMoney(amount: number | string | null | undefined, decimals = 0): string {
  if (amount === null || amount === undefined || amount === '') return ''
  const n = typeof amount === 'string' ? Number(amount) : amount
  if (!Number.isFinite(n)) return ''
  const sign = n < 0 ? '−' : ''
  const [int, frac] = Math.abs(n).toFixed(decimals).split('.')
  const grouped = int!.replace(/\B(?=(\d{3})+(?!\d))/g, ' ')
  return `${sign}${grouped}${frac ? ',' + frac : ''} ֏`
}
