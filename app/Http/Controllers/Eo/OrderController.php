<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Eo\Concerns\OwnsRecords;
use App\Models\Order;
use App\Models\Product;
use App\Services\EoReport;
use App\Services\StatementExport;
use App\Support\PerPage;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    use OwnsRecords;

    public function index(Request $request)
    {
        $eoId = $this->eoId();

        return view('eo.orders.index', [
            'orders' => EoReport::filteredOrders($eoId, $request)->paginate(PerPage::from($request))->withQueryString(),
            'products' => Product::ownedBy($eoId)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Order $order)
    {
        $this->authorizeOwner($order->eo_id);
        $order->load(['user', 'items.tickets.checkins', 'items.tickets.upgradedFrom', 'items.tickets.upgradedTo', 'items.ticketType.product']);

        return view('eo.orders.show', compact('order'));
    }

    public function export(Request $request): StreamedResponse
    {
        return StatementExport::orders(
            EoReport::filteredOrders($this->eoId(), $request)->with('items.ticketType'),
            false,
        );
    }
}
