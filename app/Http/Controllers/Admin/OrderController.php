<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderVerificationService;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $orders = Order::with(['user', 'items', 'payments.withdrawals'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('source'), fn ($q, $s) => $q->where('source', $s))
            ->when($request->boolean('review'), fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('needs_review', true)))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($matches) use ($search): void {
                    $matches->where('order_number', 'like', "%$search%")
                        ->orWhere('buyer_name', 'like', "%$search%")
                        ->orWhere('buyer_email', 'like', "%$search%")
                        ->orWhere('buyer_phone', 'like', "%$search%")
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%$search%")
                            ->orWhere('email', 'like', "%$search%"));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders.index', compact('orders', 'search'));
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
