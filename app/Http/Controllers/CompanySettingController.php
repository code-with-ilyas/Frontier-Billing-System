<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use Illuminate\Http\Request;

class CompanySettingController extends Controller
{
    public function edit()
    {
        $settings = CompanySetting::current();

        return view('settings.edit', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'business_name' => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'bill_footer' => 'nullable|string|max:255',
        ]);

        CompanySetting::current()->update($validated);
        CompanySetting::forgetCurrent();

        return redirect()->route('settings.edit')
            ->with('success', 'Company settings saved. New details now appear on all prints.');
    }
}
