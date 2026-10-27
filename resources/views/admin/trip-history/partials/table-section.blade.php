{{--
    One Trip History table in its own card. The whole header is the Show / Hide control (Bootstrap
    collapse); the title, count and a short description stay visible while the table is hidden. $open shows it
    from the start, for example while that table is being paged.
--}}
@php
    $panelId = $id.'Table';
    $count = $paginator->total();
@endphp
<section @class(['trip-history-panel card trip-flat-section', 'mb-4' => !($last ?? false)]) id="{{ $id }}" aria-labelledby="{{ $id }}Heading" data-trip-section {{ $marker }}>
    <h2 class="trip-flat-section-heading" id="{{ $id }}Heading">
        <button type="button" @class(['trip-flat-section-toggle', 'collapsed' => !$open]) data-bs-toggle="collapse" data-bs-target="#{{ $panelId }}" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="{{ $panelId }}" data-trip-toggle>
            <span class="trip-flat-section-icon" aria-hidden="true">@include('partials.admin-dashboard-icon', ['name' => $icon])</span>
            <span class="trip-flat-section-text">
                <span class="trip-flat-section-title">{{ $title }} <span class="badge rounded-pill trip-flat-section-count">{{ number_format($count) }} {{ \Illuminate\Support\Str::plural($noun, $count) }}</span></span>
                <span class="trip-flat-section-subtitle">{{ $subtitle }}</span>
            </span>
            <span class="trip-flat-toggle-pill" aria-hidden="true"><span class="trip-flat-toggle-show">Show</span><span class="trip-flat-toggle-hide">Hide</span><span class="trip-flat-toggle-icon"></span></span>
        </button>
    </h2>
    <div @class(['collapse', 'show' => $open]) id="{{ $panelId }}" data-trip-table>
        <div class="trip-flat-section-body">
            <p class="small text-muted mb-3">{{ $intro }}</p>
            @include($table, $tableData)
            {{ $paginator->onEachSide(1)->fragment($id)->links('admin.trip-history.partials.table-pager', ['noun' => $noun, 'label' => $title]) }}
        </div>
    </div>
</section>
