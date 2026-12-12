import { describe, expect, it } from 'vitest'
import { h } from 'vue'
import { TDataTable, TPlate } from '@/ui'
import { mountKit } from '@/test/helpers'

describe('the kit for the clients and the service (AS-022)', () => {
  it('TPlate draws the plate in one line and marks a search\'s hit, spaces ignored', () => {
    const w = mountKit(TPlate, { props: { plate: '35 OO 123', hit: 'oo1' } })
    expect(w.classes()).toContain('tb-plate')
    expect(w.find('mark').text()).toBe('OO 1')
    expect(w.text()).toBe('35 OO 123')
    expect(mountKit(TPlate, { props: { plate: null } }).html()).not.toContain('tb-plate')
  })

  it('TDataTable gives a titled card its own head, never a card in a card (B-CARD-5)', () => {
    const w = mountKit(TDataTable, {
      props: { columns: [{ key: 'a', label: 'A' }], rows: [{ id: 1, a: 'x' }], rowKey: 'id', label: 'L', searchable: false, serverPaged: true },
      slots: { header: () => h('h3', { class: 'card-title' }, 'Սպասարկման գրքույկ') },
    })
    expect(w.findAll('.card')).toHaveLength(1)
    expect(w.find('.card-header .card-title').text()).toBe('Սպասարկման գրքույկ')
  })
})
