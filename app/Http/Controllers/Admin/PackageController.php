<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.packages.index', [
            'packages' => Package::withCount('movies')->orderBy('seats_count')->get(),
            'editing' => $request->filled('edit') ? Package::find($request->query('edit')) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Package::create($this->validated($request));

        return back()->with('status', 'تمت إضافة الباقة');
    }

    public function update(Request $request, Package $package): RedirectResponse
    {
        $package->update($this->validated($request));

        return redirect()->route('admin.packages.index')->with('status', 'تم تحديث الباقة');
    }

    public function destroy(Package $package): RedirectResponse
    {
        if ($package->bookings()->exists()) {
            return back()->with('error', 'لا يمكن حذف باقة مرتبطة بحجوزات');
        }

        $package->movies()->detach();
        $package->delete();

        return back()->with('status', 'تم حذف الباقة');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'seats_count' => ['required', 'integer', 'min:1', 'max:20'],
            'includes' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
