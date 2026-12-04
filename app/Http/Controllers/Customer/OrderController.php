<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PaymentController;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()->orders()->with('items')->latest('id')->paginate(10);

        return view('customer.orders.index', compact('orders'));
    }

    public function show(Request $request, string $orderNumber, PaymentService $payments)
    {
        // Scoped to the signed-in customer: other people's orders are simply not found.
        $order = $request->user()->orders()->with(['items', 'payments'])->where('order_number', $orderNumber)->firstOrFail();

        // Coming back from the payment popup: this page auto-refreshes, so keep asking Midtrans until it settles.
        if ($request->boolean('checking') && $order->isPending()) {
            PaymentController::syncOpenPayment($order, $payments);
            $order->refresh()->load(['items', 'payments']);
        }

        return view('customer.orders.show', compact('order'));
    }

    public function cancel(Request $request, string $orderNumber, OrderService $orders)
    {
        $order = $request->user()->orders()->where('order_number', $orderNumber)->firstOrFail();

        if (! $orders->release($order)) {
            return back()->withErrors(['order' => 'Pesanan ini sudah tidak bisa dibatalkan.']);
        }

        return redirect()->route('orders.show', $order->order_number)->with('status', 'Pesanan dibatalkan.');
    }
}
