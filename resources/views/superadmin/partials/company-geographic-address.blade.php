@php
    $company = $company ?? null;
    $selectedRegion = old('psgc_region_code', $company?->psgc_region_code);
    $selectedProvince = old('psgc_province_code', $company?->psgc_province_code);
    $selectedLocality = old('psgc_city_municipality_code', $company?->psgc_city_municipality_code);
    $selectedBarangay = old('psgc_barangay_code', $company?->psgc_barangay_code);
    $geographyRequired = !$company || (bool) $company->psgc_barangay_code;
@endphp

@if ($company && !$company->psgc_barangay_code && $company->address)
    <div class="alert alert-info border-0 rounded-3 py-3" role="note">
        <strong>Current legacy address:</strong> {{ $company->address }}
        <div class="small mt-1">This remains unchanged until you deliberately complete and submit the official geographic selections below.</div>
    </div>
@endif

<fieldset class="company-form-section p-3 p-md-4 mb-4" data-company-geography
     data-provinces-url="{{ route('superadmin.geography.provinces') }}"
     data-localities-url="{{ route('superadmin.geography.localities') }}"
     data-barangays-url="{{ route('superadmin.geography.barangays') }}"
     data-selected-province="{{ $selectedProvince }}"
     data-selected-locality="{{ $selectedLocality }}"
     data-selected-barangay="{{ $selectedBarangay }}">
    <legend class="float-none w-auto px-2 mb-1 company-form-section-title h5">Official Company Address</legend>
    <div class="company-form-section-kicker company-geography-kicker mb-1">Company Location</div>
    <p class="text-muted small mb-4">Choose each location in order. Province is skipped automatically where it does not apply.</p>
    <div class="row g-3 mb-3">
        <div class="col-12 col-md-6">
            <label for="psgc_region_code" class="form-label">Region @if($geographyRequired)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
            <select name="psgc_region_code" id="psgc_region_code" class="form-select @error('psgc_region_code') is-invalid @enderror" @required($geographyRequired)>
                <option value="">Select Region</option>
                @foreach ($regions as $region)
                    <option value="{{ $region->code }}" @selected($selectedRegion === $region->code)>{{ $region->name }}</option>
                @endforeach
            </select>
            @error('psgc_region_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="psgc_province_code" class="form-label">Province <span class="text-muted">(if applicable)</span></label>
            <select name="psgc_province_code" id="psgc_province_code" class="form-select @error('psgc_province_code') is-invalid @enderror" disabled>
                <option value="">Select a Region first</option>
            </select>
            @error('psgc_province_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="psgc_city_municipality_code" class="form-label">City / Municipality @if($geographyRequired)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
            <select name="psgc_city_municipality_code" id="psgc_city_municipality_code" class="form-select @error('psgc_city_municipality_code') is-invalid @enderror" @required($geographyRequired) disabled>
                <option value="">Select a Province option first</option>
            </select>
            @error('psgc_city_municipality_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="psgc_barangay_code" class="form-label">Barangay @if($geographyRequired)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
            <select name="psgc_barangay_code" id="psgc_barangay_code" class="form-select @error('psgc_barangay_code') is-invalid @enderror" @required($geographyRequired) disabled>
                <option value="">Select a City or Municipality first</option>
            </select>
            @error('psgc_barangay_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="form-text d-flex align-items-center gap-2" data-geography-status aria-live="polite" aria-atomic="true">
        Address will be formatted automatically from your selected location.
    </div>
</fieldset>

@once
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-company-geography]').forEach((root) => {
        const region = root.querySelector('[name="psgc_region_code"]');
        const province = root.querySelector('[name="psgc_province_code"]');
        const locality = root.querySelector('[name="psgc_city_municipality_code"]');
        const barangay = root.querySelector('[name="psgc_barangay_code"]');
        const status = root.querySelector('[data-geography-status]');
        const permitIssuer = document.getElementById('business_permit_issuing_lgu');
        const selected = {
            province: root.dataset.selectedProvince,
            locality: root.dataset.selectedLocality,
            barangay: root.dataset.selectedBarangay,
        };

        const reset = (select, message) => {
            select.innerHTML = `<option value="">${message}</option>`;
            select.disabled = true;
        };
        const showIncompleteStatus = (message = 'Address will be formatted automatically from your selected location.') => {
            status.classList.remove('text-danger', 'text-success');
            status.textContent = message;
        };
        const fill = (select, records, placeholder, value = '') => {
            select.innerHTML = `<option value="">${placeholder}</option>`;
            records.forEach((record) => select.add(new Option(record.name, record.code, false, record.code === value)));
            select.disabled = false;
        };
        const load = async (url, select, loadingText) => {
            reset(select, loadingText);
            root.setAttribute('aria-busy', 'true');
            status.classList.remove('text-danger', 'text-success');
            status.textContent = loadingText;
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Unable to load official geographic records.');
            const records = await response.json();
            root.setAttribute('aria-busy', 'false');
            return records;
        };
        const loadLocalities = async (value = '') => {
            reset(barangay, 'Select a City or Municipality first');
            const url = new URL(root.dataset.localitiesUrl, window.location.origin);
            url.searchParams.set('region_code', region.value);
            if (province.value) url.searchParams.set('province_code', province.value);
            const records = await load(url, locality, 'Loading cities and municipalities...');
            fill(locality, records, records.length ? 'Select City or Municipality' : 'No cities or municipalities found', value);
            syncPermitIssuer();
            status.textContent = records.length ? 'Next, select the City or Municipality.' : 'No City or Municipality is available for this selection.';
        };
        const loadBarangays = async (value = '') => {
            const url = new URL(root.dataset.barangaysUrl, window.location.origin);
            url.searchParams.set('locality_code', locality.value);
            const records = await load(url, barangay, 'Loading barangays...');
            fill(barangay, records, records.length ? 'Select Barangay' : 'No barangays found', value);
            status.textContent = records.length ? 'Address will be formatted automatically after submission.' : 'No Barangays are available for this selection.';
        };
        const loadProvinces = async (value = '', localityValue = '') => {
            reset(locality, 'Select a Province option first');
            reset(barangay, 'Select a City or Municipality first');
            const url = new URL(root.dataset.provincesUrl, window.location.origin);
            url.searchParams.set('region_code', region.value);
            const records = await load(url, province, 'Loading provinces...');
            fill(province, records, 'No province / independent or highly urbanized city', value);
            if (records.length === 0) {
                status.textContent = 'This Region has no Province step. Loading its cities and municipalities...';
                await loadLocalities(localityValue);
                return;
            }
            status.textContent = 'Select a Province, or keep “No province” for NCR/HUC/independent areas.';
        };

        const safely = async (operation) => {
            try { await operation(); }
            catch (error) {
                root.setAttribute('aria-busy', 'false');
                status.classList.add('text-danger');
                status.textContent = `${error.message} Reselect the previous field to retry.`;
            }
        };
        const syncPermitIssuer = () => {
            if (!permitIssuer || !locality.value) return;
            const localityName = locality.options[locality.selectedIndex]?.text?.trim();
            if (!localityName) return;
            if (!permitIssuer.value.trim() || permitIssuer.dataset.autoFilled === 'true') {
                permitIssuer.value = localityName;
                permitIssuer.dataset.autoFilled = 'true';
                permitIssuer.dispatchEvent(new Event('input', { bubbles: true }));
            }
        };
        permitIssuer?.addEventListener('input', (event) => {
            if (event.isTrusted) permitIssuer.dataset.autoFilled = 'false';
        });
        region.addEventListener('change', () => safely(async () => {
            if (region.value) return loadProvinces();
            reset(province, 'Select a Region first');
            reset(locality, 'Select a Province option first');
            reset(barangay, 'Select a City or Municipality first');
            showIncompleteStatus();
        }));
        province.addEventListener('change', () => safely(() => loadLocalities()));
        locality.addEventListener('change', () => safely(async () => {
            syncPermitIssuer();
            if (locality.value) return loadBarangays();
            reset(barangay, 'Select a City or Municipality first');
            showIncompleteStatus('Select a City or Municipality to continue.');
        }));
        barangay.addEventListener('change', () => {
            status.classList.toggle('text-success', Boolean(barangay.value));
            status.textContent = barangay.value
                ? 'Official address selection is complete and will be formatted when saved.'
                : 'Select a Barangay to complete the official address.';
        });

        if (region.value) safely(async () => {
            await loadProvinces(selected.province, selected.locality);
            if (selected.province) await loadLocalities(selected.locality);
            if (selected.locality) await loadBarangays(selected.barangay);
        });
    });
});
</script>
@endonce
