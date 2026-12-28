<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderVerificationService;
use App\Services\RefundService;
use App\Services\StatementExport;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';

        $orders = $this->filtered($request)
            ->paginate(PerPage::from($request))
            ->withQueryString();

        return view('admin.orders.index', compact('orders', 'search'));
    }

    public function export(Request $request): StreamedResponse
    {
        return StatementExport::orders($this->filtered($request)->with(['eo', 'items.ticketType']), true);
    }

    /** Filter yang sama untuk tabel dan ekspor CSV. */
    private function filtered(Request $request)
    {
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';

        return Order::with(['user', 'items.tickets', 'payments'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('source'), fn ($q, $s) => $q->where('source', $s))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->boolean('review'), fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('needs_review', true)))
            ->search($search)
            ->latest('id');
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'items.tickets', 'items.ticketType.product']);

        return view('admin.orders.show', compact('order'));
    }

    public function resend(Order $order, OrderVerificationService $verification): RedirectResponse
    {
        $verification->resend($order);

        return redirect()->route('admin.orders.show', $order)->with('status', 'E-tiket berhasil dikirim ulang.');
    }

    public function refund(Order $order, RefundService $refunds): RedirectResponse
    {
        $refunds->refund($order);

        return redirect()->route('admin.orders.show', $order)
            ->with('status', 'Refund dicatat dan tiket dibatalkan. Transfer dananya ke pembeli, lalu cek permintaan withdraw EO yang masih menunggu.');
    }
}
