<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Court;
use App\Models\Setting;
use Illuminate\Http\Request;

class PricingController extends Controller
{
    public function edit()
    {
        return view('admin.pricing', [
            'courts' => Court::orderBy('name')->get(),
            'on' => Court::surgeEnabled(),
            'percent' => Court::surgePercent(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'surge_percent' => 'required|integer|min:0|max:100',
        ], [
            'surge_percent.required' => 'Isi persentase kenaikan.',
            'surge_percent.integer' => 'Persentase harus berupa angka bulat.',
            'surge_percent.max' => 'Persentase maksimal 100.',
        ]);

        Setting::put('surge_enabled', $request->boolean('surge_enabled') ? '1' : '0');
        Setting::put('surge_percent', $data['surge_percent']);

        return back()->with('success', 'Pengaturan harga dinamis disimpan.');
    }
}