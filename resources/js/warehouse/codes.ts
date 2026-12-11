/**
 * A part's main code (D-AS-10, K1; B-CODE-*): how a code is compared (letters and digits only, any case — the server's
 * `Text::code`), why the code window's «Պահպանել» is off, whether a typed text looks like a code (the entry's new part —
 * B-STOCK-20 as amended), and the part that holds a refused code (B-PARTFORM-6, B-CODE-4). Pure but for `findHolder`.
 */

/** A code as compared: «SA2E-8121211E E1» → «SA2E8121211EE1» (app/Warehouse/Text.php `code()`). */
export function codeNorm(code: string): string {
  return code.replace(/[^\p{L}\p{N}]+/gu, '').toLocaleUpperCase('en')
}

/** B-CODE-3: why «Պահպանել» is off in the code window, or null when it may save. */
export function codeSaveBlock(typed: string, current: string | null): 'empty' | 'letters' | 'long' | 'same' | null {
  const text = typed.trim()
  if (text === '') return 'empty'
  const norm = codeNorm(text)
  if (norm === '') return 'letters'
  if (text.replace(/\s+/g, ' ').length > 64) return 'long'
  return current !== null && codeNorm(current) === norm ? 'same' : null
}

/**
 * B-STOCK-20 (amended AS-007): the entry's «+ Նոր պահեստամաս «…»» puts the typed text in the code field, not the name, when
 * it looks like a code — one word (no space), 4–64 characters of Latin letters, digits and «- . /», at least one digit.
 * «SA2E-3501080», «10120001», «T-1» (too short: a name) — «Յուղի ֆիլտր», «Oil filter» are names.
 */
export function looksLikeCode(text: string): boolean {
  const s = text.trim()
  return s.length >= 4 && s.length <= 64 && /^[A-Za-z0-9./-]+$/.test(s) && /\d/.test(s)
}

/** A part as `lookup/parts` answers it — what the holder's search reads. */
export interface FoundPart { id: number; name_hy: string; name_en: string | null; brand: string | null; oem_code?: string | null; old_code?: string | null }

/**
 * B-PARTFORM-6, B-CODE-4: the part of the same brand that holds `code` now (not one that held it once — `old_code`), for the
 * refusal's link; null when none is found.
 */
export function pickHolder(found: FoundPart[], brand: string | null, except: number | null, code = ''): FoundPart | null {
  const b = (brand ?? '').trim().toLocaleLowerCase('en')
  const same = found.filter((p) => p.id !== except && !p.old_code && (p.brand ?? '').trim().toLocaleLowerCase('en') === b)
  // the search matches a part of a code: the part whose main code is the refused one first
  const norm = codeNorm(code)
  return same.find((p) => norm !== '' && codeNorm(p.oem_code ?? '') === norm) ?? same[0] ?? null
}

/** Asks `lookup/parts` for the holder of a refused code (B-PARTFORM-6); null on no answer. */
export async function findHolder(code: string, brand: string | null, except: number | null): Promise<FoundPart | null> {
  try {
    const r = await fetch(`/warehouse/lookup/parts?q=${encodeURIComponent(code)}`, { headers: { Accept: 'application/json' } })
    const data = (await r.json()) as { data: FoundPart[] }
    return pickHolder(data.data, brand, except, code)
  } catch {
    return null
  }
}
