<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function show()
    {
        return view('owner.settings', ['theme' => Site::theme()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['theme' => ['required', Rule::in(array_keys(Site::THEMES))]]);
        Site::setTheme($data['theme']);

        return back()->with('toast', 'Website look updated for everyone.');
    }
}
