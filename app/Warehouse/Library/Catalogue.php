<?php

namespace App\Warehouse\Library;

/**
 * The library's seed (D-PX-961, -964, -966): the 12 sections of the car, the kinds inside each and the models of abcmotors'
 * catalogue (read 2026-12-10, D-PX-961). Each kind lists the `kind` values of TR-693's CSVs it takes in (`from`), so the import
 * lands every row on a seeded kind; a CSV kind not listed here becomes a new kind of its section and is named in the report.
 * `unit` is the unit an imported part of the kind gets (a part's own unit is edited by hand afterwards).
 */
final class Catalogue
{
    /** @var array<string, array{hy: string, kinds: array<string, array{hy: string, unit?: string, from?: list<string>}>}> */
    public const SECTIONS = [
        'Battery and high voltage' => ['hy' => 'Մարտկոց և բարձր լարում', 'kinds' => [
            'Traction battery' => ['hy' => 'Հզորության մարտկոց', 'from' => ['traction battery pack']],
            'Battery cooling' => ['hy' => 'Մարտկոցի հովացում', 'from' => ['battery expansion tank']],
            '12V battery' => ['hy' => '12Վ մարտկոց', 'from' => ['12v battery']],
            'Charging port' => ['hy' => 'Լիցքավորման պորտ', 'from' => ['charging port', 'charging port lamp']],
            'On-board charger and DC-DC' => ['hy' => 'Ներկառուցված լիցքավորիչ և DC-DC'],
            'High-voltage cables' => ['hy' => 'Բարձր լարման մալուխներ'],
        ]],
        'Motor and reducer' => ['hy' => 'Շարժիչ և ռեդուկտոր', 'kinds' => [
            'Electric motor' => ['hy' => 'Էլեկտրաշարժիչ'],
            'Reducer' => ['hy' => 'Ռեդուկտոր'],
            'Motor mounts' => ['hy' => 'Շարժիչի հենարաններ', 'from' => ['motor mount', 'motor mount bracket', 'rear motor mount']],
            'Drive shafts' => ['hy' => 'Կիսասռներ', 'from' => ['front drive shaft']],
            'Reducer filter' => ['hy' => 'Ռեդուկտորի զտիչ', 'from' => ['transmission filter']],
            'Seals' => ['hy' => 'Խցուկներ'],
        ]],
        'Brakes' => ['hy' => 'Արգելակներ', 'kinds' => [
            'Brake pads' => ['hy' => 'Արգելակային կոճղակներ', 'unit' => 'հավաքածու', 'from' => ['brake pad set', 'front brake pads', 'rear brake pads']],
            'Brake discs' => ['hy' => 'Արգելակային սկավառակներ', 'from' => ['front brake disc', 'rear brake disc']],
            'Brake calipers' => ['hy' => 'Արգելակային սուպորտներ', 'from' => ['rear brake caliper']],
            'Brake fluid reservoir' => ['hy' => 'Արգելակային հեղուկի բաք', 'from' => ['brake fluid reservoir']],
        ]],
        'Suspension and steering' => ['hy' => 'Կախոց և ղեկ', 'kinds' => [
            'Shock absorbers' => ['hy' => 'Ամորտիզատորներ', 'from' => ['front shock absorber', 'rear shock absorber']],
            'Shock mounts and boots' => ['hy' => 'Ամորտիզատորի հենարաններ և պաշտպանիչներ', 'from' => ['rear shock mount', 'shock bump stop', 'shock dust cover', 'spring seat']],
            'Control arms' => ['hy' => 'Լծակներ', 'from' => ['front control arm', 'lower control arm', 'rear control arm', 'upper control arm']],
            'Ball joints' => ['hy' => 'Գնդային հոդակապեր', 'from' => ['front ball joint', 'lower ball joint']],
            'Stabiliser parts' => ['hy' => 'Կայունարարի մասեր', 'from' => ['front stabiliser bar', 'front stabiliser link', 'rear stabiliser link', 'stabiliser bushing', 'stabiliser link']],
            'Wheel hubs and bearings' => ['hy' => 'Անիվի հանգույցներ և առանցքակալներ', 'from' => ['front wheel bearing', 'front wheel hub', 'rear wheel hub', 'wheel hub']],
            'Steering knuckles' => ['hy' => 'Բռունցքներ', 'from' => ['rear steering knuckle', 'steering knuckle']],
            'Steering rack' => ['hy' => 'Ղեկային մեխանիզմ', 'from' => ['steering gear', 'steering rack']],
            'Tie rods and ends' => ['hy' => 'Ղեկային ձողեր և ծայրակալներ', 'from' => ['steering tie rod', 'tie rod end']],
            'Subframe' => ['hy' => 'Ենթաշրջանակ', 'from' => ['rear subframe']],
        ]],
        'Body' => ['hy' => 'Թափք', 'kinds' => [
            'Bumpers' => ['hy' => 'Բամպերներ', 'from' => ['front bumper', 'rear bumper']],
            'Bumper brackets and reinforcements' => ['hy' => 'Բամպերի ամրակներ և ուժեղարարներ', 'from' => ['bumper bracket', 'bumper reinforcement']],
            'Bumper trims' => ['hy' => 'Բամպերի զարդաշերտեր', 'from' => ['bumper trim', 'towing eye cover']],
            'Doors' => ['hy' => 'Դռներ', 'from' => ['front door', 'rear door']],
            'Door stops' => ['hy' => 'Դռան սահմանափակիչներ', 'from' => ['door stop']],
            'Fenders' => ['hy' => 'Թևեր', 'from' => ['front fender', 'rear fender']],
            'Fender liners' => ['hy' => 'Թևի ներդիրներ', 'from' => ['fender liner']],
            'Hood and hinges' => ['hy' => 'Կապոտ և ծխնիներ', 'from' => ['hood panel', 'hood hinge']],
            'Grilles' => ['hy' => 'Ճաղավանդակներ', 'from' => ['front grille', 'grille cover', 'active grille shutter']],
            'Tailgate and trunk lid' => ['hy' => 'Հետևի դուռ և բեռնախցիկի կափարիչ', 'from' => ['tailgate assembly', 'trunk lid']],
            'Spoilers and side skirts' => ['hy' => 'Սպոյլերներ և շեմեր', 'from' => ['rear spoiler', 'side skirt']],
            'Side mirrors' => ['hy' => 'Կողային հայելիներ', 'from' => ['side mirror']],
            'Underbody shields' => ['hy' => 'Հատակի պաշտպանիչներ', 'from' => ['underbody shield']],
        ]],
        'Glass and lights' => ['hy' => 'Ապակի և լույսեր', 'kinds' => [
            'Headlights' => ['hy' => 'Առջևի լուսարձակներ', 'from' => ['front headlight', 'front combination lamp', 'central front lamp', 'position lamp']],
            'Tail lights' => ['hy' => 'Հետևի լապտերներ', 'from' => ['rear tail light', 'reversing light', 'rear fog light', 'number plate light']],
            'Bumper lamps' => ['hy' => 'Բամպերի լույսեր', 'from' => ['bumper lamp']],
            'Turn signals' => ['hy' => 'Շրջադարձի ցուցիչներ', 'from' => ['turn signal']],
            'Reflectors' => ['hy' => 'Լուսանդրադարձիչներ', 'from' => ['rear reflector']],
            'Glass' => ['hy' => 'Ապակիներ', 'from' => ['front windscreen']],
            'Wiper blades' => ['hy' => 'Մաքրիչի խոզանակներ', 'from' => ['wiper blades']],
        ]],
        'Interior' => ['hy' => 'Սրահ', 'kinds' => [
            'Seats' => ['hy' => 'Նստատեղեր'],
            'Seat belts' => ['hy' => 'Անվտանգության գոտիներ', 'from' => ['seat belt guide']],
            'Dashboard and trim' => ['hy' => 'Վահանակ և ներքին երեսպատում'],
            'Cabin filter' => ['hy' => 'Սրահի զտիչ', 'from' => ['cabin air filter']],
        ]],
        'Climate' => ['hy' => 'Կլիմա', 'kinds' => [
            'AC compressor' => ['hy' => 'Օդորակիչի կոմպրեսոր', 'from' => ['ac compressor']],
            'AC condenser' => ['hy' => 'Օդորակիչի կոնդենսատոր', 'from' => ['ac condenser']],
            'Radiators' => ['hy' => 'Ռադիատորներ', 'from' => ['cooling radiator', 'radiator mount', 'radiator air deflector', 'fan shroud']],
            'Cooling fans' => ['hy' => 'Հովացման օդափոխիչներ', 'from' => ['cooling fan', 'cooling fan motor']],
            'Coolant pump' => ['hy' => 'Հովացման պոմպ', 'from' => ['coolant pump']],
            'Expansion tank' => ['hy' => 'Ընդարձակման բաք', 'from' => ['expansion tank', 'expansion tank bushing']],
            'Hoses' => ['hy' => 'Խողովակներ', 'from' => ['coolant outlet hose']],
            'Sensors' => ['hy' => 'Տվիչներ', 'from' => ['ac pressure sensor', 'combined sensor', 'temperature sensor']],
            'Cabin filter' => ['hy' => 'Սրահի զտիչ', 'from' => ['cabin air filter']],
            'Vents and dampers' => ['hy' => 'Օդանցքներ և փականներ', 'from' => ['air damper motor', 'extractor vent']],
        ]],
        'Electrics and electronics' => ['hy' => 'Էլեկտրոնիկա', 'kinds' => [
            'Radars and cameras' => ['hy' => 'Ռադարներ և տեսախցիկներ', 'from' => ['acc radar', 'front camera']],
            'Fuses and relays' => ['hy' => 'Ապահովիչներ և ռելեներ', 'from' => ['bolt down fuse', 'mcase fuse', 'power relay', 'solid state relay', 'fuse box bracket']],
            'Switches and pedals' => ['hy' => 'Անջատիչներ և ոտնակներ', 'from' => ['accelerator pedal', 'brake light switch']],
            'Antennas' => ['hy' => 'Ալեհավաքներ', 'from' => ['interior antenna']],
            'Small motors' => ['hy' => 'Փոքր էլեկտրաշարժիչներ', 'from' => ['sunroof motor', 'wiper motor']],
        ]],
        'Wheels and tyres' => ['hy' => 'Անիվներ', 'kinds' => [
            'Tyres' => ['hy' => 'Անվադողեր', 'from' => ['tyre *']],
            'Wheel rims' => ['hy' => 'Անվահեծեր', 'from' => ['wheel rim', 'wheel assembly']],
            'TPMS sensors' => ['hy' => 'Ճնշման տվիչներ', 'from' => ['tpms sensor']],
            'Wheel nuts and covers' => ['hy' => 'Անվի պտուտակներ և կափարիչներ', 'from' => ['wheel nut', 'wheel trim cover']],
        ]],
        'Fluids and materials' => ['hy' => 'Հեղուկներ և նյութեր', 'kinds' => [
            'Oils' => ['hy' => 'Յուղեր', 'unit' => 'լ', 'from' => ['engine oil', 'reducer oil', 'compressor oil']],
            'Coolants' => ['hy' => 'Հովացման հեղուկներ (անտիֆրիզ)', 'unit' => 'լ', 'from' => ['coolant', 'battery coolant', 'engine coolant', 'motor coolant']],
            'Brake fluid' => ['hy' => 'Արգելակային հեղուկ', 'unit' => 'լ', 'from' => ['brake fluid']],
            'Refrigerant' => ['hy' => 'Սառնագենտ', 'unit' => 'կգ', 'from' => ['refrigerant']],
            'Washer fluid' => ['hy' => 'Ապակեմաքրիչ հեղուկ', 'unit' => 'լ', 'from' => ['washer fluid']],
            'Filters' => ['hy' => 'Զտիչներ', 'from' => ['air filter', 'cabin air filter', 'fuel filter', 'oil filter', 'transmission oil filter']],
            'Spark plugs' => ['hy' => 'Մոմեր', 'from' => ['spark plugs']],
            'Fuel additives' => ['hy' => 'Վառելիքի հավելանյութեր', 'from' => ['fuel additive']],
        ]],
        'Accessories' => ['hy' => 'Աքսեսուարներ', 'kinds' => [
            'Floor mats' => ['hy' => 'Գորգեր', 'unit' => 'հավաքածու', 'from' => ['floor mats', 'console mat']],
            'Trunk liners and covers' => ['hy' => 'Բեռնախցիկի գորգեր և ծածկեր', 'from' => ['trunk liner', 'frunk liner', 'bed liner', 'bed cover', 'cargo barrier']],
            'Organizers' => ['hy' => 'Կազմակերպիչներ', 'from' => ['console organizer', 'frunk organizer', 'storage organizer', 'trunk organizer']],
            'Protectors and films' => ['hy' => 'Պաշտպանիչներ և թաղանթներ', 'from' => ['door protector', 'door sill protector', 'seat back protector', 'screen protector', 'film', 'mud flaps', 'window visor', 'windshield cover', 'charging port cover']],
            'Sun shades' => ['hy' => 'Արևապաշտպաններ', 'from' => ['sun shades']],
            'Cabin filters' => ['hy' => 'Սրահի զտիչներ', 'from' => ['cabin filter']],
            'Wiper blades' => ['hy' => 'Մաքրիչի խոզանակներ', 'from' => ['wiper blades']],
            'Dash cams' => ['hy' => 'Տեսագրիչներ', 'from' => ['dash cam']],
            'Key covers' => ['hy' => 'Բանալու պատյաններ', 'from' => ['key cover']],
            'Roof racks and bars' => ['hy' => 'Տանիքի բեռնակիրներ', 'from' => ['roof rack', 'sport bar']],
            'Other accessories' => ['hy' => 'Այլ աքսեսուարներ', 'from' => ['parking number plate', 'seat mattress', 'valve caps']],
        ]],
    ];

    /** abcmotors' catalogue (D-PX-961, read 2026-12-10): the electric cars the service holds parts for; the years unknown. */
    public const MODELS = [
        'BYD' => ['Dolphin', 'E2', 'Han', 'Qin', 'Sea Lion', 'Seagull', 'Seal', 'Song L', 'Song Plus', 'Tang', 'Yuan Plus', 'Yuan Up'],
        'Changan' => ['Eado', 'Hunter', 'Lev1'],
        'Deepal' => ['G318', 'L07', 'S05', 'S07', 'S09'],
        'Nevo' => ['A05', 'A06', 'A07', 'Q05', 'Q07'],
    ];

    /** The seeded kind (its English name) a CSV `kind` of a section lands on, or null when no kind lists it. */
    public static function kindFor(string $sectionEn, string $csvKind): ?string
    {
        $section = self::section($sectionEn);
        if ($section === null) {
            return null;
        }
        $csvKind = mb_strtolower(trim($csvKind));
        foreach (self::SECTIONS[$section]['kinds'] as $name => $kind) {
            foreach ($kind['from'] ?? [] as $from) {
                if ($from === $csvKind || (str_ends_with($from, ' *') && str_starts_with($csvKind, substr($from, 0, -1)))) {
                    return $name;
                }
            }
            if (mb_strtolower($name) === $csvKind) {
                return $name;
            }
        }

        return null;
    }

    /** The seeded section's English name matching `$name` without case, or null. */
    public static function section(string $name): ?string
    {
        foreach (array_keys(self::SECTIONS) as $section) {
            if (mb_strtolower($section) === mb_strtolower(trim($name))) {
                return $section;
            }
        }

        return null;
    }

    public static function unitFor(string $sectionEn, string $kindEn): ?string
    {
        return self::SECTIONS[$sectionEn]['kinds'][$kindEn]['unit'] ?? null;
    }
}
