<?php

namespace App\Http\Controllers\Warehouse;

use App\Clients\Views as ClientViews;
use App\Http\Requests\Exit\AnswerRequest;
use App\Http\Requests\Exit\ReturnRequest;
use App\Http\Requests\Exit\SaleRequest;
use App\Http\Requests\Exit\WriteOffRequest;
use App\Models\Part;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\WorkOrderPart;
use App\Models\WriteOff;
use App\Warehouse\Exit\RequestService;
use App\Warehouse\Exit\ReturnService;
use App\Warehouse\Exit\SaleService;
use App\Warehouse\Exit\Views;
use App\Warehouse\Exit\WriteOffService;
use App\Warehouse\Stock\StockQueries;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The warehouse's «Ելք» (W1–W5, `warehouse.exit`): the page with its three tabs and the actions — answer a request, a direct
 * sale, a return, a write-off — each answering back to the page with `flash`. The page is AS-023's; until then an interim
 * page shows the props.
 */
final class ExitController
{
    public const PER_PAGE = 25;

    public const TABS = ['requests', 'sales', 'write-offs'];

    /**
     * W1: `?tab=` requests (the open ones, oldest first, each with its places' free quantity), sales (every sale newest
     * first, and the returns), write-offs (newest first, and the orders' damaged items still to write off). Read on a partial
     * reload: `sale` (`?sale=` — W4's sale with what may come back), `partPlaces` (`?part=` — W3 / W5's places with their free
     * quantity), `clientOptions` (`?client_q=` — W3's client picker).
     */
    public function index(Request $request, StockQueries $stock): Response
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'requests';

        return Inertia::render('Warehouse/Exit', [
            'tab' => $tab,
            'counts' => ['requests' => RequestService::openCount()],
            'requests' => $tab === 'requests' ? $this->requests() : null,
            'sales' => $tab === 'sales' ? Sale::query()->with(['client:id,name', 'workOrder:id,number', 'user:id,name'])
                ->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString()->through(fn (Sale $s) => Views::sale($s)) : null,
            'returns' => $tab === 'sales' ? SaleReturn::query()->with(['client:id,name', 'sale:id,number', 'user:id,name', 'lines'])
                ->orderByDesc('id')->paginate(self::PER_PAGE, ['*'], 'returns_page')->withQueryString()->through(fn (SaleReturn $r) => Views::saleReturn($r)) : null,
            'writeOffs' => $tab === 'write-offs' ? WriteOff::query()->with(['part', 'stock.cell:id,full_code', 'stock.description:id,text', 'user:id,name'])
                ->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString()->through(fn (WriteOff $w) => Views::writeOff($w)) : null,
            'damaged' => $tab === 'write-offs' ? Views::damagedOpen() : null,
            'reasons' => WriteOff::REASONS,
            'sale' => Inertia::optional(fn () => ($s = Sale::query()->find($request->integer('sale'))) ? Views::saleWithLines($s) : null),
            'partPlaces' => Inertia::optional(fn () => ($p = Part::query()->find($request->integer('part')))
                ? ['part' => Views::part($p) + ['sale_price' => $p->sale_price], ...$stock->placesOf($p)] : null),
            'clientOptions' => Inertia::optional(fn () => ClientViews::options((string) $request->query('client_q', ''))),
        ]);
    }

    /** W1 «Հարցումներ»: the open requests, oldest first, paginated, each with its places' free quantity. */
    private function requests(): LengthAwarePaginator
    {
        $page = RequestService::open()->with(['workOrder.client:id,name', 'workOrder.car.model.make', 'part'])
            ->orderBy('work_order_parts.created_at')->orderBy('work_order_parts.id')->paginate(self::PER_PAGE)->withQueryString();

        return $page->setCollection(collect(Views::requests($page->getCollection())));
    }

    /** W2: the places and how many from each — reserved; none is «Չկա». */
    public function answer(AnswerRequest $request, WorkOrderPart $workOrderPart, RequestService $requests): RedirectResponse
    {
        $requests->answer($workOrderPart, $request->picks(), $request->user());

        return Flash::saved($workOrderPart->id);
    }

    /** W3: a direct sale — its number in the answer. */
    public function sell(SaleRequest $request, SaleService $sales): RedirectResponse
    {
        $sale = $sales->sell((int) $request->validated('client_id'), $request->lines(), $request->user());

        return Flash::saved($sale->id, ['number' => $sale->number]);
    }

    /** W4: a return of a sale — its number in the answer. */
    public function giveBack(ReturnRequest $request, ReturnService $returns): RedirectResponse
    {
        $sale = Sale::query()->findOrFail((int) $request->validated('sale_id'));
        $return = $returns->give($sale, $request->lines(), $request->validated('note'), $request->user());

        return Flash::saved($return->id, ['number' => $return->number]);
    }

    /** W5: a write-off from a place or of an order's damaged item. */
    public function writeOff(WriteOffRequest $request, WriteOffService $writeOffs): RedirectResponse
    {
        return Flash::saved($writeOffs->writeOff($request->writeOff(), $request->user())->id);
    }
}
