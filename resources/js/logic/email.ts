/** An e-mail written whole («name@example.am»): a name, «@», a domain with a dot and at least two letters after it. */
export function isEmail(e: string): boolean {
  return /^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/.test(e.trim())
}
