/** The layout helpers (program/design/behaviours.md § 18, AS-012). */
import { describe, expect, it } from 'vitest'
import { backCrumb, crumbsFit, popoverRoom } from '../fit'

describe('popoverRoom (B-LAYOUT-6)', () => {
  it('is the viewport below the top, less the gutter', () => {
    expect(popoverRoom(58, 844, 16)).toBe(770)
    expect(popoverRoom(56, 900, 24)).toBe(820)
  })
  it('the account menu on a short landscape phone gets less than its content — the body scrolls, the foot stays', () => {
    expect(popoverRoom(58, 390, 16)).toBe(316)
  })
  it('is never negative and rounds down', () => {
    expect(popoverRoom(900, 844, 16)).toBe(0)
    expect(popoverRoom(57.6, 844, 16)).toBe(770)
  })
})

describe('backCrumb (B-LAYOUT-11)', () => {
  it('is the parent: the last crumb that links', () => {
    expect(backCrumb([{ label: 'Գլխավոր', to: '/' }, { label: 'Պահեստ', to: '/warehouse' }, { label: 'Ռելե' }])).toEqual({ label: 'Պահեստ', to: '/warehouse' })
    expect(backCrumb([{ label: 'Գլխավոր', to: '/' }, { label: 'Պահեստ' }])).toEqual({ label: 'Գլխավոր', to: '/' })
  })
  it('is none without a linked crumb', () => {
    expect(backCrumb([{ label: 'Գլխավոր' }])).toBeNull()
    expect(backCrumb(undefined)).toBeNull()
    expect(backCrumb([])).toBeNull()
  })
})

describe('crumbsFit (B-LAYOUT-11)', () => {
  it('fits within the room, to the pixel', () => {
    expect(crumbsFit(181, 350)).toBe(true)
    expect(crumbsFit(350, 350)).toBe(true)
    expect(crumbsFit(351, 350)).toBe(false)
    expect(crumbsFit(420, 350)).toBe(false)
  })
  it('fits while the row is not laid out yet (no width)', () => {
    expect(crumbsFit(420, 0)).toBe(true)
  })
})
