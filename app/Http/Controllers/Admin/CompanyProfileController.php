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
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'business_description' => ['required', 'string', 'max:500'],
            'address' => ['required', 'string', 'max:2000'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:80'],
            'website' => ['nullable', 'url', 'max:255'],
            'payment_instructions' => ['nullable', 'string', 'max:2000'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $profile = CompanyProfile::query()->first() ?? new CompanyProfile;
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
