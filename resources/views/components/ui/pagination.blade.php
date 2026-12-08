@props(['paginator'])
@if($paginator->hasPages() || $paginator->total() > 0)
<nav {{ $attributes->class(['adm-pagination']) }} aria-label="{{ __('portal.shell.page') }}">
    <p class="adm-pagination-summary">{{ __('portal.shell.pagination_summary', ['from' => $paginator->firstItem() ?? 0, 'to' => $paginator->lastItem() ?? 0, 'total' => $paginator->total()]) }}</p>
    @if($paginator->hasPages())
    <ul class="pagination">
        <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">@if($paginator->onFirstPage())<span class="page-link" aria-disabled="true">{{ __('portal.shell.previous') }}</span>@else<a class="page-link" rel="prev" href="{{ $paginator->previousPageUrl() }}">{{ __('portal.shell.previous') }}</a>@endif</li>
        @php($currentPage = min(max(1, $paginator->currentPage()), $paginator->lastPage()))
        @php($pageNumbers = array_values(array_unique(array_merge([1], range(max(1, $currentPage-1), min($paginator->lastPage(), $currentPage+1)), [$paginator->lastPage()]))))
        @php($previousPage = 0)
        @foreach($pageNumbers as $page)
            @if($page - $previousPage > 1)<li class="page-item disabled adm-pagination-ellipsis"><span class="page-link" aria-hidden="true">…</span></li>@endif
            <li class="page-item {{ $page === $paginator->currentPage() ? 'active' : '' }}">@if($page === $paginator->currentPage())<span class="page-link" aria-current="page" aria-label="{{ __('portal.shell.page') }} {{ $page }}">{{ $page }}</span>@else<a class="page-link" href="{{ $paginator->url($page) }}" aria-label="{{ __('portal.shell.page') }} {{ $page }}">{{ $page }}</a>@endif</li>
            @php($previousPage = $page)
        @endforeach
        <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">@if($paginator->hasMorePages())<a class="page-link" rel="next" href="{{ $paginator->nextPageUrl() }}">{{ __('portal.shell.next') }}</a>@else<span class="page-link" aria-disabled="true">{{ __('portal.shell.next') }}</span>@endif</li>
    </ul>
    @endif
</nav>
@endif
