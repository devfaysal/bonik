<?php

namespace App\Http\Controllers;

use App\Models\BusinessLogo;
use App\Models\BusinessSetting;
use App\Models\Invoice;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BusinessSettingsController extends Controller
{
    public function edit(BusinessSetting $business): View
    {
        return view('settings.business', ['business' => $business, 'timezones' => DateTimeZone::listIdentifiers()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'currency' => ['required', 'string', 'regex:/^[A-Za-z]{3}$/'],
            'locale' => ['sometimes', 'required', Rule::in(array_keys(BusinessSetting::LANGUAGES))],
            'timezone' => ['required', 'timezone'],
            'logo' => ['nullable', 'prohibited_if:remove_logo,1', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024', 'dimensions:max_width=2048,max_height=2048'],
            'remove_logo' => ['sometimes', 'boolean'],
        ]);
        $attributes['currency'] = strtoupper($attributes['currency']);

        $locale = DB::transaction(function () use ($request, $attributes) {
            $business = BusinessSetting::lockForUpdate()->findOrFail(BusinessSetting::WORKSPACE_ID);
            $previousLogo = $business->logo_id;
            $business->fill(collect($attributes)->except(['logo', 'remove_logo'])->all());

            if ($file = $request->file('logo')) {
                $business->logo_id = BusinessLogo::create([
                    'mime_type' => $file->getMimeType(),
                    'encoded_image' => base64_encode($file->get()),
                ])->id;
            } elseif ($request->boolean('remove_logo')) {
                $business->logo_id = null;
            }
            $business->save();

            if ($previousLogo && $previousLogo !== $business->logo_id && ! Invoice::where('seller_logo_id', $previousLogo)->exists()) {
                BusinessLogo::destroy($previousLogo);
            }

            return $business->locale;
        }, attempts: 3);

        app()->forgetInstance(BusinessSetting::class);

        return to_route('settings.business')->with('status', __('Business settings saved.', [], $locale));
    }

    public function logo(BusinessLogo $logo): Response
    {
        return response(base64_decode($logo->encoded_image), 200, [
            'Content-Type' => $logo->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
