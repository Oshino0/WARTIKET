<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\TicketType;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $eoId = $user->ownerEoId();

        // Field staff only get the operations hub, never financial figures.
        if ($user->isEoStaff()) {
            return view('eo.dashboard', ['stats' => null, 'recent' => collect()]);
        }

        $paid = [Order::PAID, Order::SENT];
        $typeIds = TicketType::withTrashed()->whereHas('product', fn ($q) => $q->withTrashed()->ownedBy($eoId));

        return view('eo.dashboard', [
            'stats' => [
                'revenue' => Order::ownedBy($eoId)->whereIn('status', $paid)->sum('total'),
                'orders' => Order::ownedBy($eoId)->count(),
                'pending' => Order::ownedBy($eoId)->pending()->count(),
                'tickets_sold' => (clone $typeIds)->sum('sold'),
                'products' => Product::ownedBy($eoId)->where('status', Product::PUBLISHED)->count(),
            ],
            'recent' => Order::ownedBy($eoId)->with('user')->latest('id')->limit(8)->get(),
        ]);
    }
}
