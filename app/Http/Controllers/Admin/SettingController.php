<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\TreasuryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(TreasuryService $treasury): View
    {
        return view('admin.settings.index', [
            'currency' => Setting::get(Setting::CURRENCY, 'د.ل'),
            'openingBalance' => $treasury->openingBalance(),
            'tvRotate' => (int) Setting::get(Setting::TV_ROTATE_SECONDS, 12),
            'tvRefresh' => (int) Setting::get(Setting::TV_REFRESH_SECONDS, 60),
            'balance' => $treasury->balance(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'currency' => ['required', 'string', 'max:10'],
            'treasury_opening_balance' => ['required', 'numeric', 'min:0'],
            'tv_rotate_seconds' => ['required', 'integer', 'min:5', 'max:120'],
            'tv_refresh_seconds' => ['required', 'integer', 'min:15', 'max:600'],
        ]);

        Setting::put(Setting::CURRENCY, $data['currency']);
        Setting::put(Setting::TREASURY_OPENING_BALANCE, $data['treasury_opening_balance']);
        Setting::put(Setting::TV_ROTATE_SECONDS, $data['tv_rotate_seconds']);
        Setting::put(Setting::TV_REFRESH_SECONDS, $data['tv_refresh_seconds']);

        return back()->with('status', 'تم حفظ الإعدادات');
    }
}
