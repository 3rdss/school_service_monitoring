{{--
    Footer for a Trip History table: which rows are shown, and page buttons that return to the same table.
    Rendered through $paginator->links('admin.trip-history.partials.table-pager', ['noun' => ..., 'label' => ...]).
--}}
@if ($paginator->total() > 0)
    <nav class="trip-flat-pager" aria-label="{{ $label }} pages">
        <p class="trip-flat-pager-summary mb-0">Showing <strong>{{ number_format($paginator->firstItem()) }}–{{ number_format($paginator->lastItem()) }}</strong> of <strong>{{ number_format($paginator->total()) }}</strong> {{ \Illuminate\Support\Str::plural($noun, $paginator->total()) }}@if ($paginator->hasPages())<span class="trip-flat-pager-page">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>@endif</p>
        @if ($paginator->hasPages())
            <ul class="pagination trip-flat-pagination mb-0">
                @if ($paginator->onFirstPage())
                    <li class="page-item disabled" aria-disabled="true"><span class="page-link"><span aria-hidden="true">&lsaquo;</span><span class="trip-flat-page-word" aria-hidden="true">Previous</span><span class="visually-hidden">Previous page</span></span></li>
                @else
                    <li class="page-item"><a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev"><span aria-hidden="true">&lsaquo;</span><span class="trip-flat-page-word" aria-hidden="true">Previous</span><span class="visually-hidden">Previous page</span></a></li>
                @endif
                {{-- Phones show "4 / 10" between Previous and Next instead of the numbered buttons. --}}
                <li class="page-item active trip-flat-page-position" aria-current="page"><span class="page-link"><span class="visually-hidden">Page </span>{{ $paginator->currentPage() }}<span aria-hidden="true"> / </span><span class="visually-hidden"> of </span>{{ $paginator->lastPage() }}</span></li>
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li class="page-item disabled trip-flat-page-gap trip-flat-page-number" aria-disabled="true"><span class="page-link">{{ $element }}</span></li>
                    @else
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <li class="page-item active trip-flat-page-number" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                            @else
                                <li class="page-item trip-flat-page-number"><a class="page-link" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a></li>
                            @endif
                        @endforeach
                    @endif
                @endforeach
                @if ($paginator->hasMorePages())
                    <li class="page-item"><a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next"><span class="trip-flat-page-word" aria-hidden="true">Next</span><span aria-hidden="true">&rsaquo;</span><span class="visually-hidden">Next page</span></a></li>
                @else
                    <li class="page-item disabled" aria-disabled="true"><span class="page-link"><span class="trip-flat-page-word" aria-hidden="true">Next</span><span aria-hidden="true">&rsaquo;</span><span class="visually-hidden">Next page</span></span></li>
                @endif
            </ul>
        @endif
    </nav>
@endif
