/** StockState: in stock · low · none — always with words, never colour alone. */
export type StockLevel = 'in' | 'low' | 'none'

export function stockLevel(qty: number, min = 0): StockLevel {
  if (!(qty > 0)) return 'none'
  if (min > 0 && qty <= min) return 'low'
  return 'in'
}
