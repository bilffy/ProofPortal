{{-- Server-side links version of the shared pager (see proofing-pager.css); matches livewire/school-list pagination. --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="proofing-pager">
        @if ($paginator->onFirstPage())
            <button type="button" class="pg-btn pg-nav" disabled><i class="fa fa-angle-left"></i> Prev</button>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="pg-btn pg-nav"><i class="fa fa-angle-left"></i> Prev</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pg-gap">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="pg-btn is-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="pg-btn">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="pg-btn pg-nav">Next <i class="fa fa-angle-right"></i></a>
        @else
            <button type="button" class="pg-btn pg-nav" disabled>Next <i class="fa fa-angle-right"></i></button>
        @endif
    </nav>
@endif
