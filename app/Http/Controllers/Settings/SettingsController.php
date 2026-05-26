<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class SettingsController extends Controller
{
    public function general()
    {
        $settings = Cache::get('settings.general', [
            'company_name' => config('app.name'),
            'timezone' => config('app.timezone'),
            'currency' => 'IDR',
            'low_stock_threshold' => 0,
        ]);

        return Inertia::render('Settings/General', [
            'settings' => $settings,
            'timezones' => [
                'Asia/Jakarta',
                'Asia/Makassar',
                'Asia/Jayapura',
            ],
            'currencies' => [
                ['code' => 'IDR', 'label' => 'Rupiah (IDR)'],
                ['code' => 'USD', 'label' => 'US Dollar (USD)'],
            ],
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:120',
            'timezone' => 'required|string',
            'currency' => 'required|string|size:3',
            'low_stock_threshold' => 'required|integer|min:0',
        ]);

        Cache::put('settings.general', $validated, now()->addDays(30));

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }
}
