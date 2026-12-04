<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Eo\Concerns\OwnsRecords;
use App\Models\TicketCheckin;
use App\Services\ScanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScanController extends Controller
{
    use OwnsRecords;

    public function index()
    {
        $eoId = $this->eoId();

        return view('eo.scan.index', [
            'todayCount' => TicketCheckin::whereDate('checkin_date', now()->toDateString())
                ->whereHas('ticket.orderItem.order', fn ($o) => $o->where('eo_id', $eoId))
                ->count(),
        ]);
    }

    public function check(Request $request, ScanService $scanner): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:100']]);

        return response()->json($scanner->check($request->user(), $data['code'], $request->userAgent()));
    }
}
