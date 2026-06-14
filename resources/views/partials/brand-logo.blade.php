@php
    $logoSize = $size ?? 40;
    $logoClass = trim('school-service-monitoring-logo ' . ($class ?? ''));
@endphp
<img
    src="{{ asset('images/school-service-monitoring-logo-web.png') }}"
    alt="{{ $alt ?? 'School Service Monitoring' }}"
    class="{{ $logoClass }}"
    width="{{ $logoSize }}"
    height="{{ $logoSize }}"
    style="width: {{ $logoSize }}px; height: {{ $logoSize }}px; object-fit: contain; display: block;"
    loading="{{ $loading ?? 'eager' }}"
    decoding="async"
>
