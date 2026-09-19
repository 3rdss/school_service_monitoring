<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PsgcPlace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PsgcController extends Controller
{
    public function provinces(Request $request): JsonResponse
    {
        $data = $request->validate(['region_code' => ['required', Rule::exists('psgc_places', 'code')->where('geographic_level', 'region')->where('is_active', true)]]);
        return response()->json(PsgcPlace::query()->where('parent_code', $data['region_code'])
            ->where('geographic_level', 'province')->where('is_active', true)->orderBy('name')->get(['code', 'name']));
    }

    public function localities(Request $request): JsonResponse
    {
        $data = $request->validate([
            'region_code' => ['required', Rule::exists('psgc_places', 'code')->where('geographic_level', 'region')->where('is_active', true)],
            'province_code' => ['nullable', Rule::exists('psgc_places', 'code')->where('geographic_level', 'province')->where('is_active', true)],
        ]);
        if (!empty($data['province_code']) && !PsgcPlace::query()
            ->where('code', $data['province_code'])->where('parent_code', $data['region_code'])->exists()) {
            throw ValidationException::withMessages([
                'province_code' => 'The selected Province does not belong to the selected Region.',
            ]);
        }
        $parentCode = $data['province_code'] ?? $data['region_code'];
        return response()->json(PsgcPlace::query()->where('parent_code', $parentCode)
            ->whereIn('geographic_level', ['city', 'municipality'])->where('is_active', true)->orderBy('name')->get(['code', 'name']));
    }

    public function barangays(Request $request): JsonResponse
    {
        $data = $request->validate(['locality_code' => ['required', Rule::exists('psgc_places', 'code')->whereIn('geographic_level', ['city', 'municipality'])->where('is_active', true)]]);
        $parents = PsgcPlace::query()->where('parent_code', $data['locality_code'])
            ->where('geographic_level', 'submunicipality')->where('is_active', true)->pluck('code')->prepend($data['locality_code']);
        return response()->json(PsgcPlace::query()->whereIn('parent_code', $parents)
            ->where('geographic_level', 'barangay')->where('is_active', true)->orderBy('name')->get(['code', 'name']));
    }
}
