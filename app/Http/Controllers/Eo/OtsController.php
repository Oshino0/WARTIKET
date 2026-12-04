<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Eo\Concerns\OwnsRecords;
use App\Models\Order;
use App\Models\Product;
use App\Models\TicketType;
use App\Services\OtsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OtsController extends Controller
{
    use OwnsRecords;

    public function index(Request $request)
    {
        $eoId = $this->eoId();
        $user = $request->user();

        $products = Product::ownedBy($eoId)->visible()->upcoming()->orderBy('start_at')->get();
        $product = $products->firstWhere('id', (int) $request->query('product_id')) ?? $products->first();

        $types = collect();
        $days = collect();
        $day = null;

        if ($product) {
            $today = now()->startOfDay();
            $all = $product->ticketTypes()->where('status', TicketType::ACTIVE)->orderBy('valid_date')->orderBy('price')->get()
                ->reject(fn ($t) => $t->pass_type === TicketType::DAILY && $t->valid_date?->lt($today));

            $days = $all->where('pass_type', TicketType::DAILY)->pluck('valid_date')->map->format('Y-m-d')->unique()->values();
            $day = $request->query('day');
            if ($product->is_multi_day && ! $day) {
                $day = $days->contains($today->format('Y-m-d')) ? $today->format('Y-m-d') : $days->first();
            }

            $types = $all->filter(fn ($t) => ! $product->is_multi_day
                || $t->pass_type === TicketType::FULL
                || $t->valid_date?->format('Y-m-d') === $day)->values();
        }

        $recent = Order::ownedBy($eoId)->where('source', 'ots')
            ->when($user->isEoStaff(), fn ($q) => $q->where('sold_by', $user->id))
            ->with('items')->latest('id')->limit(8)->get();

        return view('eo.ots.index', [
            'products' => $products,
            'product' => $product,
            'types' => $types,
            'days' => $days,
            'day' => $day,
            'recent' => $recent,
            'methods' => OtsService::METHODS,
        ]);
    }

    public function store(Request $request, OtsService $ots)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:30'],
            'items.*' => ['nullable', 'integer', 'min:0', 'max:500'],
            'buyer_name' => ['required', 'string', 'max:100'],
            'buyer_phone' => ['nullable', 'string', 'max:30', 'required_without:buyer_email'],
            'buyer_email' => ['nullable', 'email', 'max:150', 'required_without:buyer_phone'],
            'payment_method' => ['required', Rule::in(array_keys(OtsService::METHODS))],
            'cash_received' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'auto_checkin' => ['nullable', 'boolean'],
        ], [
            'buyer_phone.required_without' => 'Isi nomor WhatsApp atau email pengunjung.',
            'buyer_email.required_without' => 'Isi nomor WhatsApp atau email pengunjung.',
        ]);

        $result = $ots->sell(
            $request->user(),
            $data['items'],
            ['name' => $data['buyer_name'], 'phone' => $data['buyer_phone'] ?? null, 'email' => $data['buyer_email'] ?? null],
            $data['payment_method'],
            $request->boolean('auto_checkin'),
            isset($data['cash_received']) ? (float) $data['cash_received'] : null,
        );

        $notice = match ($result['email']) {
            'sent' => ' E-tiket dikirim ke email.',
            'failed' => ' Email e-tiket gagal terkirim; cetak struk atau kirim ulang dari halaman ini.',
            default => '',
        };

        return redirect()->route('eo.ots.receipt', $result['order'])->with('status', 'Penjualan berhasil dicatat.'.$notice);
    }

    public function receipt(Order $order)
    {
        $this->authorizeOtsOrder($order);
        $order->load(['items.tickets', 'items.ticketType.product', 'payments']);

        return view('eo.ots.receipt', compact('order'));
    }

    public function email(Order $order, OtsService $ots)
    {
        $this->authorizeOtsOrder($order);
        abort_if(blank($order->buyer_email), 422, 'Pesanan ini tidak memiliki email.');

        return back()->with('status', $ots->sendEmail($order) === 'sent' ? 'E-tiket dikirim ulang.' : 'Email gagal terkirim. Periksa pengaturan email.');
    }

    private function authorizeOtsOrder(Order $order): void
    {
        $this->authorizeOwner($order->eo_id);
        abort_unless(in_array($order->source, ['ots', 'upgrade'], true), 404);
        // Gate staff only reopen their own sales; the EO sees everything.
        abort_if(auth()->user()->isEoStaff() && $order->sold_by !== auth()->id(), 404);
    }
}
