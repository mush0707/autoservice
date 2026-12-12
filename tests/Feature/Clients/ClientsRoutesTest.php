<?php

namespace Tests\Feature\Clients;

use App\Clients\ClientService;
use App\Models\Car;
use App\Models\CarOwnerChange;
use App\Models\Client;
use App\Models\ClientPhone;
use App\Models\WorkOrder;
use App\Service\WorkOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Clients\Builds;
use Tests\TestCase;
use Tests\Warehouse\Http;

/** C1–C6 through their routes: the pages' props, each action's answer (`flash`) and each refusal on its field (B-CLIENT, B-CAR). */
final class ClientsRoutesTest extends TestCase
{
    use Builds, Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
        $this->actingAs($this->admin());
    }

    public function test_the_list_searches_a_name_a_phone_a_plate_a_vin_and_filters(): void
    {
        $aram = $this->client('Արամ Պետրոսյան', '091 23 45 67');
        $this->car($aram, ['plate' => '35 OS 350', 'vin' => 'LGWEF4A50RE000001']);
        $company = $this->client('Արարատ Տաքսի', '060 60 60 60', ['kind' => Client::COMPANY, 'tax_number' => '02612345']);
        $this->workOrder($this->car($company, ['plate' => '77 TX 777']));
        $archived = $this->client('Հին հաճախորդ', '093 00 00 01');
        app(ClientService::class)->setArchived($archived, true);

        $names = fn (string $url) => $this->get($url)->assertOk()->viewData('page')['props']['clients']['data'];
        $this->get('/clients')->assertInertia(fn (Assert $p) => $p->component('Clients/Index')
            ->has('clients.data', 2)->has('makes')
            ->where('clients.data.0.name', 'Արարատ Տաքսի')->where('clients.data.0.open_count', 1)->where('clients.data.0.kind', 'company')
            ->where('clients.data.0.cars.0.plate', '77 TX 777')->whereNot('clients.data.0.last_visit', null)
            ->where('clients.data.1.phone', '+374 91 23 45 67')->where('clients.data.1.last_visit', null)
            // the filters' counts (AS-022): the active by kind and by car, the archived apart
            ->where('counts.kind.company', 1)->where('counts.kind.person', 1)->where('counts.car.with', 2)->where('counts.car.without', 0)->where('counts.archived', 1));
        // the counts follow the search and the other filters (a number says what its press would show)
        $this->get('/clients?q=արամ')->assertInertia(fn (Assert $p) => $p->where('counts.kind.person', 1)->missing('counts.kind.company')->where('counts.archived', 0));
        $this->get('/clients?kind=company')->assertInertia(fn (Assert $p) => $p->where('counts.kind.person', 1)->where('counts.car.with', 1));

        $this->assertSame(['Արամ Պետրոսյան'], array_column($names('/clients?q=արամ'), 'name'));
        $this->assertSame(['Արամ Պետրոսյան'], array_column($names('/clients?q=091 23'), 'name'));
        $this->assertSame(['Արամ Պետրոսյան'], array_column($names('/clients?q=091'), 'name'));
        $this->assertSame(['Արամ Պետրոսյան'], array_column($names('/clients?q=35os350'), 'name'));
        $this->assertSame(['Արամ Պետրոսյան'], array_column($names('/clients?q=re000001'), 'name'));
        $this->assertSame(['Արարատ Տաքսի'], array_column($names('/clients?kind=company'), 'name'));
        $this->assertSame(['Արարատ Տաքսի', 'Արամ Պետրոսյան'], array_column($names('/clients?car=with'), 'name'));
        $this->assertSame([], $names('/clients?car=without'));
        $this->assertSame(['Հին հաճախորդ'], array_column($names('/clients?archived=1'), 'name'));
    }

    public function test_a_new_client_with_phones_and_a_first_car(): void
    {
        $model = $this->model();
        $this->post('/clients', [
            'kind' => 'person', 'name' => '  Աննա   Սարգսյան ', 'email' => 'Anna@Mail.AM',
            'phones' => [['phone' => '077 10-20-30', 'label' => 'Բջջային'], ['phone' => '+7 916 123 45 67']],
            'car' => ['model_id' => $model->id, 'year' => 2022, 'plate' => '01 aa 001', 'vin' => 'lgwef4a50re00000-2', 'mileage' => 41000],
        ])->assertSessionHasNoErrors()->assertRedirect()->assertSessionHas('flash.type', 'success');

        $client = Client::query()->sole();
        $this->assertSame(['Աննա Սարգսյան', 'anna@mail.am'], [$client->name, $client->email]);
        $this->assertSame(['+37477102030', '+79161234567'], $client->phones()->pluck('phone')->all());
        $car = Car::query()->sole();
        $this->assertSame(['01 AA 001', 'LGWEF4A50RE000002', 41000, $client->id], [$car->plate, $car->vin, $car->mileage, $car->client_id]);
        $this->assertSame($car->id, session('flash.car_id'));

        // a client may have no car (D-AS-30)
        $this->post('/clients', ['kind' => 'person', 'name' => 'Գոռ', 'phones' => [['phone' => '093 11 22 33']]])->assertSessionHasNoErrors();
        $this->assertSame(1, Car::query()->count());
    }

    public function test_a_phone_another_client_holds_is_refused_naming_them_with_a_link(): void
    {
        $aram = $this->client('Արամ Պետրոսյան', '091 23 45 67');

        $this->post('/clients', ['kind' => 'person', 'name' => 'Աննա', 'phones' => [['phone' => '093 00 00 00'], ['phone' => '+374 91 234567']]])
            ->assertSessionHasErrors(['phones.1.phone' => 'Այս հեռախոսը «Արամ Պետրոսյան» հաճախորդինն է։ Բացեք նրան կամ գրեք այլ համար։'])
            ->assertSessionHas('flash', fn ($f) => $f['type'] === 'refused' && $f['field'] === 'phones.1.phone'
                && $f['link'] === ['kind' => 'client', 'id' => $aram->id, 'label' => 'Արամ Պետրոսյան']);
        $this->assertSame(1, Client::query()->count());

        // the client's own phone is not «another's» on its edit
        $this->put("/clients/{$aram->id}", ['kind' => 'person', 'name' => 'Արամ Պ.', 'phones' => [['phone' => '091234567']]])->assertSessionHasNoErrors();
        $this->assertSame(['+37491234567'], ClientPhone::query()->pluck('phone')->all());
    }

    public function test_each_field_of_the_client_is_checked(): void
    {
        $company = $this->client('Արարատ Տաքսի', '060 60 60 60', ['kind' => Client::COMPANY, 'tax_number' => '02612345']);
        $ok = ['kind' => 'person', 'name' => 'Աննա', 'phones' => [['phone' => '093 00 00 00']]];

        $this->post('/clients', ['name' => ''] + $ok)->assertSessionHasErrors(['name' => 'Լրացրեք՝ «Անուն»։']);
        $this->post('/clients', ['phones' => []] + $ok)->assertSessionHasErrors(['phones' => 'Լրացրեք՝ «Հեռախոսներ»։']);
        $this->post('/clients', ['phones' => [['phone' => '12-34']]] + $ok)->assertSessionHasErrors(['phones.0.phone' => 'Սա հեռախոսահամար չէ։ Գրեք 0-ով (091 23 45 67) կամ +-ով՝ երկրի կոդով (+374 91 234567)։']);
        $this->post('/clients', ['phones' => [['phone' => '093 00 00 00'], ['phone' => '+37493000000']]] + $ok)->assertSessionHasErrors(['phones.1.phone' => 'Այս հեռախոսն արդեն գրված է վերևում։']);
        $this->post('/clients', ['email' => 'not-mail'] + $ok)->assertSessionHasErrors(['email' => '«Էլ. հասցե»՝ գրեք էլ. հասցե, օրինակ՝ name@mail.am։']);
        $this->post('/clients', ['kind' => 'company', 'tax_number' => '1234'] + $ok)->assertSessionHasErrors(['tax_number' => 'ՀՎՀՀ-ն 8 թիվ է, օրինակ՝ 02612345։']);
        $this->post('/clients', ['kind' => 'company', 'tax_number' => '02612345'] + $ok)
            ->assertSessionHasErrors(['tax_number' => 'Այս ՀՎՀՀ-ն «Արարատ Տաքսի» ընկերությանն է։ Բացեք այն կամ ստուգեք համարը։'])
            ->assertSessionHas('flash.link.id', $company->id);
        $this->post('/clients', ['kind' => 'alien'] + $ok)->assertSessionHasErrors('kind');
        $this->assertSame(1, Client::query()->count());

        // a person's ՀՎՀՀ is not kept, nor refused — the person's form has no such field (B-CLIENT-3)
        $this->post('/clients', ['tax_number' => '12'] + $ok)->assertSessionHasNoErrors();
        $this->assertNull(Client::query()->where('name', 'Աննա')->value('tax_number'));
    }

    public function test_the_client_page_and_the_archive_waits_for_the_open_work_orders(): void
    {
        $client = $this->client();
        $car = $this->car($client);
        $order = $this->workOrder($car, 1200);

        $this->get("/clients/{$client->id}")->assertOk()->assertInertia(fn (Assert $p) => $p->component('Clients/Show')
            ->where('client.name', 'Արամ Պետրոսյան')->where('client.open_count', 1)
            ->where('client.phones.0.phone', '+37491234567')->where('client.phones.0.display', '+374 91 23 45 67')
            ->where('cars.0.plate', '35 OS 350')->where('cars.0.mileage', 1200)->whereNot('cars.0.last_visit', null)
            ->where('workOrders.0.number', $order->number)->where('workOrders.0.total', 0)->where('workOrders.0.works', [])->has('makes')
            ->where('client.since', now('Asia/Yerevan')->format('d.m.Y')));

        $this->put("/clients/{$client->id}/archived", ['is_archived' => true])
            ->assertSessionHasErrors(['is_archived' => "Հաճախորդը բաց տեխսպասարկում ունի ({$order->number})։ Նախ փակեք կամ չեղարկեք այն, հետո արխիվացրեք։"]);
        app(WorkOrderService::class)->cancel($order, 'Չեկավ', $this->by());
        $this->put("/clients/{$client->id}/archived", ['is_archived' => true])->assertSessionHasNoErrors();
        $this->assertTrue($client->refresh()->is_archived);
        $this->put("/clients/{$client->id}/archived", ['is_archived' => false])->assertSessionHasNoErrors();
        $this->assertFalse($client->refresh()->is_archived);
    }

    public function test_a_car_is_checked_its_vin_held_by_another_names_the_owner(): void
    {
        $aram = $this->client();
        $held = $this->car($aram, ['vin' => 'LGWEF4A50RE000001']);
        $anna = $this->client('Աննա', '093 00 00 00');
        $model = $this->model();
        $ok = ['model_id' => $model->id, 'year' => 2020, 'plate' => '01 AA 001', 'mileage' => 5];

        $this->post("/clients/{$anna->id}/cars", ['vin' => 'lgwef4a50re000001'] + $ok)
            ->assertSessionHasErrors(['vin' => 'Այս VIN-ով մեքենան արդեն կա՝ «Արամ Պետրոսյան» հաճախորդի մոտ։ Բացեք այն կամ ստուգեք VIN-ը։'])
            ->assertSessionHas('flash.link', ['kind' => 'car', 'id' => $held->id, 'label' => '35 OS 350']);
        $this->post("/clients/{$anna->id}/cars", ['vin' => 'LGWEF4A50RE00000O'] + $ok)->assertSessionHasErrors(['vin' => 'VIN-ը 17 նիշ է՝ լատինատառ և թվեր, առանց I, O, Q տառերի։']);
        $this->post("/clients/{$anna->id}/cars", ['vin' => 'SHORT'] + $ok)->assertSessionHasErrors('vin');
        $this->post("/clients/{$anna->id}/cars", ['year' => now()->year + 1] + $ok)->assertSessionHasErrors(['year' => 'Տարին չի կարող լինել '.now()->year.'-ից հետո։']);
        $this->post("/clients/{$anna->id}/cars", ['model_id' => 999999] + $ok)->assertSessionHasErrors('model_id');
        $this->post("/clients/{$anna->id}/cars", ['mileage' => -1] + $ok)->assertSessionHasErrors('mileage');
        $this->assertSame(1, Car::query()->count());

        $this->post("/clients/{$anna->id}/cars", $ok)->assertSessionHasNoErrors()->assertSessionHas('flash.id', Car::query()->max('id'));
        // two cars without a VIN (an old car may have none)
        $this->post("/clients/{$anna->id}/cars", ['plate' => '02 BB 002'] + $ok)->assertSessionHasNoErrors();

        app(ClientService::class)->setArchived($anna, true);
        $this->post("/clients/{$anna->id}/cars", $ok)->assertSessionHasErrors(['model_id' => '«Աննա» հաճախորդն արխիվացված է։ Նախ վերականգնեք նրան։']);
    }

    public function test_a_car_edit_keeps_the_mileage_its_work_orders_recorded(): void
    {
        $car = $this->car($this->client(), ['mileage' => 1000]);
        $this->workOrder($car, 5000);
        $model = $this->model();
        $edit = ['model_id' => $model->id, 'year' => 2023, 'plate' => '35 OS 351', 'vin' => 'LGWEF4A50RE000009'];

        $this->put("/cars/{$car->id}", ['mileage' => 4999] + $edit)->assertSessionHasErrors(['mileage' => 'Վազքը չի կարող լինել 5 000 կմ-ից պակաս․ այդքան է գրված մեքենայի տեխսպասարկումներում։']);
        $this->put("/cars/{$car->id}", ['mileage' => 5200] + $edit)->assertSessionHasNoErrors();
        $this->assertSame(['35 OS 351', 5200, 'LGWEF4A50RE000009'], [$car->refresh()->plate, $car->mileage, $car->vin]);
        // its own VIN is not «another's»; an edit without the mileage keeps it (B-CAR-4)
        $this->put("/cars/{$car->id}", ['mileage' => 5200] + $edit)->assertSessionHasNoErrors();
        $this->put("/cars/{$car->id}", $edit)->assertSessionHasNoErrors();
        $this->put("/cars/{$car->id}", ['mileage' => ''] + $edit)->assertSessionHasNoErrors();
        $this->assertSame(5200, $car->refresh()->mileage);
    }

    public function test_the_car_changes_owner_with_its_history(): void
    {
        $aram = $this->client();
        $anna = $this->client('Աննա', '093 00 00 00');
        $car = $this->car($aram);
        $old = $this->workOrder($car, 1000, WorkOrder::IN_WORK);

        $this->put("/cars/{$car->id}/owner", ['client_id' => $anna->id])
            ->assertSessionHasErrors(['client_id' => "Մեքենան բաց տեխսպասարկում ունի ({$old->number})։ Նախ փակեք կամ չեղարկեք այն, հետո փոխեք տիրոջը։"]);
        app(WorkOrderService::class)->cancel($old, 'Վաճառվեց', $this->by());
        $this->put("/cars/{$car->id}/owner", ['client_id' => $aram->id])->assertSessionHasErrors(['client_id' => 'Մեքենան արդեն «Արամ Պետրոսյան»-ինն է։ Ընտրեք նոր տիրոջը։']);
        $this->put("/cars/{$car->id}/owner", ['client_id' => 999999])->assertSessionHasErrors('client_id');

        $this->put("/cars/{$car->id}/owner", ['client_id' => $anna->id])->assertSessionHasNoErrors();
        $this->assertSame($anna->id, $car->refresh()->client_id);
        $change = CarOwnerChange::query()->sole();
        $this->assertSame([$aram->id, $anna->id], [$change->from_client_id, $change->to_client_id]);
        // the work order stays with the car, and with the client who brought it then
        $this->assertSame([$car->id, $aram->id], [$old->refresh()->car_id, $old->client_id]);

        $this->get("/cars/{$car->id}")->assertOk()->assertInertia(fn (Assert $p) => $p->component('Cars/Show')
            ->where('car.owner.name', 'Աննա')->where('owners.0.from.name', 'Արամ Պետրոսյան')->where('owners.0.to.name', 'Աննա')
            ->whereNot('owners.0.who', '')->where('workOrders.0.number', $old->number)->where('workOrders.0.mileage', 1000)
            ->where('workOrders.0.client.name', 'Արամ Պետրոսյան')->missing('clientOptions'));

        $archived = $this->client('Հին', '093 00 00 02');
        app(ClientService::class)->setArchived($archived, true);
        $this->put("/cars/{$car->id}/owner", ['client_id' => $archived->id])->assertSessionHasErrors(['client_id' => '«Հին» հաճախորդն արխիվացված է։ Նախ վերականգնեք նրան։']);
    }

    public function test_the_owner_picker_is_read_on_a_partial_reload_without_the_archived(): void
    {
        $car = $this->car($this->client());
        $this->client('Աննա Սարգսյան', '093 00 00 00');
        $gone = $this->client('Աննա Հին', '093 00 00 01');
        app(ClientService::class)->setArchived($gone, true);

        $this->get("/cars/{$car->id}?client_q=աննա", ['X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'Cars/Show', 'X-Inertia-Partial-Data' => 'clientOptions', 'X-Inertia-Version' => (string) app(\App\Http\Middleware\HandleInertiaRequests::class)->version(request())])
            ->assertOk()->assertJsonPath('props.clientOptions.0.name', 'Աննա Սարգսյան')->assertJsonCount(1, 'props.clientOptions');
    }

    public function test_a_viewer_sees_but_does_not_change_and_a_guest_goes_to_the_login(): void
    {
        $client = $this->client();
        $car = $this->car($client);
        $this->actingAs($this->personWith(['clients.view']));
        $this->get('/clients')->assertOk();
        $this->get("/clients/{$client->id}")->assertOk();
        $this->get("/cars/{$car->id}")->assertOk();
        $this->post('/clients', [])->assertForbidden();
        $this->put("/clients/{$client->id}", [])->assertForbidden();
        $this->put("/clients/{$client->id}/archived", ['is_archived' => true])->assertForbidden();
        $this->post("/clients/{$client->id}/cars", [])->assertForbidden();
        $this->put("/cars/{$car->id}", [])->assertForbidden();
        $this->put("/cars/{$car->id}/owner", [])->assertForbidden();

        $this->actingAs($this->personWith(['clients.manage']));
        $this->get('/clients')->assertForbidden();
        $this->get("/cars/{$car->id}")->assertForbidden();

        auth()->logout();
        foreach ([['put', "/clients/{$client->id}"], ['put', "/clients/{$client->id}/archived"], ['post', "/clients/{$client->id}/cars"],
            ['put', "/cars/{$car->id}"], ['put', "/cars/{$car->id}/owner"], ['get', "/cars/{$car->id}"]] as [$verb, $url]) {
            $this->{$verb}($url, [])->assertRedirect('/login');
        }
        $this->get('/clients')->assertRedirect('/login');
        $this->get("/clients/{$client->id}")->assertRedirect('/login');
        $this->post('/clients', [])->assertRedirect('/login');
        $this->get('/clients/999999')->assertRedirect('/login');
    }

    public function test_an_unknown_client_or_car_is_not_found(): void
    {
        $this->get('/clients/999999')->assertNotFound();
        $this->get('/cars/999999')->assertNotFound();
        $this->put('/cars/999999/owner', ['client_id' => 1])->assertNotFound();
    }
}
