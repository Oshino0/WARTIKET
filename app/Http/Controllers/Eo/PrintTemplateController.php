<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Services\PrintTemplate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PrintTemplateController extends Controller
{
    public function edit(Request $request)
    {
        return view('eo.print-template', ['template' => PrintTemplate::for($request->user()->id)]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'footer' => ['nullable', 'string', 'max:80'],
            'paper' => ['required', Rule::in(array_keys(PrintTemplate::PAPERS))],
            'qr_size' => ['required', 'integer', 'min:120', 'max:220'],
        ]);

        PrintTemplate::save($request->user()->id, [
            'footer' => (string) ($data['footer'] ?? ''),
            'paper' => $data['paper'],
            'qr_size' => (int) $data['qr_size'],
            'show_buyer' => $request->boolean('show_buyer'),
        ]);

        return back()->with('status', 'Tampilan cetak disimpan.');
    }
}
