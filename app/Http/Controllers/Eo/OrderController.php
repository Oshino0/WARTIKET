<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Eo\Concerns\OwnsRecords;
use App\Models\Order;
use App\Models\Product;
use App\Services\EoReport;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    use OwnsRecords;

    public function index(Request $request)
    {
        $eoId = $this->eoId();

        return view('eo.orders.index', [
            'orders' => EoReport::filteredOrders($eoId, $request)->paginate(20)->withQueryString(),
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
        $query = EoReport::filteredOrders($this->eoId(), $request);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads accents correctly
            fputcsv($out, ['No. Pesanan', 'Tanggal', 'Sumber', 'Status', 'Pembeli', 'Email', 'Telepon', 'Event', 'Tiket', 'Hari berlaku', 'Jumlah', 'Harga satuan', 'Subtotal item']);

            $query->chunkById(200, function ($orders) use ($out) {
                foreach ($orders as $order) {
                    foreach ($order->items as $item) {
                        $type = $item->ticketType;
                        fputcsv($out, array_map([self::class, 'safe'], [
                            $order->order_number,
                            $order->created_at->format('Y-m-d H:i'),
                            strtoupper($order->source),
                            $order->label(),
                            $order->buyer_name ?? $order->user?->name,
                            $order->buyer_email ?? $order->user?->email,
                            $order->buyer_phone ?? $order->user?->phone,
                            $item->product_name_snapshot,
                            $item->ticket_type_name_snapshot,
                            match ($type?->pass_type) {
                                'daily' => $type->valid_date?->format('Y-m-d'),
                                'full' => 'Semua hari',
                                default => '',
                            },
                            $item->quantity,
                            (float) $item->unit_price,
                            (float) $item->line_total,
                        ]));
                    }
                }
            });

            fclose($out);
        }, 'pesanan-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralise spreadsheet formula injection from buyer-supplied text. */
    public static function safe(mixed $value): mixed
    {
        return is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)
            ? "'".$value
            : $value;
    }
}
