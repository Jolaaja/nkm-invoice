<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class CompanyProfileController extends Controller
{
    public function edit(): View
    {
        return view('admin.company.edit', [
            'profile' => CompanyProfile::query()->first() ?? new CompanyProfile,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $profile = CompanyProfile::query()->first() ?? new CompanyProfile;
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'business_description' => ['required', 'string', 'max:500'],
            'address' => ['required', 'string', 'max:2000'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:80'],
            'website' => ['nullable', 'url', 'max:255'],
            'payment_instructions' => ['nullable', 'string', 'max:2000'],
            'tax_id' => ['nullable', 'string', 'max:40'],
            'business_registration_number' => ['nullable', 'string', 'max:40'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'bank_account_number' => ['nullable', 'string', 'max:80'],
            'bank_account_name' => ['nullable', 'string', 'max:160'],
            'invoice_number_prefix' => ['sometimes', 'required', 'string', 'max:40', 'regex:/^[A-Za-z0-9](?:[A-Za-z0-9._\\/-]*[A-Za-z0-9])?$/'],
            'invoice_number_padding' => ['sometimes', 'required', 'integer', 'min:1', 'max:10'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $validated['invoice_number_prefix'] = trim($validated['invoice_number_prefix'] ?? $profile->invoice_number_prefix ?: 'NKM/INV', '/');
        $validated['invoice_number_padding'] = $validated['invoice_number_padding'] ?? $profile->invoice_number_padding ?: 4;

        $oldLogo = $profile->logo_path;
        $profile->fill(collect($validated)->except('logo')->all());

        if ($request->hasFile('logo')) {
            $storedPath = $request->file('logo')->store('company', 'public');

            if ($storedPath === false) {
                throw new RuntimeException('Logo perusahaan gagal disimpan.');
            }

            $profile->logo_path = $storedPath;
        }

        $profile->save();

        if ($oldLogo && $oldLogo !== $profile->logo_path) {
            Storage::disk('public')->delete($oldLogo);
        }

        return back()->with('status', 'Profil perusahaan berhasil disimpan.');
    }
}
