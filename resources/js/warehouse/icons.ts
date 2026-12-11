import type { Component } from 'vue'
import {
  IconAirConditioning,
  IconArmchair,
  IconBatteryCharging,
  IconBulb,
  IconCar,
  IconCpu,
  IconDisc,
  IconDroplet,
  IconEngine,
  IconList,
  IconPackage,
  IconPuzzle,
  IconSteeringWheel,
  IconWheel,
} from '@tabler/icons-vue'

/** A section's icon by its English name (the seed, `App\Warehouse\Library\Catalogue`); a new section gets a box. */
const BY_NAME: [RegExp, Component][] = [
  [/battery|voltage/i, IconBatteryCharging],
  [/motor|reducer|drive/i, IconEngine],
  [/brake/i, IconDisc],
  [/suspension|steering/i, IconSteeringWheel],
  [/glass|light/i, IconBulb],
  [/body/i, IconCar],
  [/interior/i, IconArmchair],
  [/climate|air/i, IconAirConditioning],
  [/electr/i, IconCpu],
  [/wheel|tyre|tire/i, IconWheel],
  [/fluid|material|oil/i, IconDroplet],
  [/accessor/i, IconPuzzle],
]
export function sectionIcon(nameEn: string | null | undefined): Component {
  return BY_NAME.find(([re]) => re.test(nameEn ?? ''))?.[1] ?? IconPackage
}
export const AllIcon = IconList
