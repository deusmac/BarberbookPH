<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\User;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function show()
    {
        return view('admin.settings', [
            'theme' => Site::theme(),
            'shop' => Shop::where('is_partner', true)->first(),
            'owners' => User::whereIn('role', ['owner', 'admin'])->orderBy('role')->get(['id', 'name', 'email', 'role']),
            'customers' => User::where('role', 'customer')->count(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'theme' => ['required', Rule::in(array_keys(Site::THEMES))],
            'name' => 'required|string|max:80',
            'area' => 'required|string|max:80',
            'address' => 'nullable|string|max:160',
        ]);
        Site::setTheme($data['theme']);
        Shop::where('is_partner', true)->first()?->update(['name' => $data['name'], 'area' => $data['area'], 'address' => $data['address']]);

        return back()->with('toast', 'Admin settings saved.');
    }
}
