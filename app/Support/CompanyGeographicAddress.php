<?php

namespace App\Support;

use App\Models\PsgcPlace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CompanyGeographicAddress
{
    public static function validate(Request $request): array
    {
        $validator = Validator::make($request->all(), [
            'psgc_region_code' => ['required', 'regex:/^\d{10}$/', Rule::exists('psgc_places', 'code')->where('is_active', true)],
            'psgc_province_code' => ['nullable', 'regex:/^\d{10}$/', Rule::exists('psgc_places', 'code')->where('is_active', true)],
            'psgc_city_municipality_code' => ['required', 'regex:/^\d{10}$/', Rule::exists('psgc_places', 'code')->where('is_active', true)],
            'psgc_barangay_code' => ['required', 'regex:/^\d{10}$/', Rule::exists('psgc_places', 'code')->where('is_active', true)],
        ], [
            'psgc_region_code.required' => 'Please select a Region.',
            'psgc_province_code.exists' => 'The selected Province is no longer valid.',
            'psgc_city_municipality_code.required' => 'Please select a City or Municipality.',
            'psgc_barangay_code.required' => 'Please select a Barangay.',
        ]);

        $validator->after(function ($validator) use ($request): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $places = PsgcPlace::query()->whereIn('code', array_filter([
                $request->input('psgc_region_code'),
                $request->input('psgc_province_code'),
                $request->input('psgc_city_municipality_code'),
                $request->input('psgc_barangay_code'),
            ]))->get()->keyBy('code');

            $region = $places->get($request->input('psgc_region_code'));
            $province = $places->get($request->input('psgc_province_code'));
            $locality = $places->get($request->input('psgc_city_municipality_code'));
            $barangay = $places->get($request->input('psgc_barangay_code'));

            if ($region?->geographic_level !== 'region') {
                $validator->errors()->add('psgc_region_code', 'The selected Region is invalid.');
                return;
            }
            if ($province && ($province->geographic_level !== 'province' || $province->parent_code !== $region->code)) {
                $validator->errors()->add('psgc_province_code', 'The selected Province does not belong to the selected Region.');
            }
            if (!$locality || !in_array($locality->geographic_level, ['city', 'municipality'], true)) {
                $validator->errors()->add('psgc_city_municipality_code', 'The selected City or Municipality is invalid.');
                return;
            }

            $expectedLocalityParent = $province?->code ?? $region->code;
            if ($locality->parent_code !== $expectedLocalityParent) {
                $validator->errors()->add('psgc_city_municipality_code', 'The selected City or Municipality does not match the selected Region and Province.');
            }

            if (!$barangay || $barangay->geographic_level !== 'barangay') {
                $validator->errors()->add('psgc_barangay_code', 'The selected Barangay is invalid.');
                return;
            }

            $validParentCodes = [$locality->code];
            $validParentCodes = array_merge($validParentCodes, PsgcPlace::query()
                ->where('parent_code', $locality->code)
                ->where('geographic_level', 'submunicipality')
                ->pluck('code')->all());
            if (!in_array($barangay->parent_code, $validParentCodes, true)) {
                $validator->errors()->add('psgc_barangay_code', 'The selected Barangay does not belong to the selected City or Municipality.');
            }
        });

        $validated = $validator->validate();
        $places = PsgcPlace::query()->whereIn('code', array_filter(array_values($validated)))->get()->keyBy('code');
        $parts = [
            $places[$validated['psgc_barangay_code']]->name,
            $places[$validated['psgc_city_municipality_code']]->name,
        ];
        if (!empty($validated['psgc_province_code'])) {
            $parts[] = $places[$validated['psgc_province_code']]->name;
        }
        $parts[] = $places[$validated['psgc_region_code']]->name;
        $validated['address'] = implode(', ', $parts);

        return $validated;
    }
}
