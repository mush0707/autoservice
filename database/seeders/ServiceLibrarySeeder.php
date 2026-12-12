<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceGroup;
use Illuminate\Database\Seeder;

/**
 * The services library's start (S9, D-AS-24 (3)): the groups and the common works with a default price in whole drams — the
 * owner changes them in the library's window. Only an empty library is seeded: once it holds a group, the owner's renames,
 * prices and archives are never touched or duplicated (B-SERVICE-1).
 */
class ServiceLibrarySeeder extends Seeder
{
    /** group EN => [group HY, [work EN => [work HY, price]]] */
    public const LIBRARY = [
        'Diagnostics' => ['Դիագնոստիկա', [
            'Computer diagnostics' => ['Համակարգչային դիագնոստիկա', 10000],
            'Suspension check' => ['Ընթացային մասի ստուգում', 5000],
        ]],
        'Engine' => ['Շարժիչ', [
            'Oil and filter change' => ['Յուղի և ֆիլտրի փոխարինում', 5000],
            'Spark plugs replacement' => ['Մոմերի փոխարինում', 8000],
            'Timing belt replacement' => ['Գազաբաշխիչ փոկի փոխարինում', 35000],
        ]],
        'Running gear' => ['Ընթացային մաս', [
            'Brake pads replacement (axle)' => ['Արգելակային կոճղակների փոխարինում (առանցք)', 8000],
            'Shock absorber replacement' => ['Ամորտիզատորի փոխարինում', 12000],
            'Wheel alignment' => ['Անիվների համընկնում (развал)', 10000],
        ]],
        'Electrics' => ['Էլեկտրիկա', [
            'Battery replacement' => ['Մարտկոցի փոխարինում', 3000],
            'High-voltage system check' => ['Բարձրավոլտ համակարգի ստուգում', 20000],
        ]],
        'Air conditioning' => ['Օդորակիչ', [
            'Air conditioning refill' => ['Օդորակիչի լիցքավորում', 15000],
            'Cabin filter replacement' => ['Սրահի ֆիլտրի փոխարինում', 3000],
        ]],
    ];

    public function run(): void
    {
        if (ServiceGroup::query()->exists()) {
            return;
        }
        $sort = 0;
        foreach (self::LIBRARY as $groupEn => [$groupHy, $works]) {
            $group = ServiceGroup::query()->firstOrCreate(['name_en' => $groupEn], ['name_hy' => $groupHy, 'sort' => ++$sort]);
            foreach ($works as $workEn => [$workHy, $price]) {
                Service::query()->firstOrCreate(['group_id' => $group->id, 'name_en' => $workEn], ['name_hy' => $workHy, 'price' => $price]);
            }
        }
    }
}
