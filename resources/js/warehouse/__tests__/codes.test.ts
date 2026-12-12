import { describe, expect, it } from 'vitest'
import { codeNorm, codeSaveBlock, looksLikeCode, pickHolder, type FoundPart } from '../codes'

describe('codeNorm (the server’s Text::code)', () => {
  it('keeps letters and digits, upper case', () => {
    expect(codeNorm('SA2E-8121211E E1')).toBe('SA2E8121211EE1')
    expect(codeNorm(' sa2e.3501/080 ')).toBe('SA2E3501080')
    expect(codeNorm('- -')).toBe('')
  })
})

describe('codeSaveBlock (B-CODE-3)', () => {
  it('is off while empty, without a letter or digit, too long, or the same ignoring case, spaces and dashes', () => {
    expect(codeSaveBlock('', 'A-1')).toBe('empty')
    expect(codeSaveBlock('   ', null)).toBe('empty')
    expect(codeSaveBlock('--', 'A-1')).toBe('letters')
    expect(codeSaveBlock('9'.repeat(65), 'A-1')).toBe('long')
    expect(codeSaveBlock('a 1', 'A-1')).toBe('same')
    expect(codeSaveBlock('A1', 'a-1')).toBe('same')
  })

  it('may save a new code, and the first code of a part without one', () => {
    expect(codeSaveBlock('A-2', 'A-1')).toBeNull()
    expect(codeSaveBlock('A-1', null)).toBeNull()
    expect(codeSaveBlock('9'.repeat(64), null)).toBeNull()
  })
})

describe('looksLikeCode (the entry’s new part — B-STOCK-20)', () => {
  it('a code goes to the code field', () => {
    for (const s of ['SA2E-3501080', '10120001', 'S301-0303.1', ' SR-12 ']) expect(looksLikeCode(s), s).toBe(true)
  })
  it('a name stays a name', () => {
    for (const s of ['Յուղի ֆիլտր', 'Oil filter', 'T-1', 'DOT4 fluid', 'Filter', 'ABCD']) expect(looksLikeCode(s), s).toBe(false)
  })
})

describe('pickHolder (B-PARTFORM-6, B-CODE-4)', () => {
  const p = (id: number, brand: string | null, old: string | null = null): FoundPart => ({ id, name_hy: `P${id}`, name_en: null, brand, old_code: old })

  it('is the part of the same brand that holds the code now, never the part itself', () => {
    expect(pickHolder([p(1, 'Changan'), p(2, 'changan ')], 'Changan', 1)?.id).toBe(2)
    expect(pickHolder([p(3, 'Deepal'), p(4, null)], null, null)?.id).toBe(4)
  })

  it('prefers the part whose main code is the refused one over one whose code only contains it', () => {
    const a = { ...p(7, 'Changan'), oem_code: 'A-10' }
    const b = { ...p(8, 'Changan'), oem_code: 'A-1' }
    expect(pickHolder([a, b], 'Changan', null, 'a1')?.id).toBe(8)
  })

  it('is not a part that held the code once, nor one of another brand', () => {
    expect(pickHolder([p(5, 'Changan', 'A-1'), p(6, 'Deepal')], 'Changan', null)).toBeNull()
  })
})
