@if ($object->lastPage() > 1)
    @php
        if ($object->currentPage() > $object->lastPage()) {
            $currentPage = $object->lastPage() + 1;
        } else {
            $currentPage = $object->currentPage();
        }
    @endphp

    <nav class="ds-pagination">
        <div class="ds-pagination__col">
            @if ($currentPage === 1)
                <span class="ds-pagination__link ds-pagination__link--quick ds-pagination__link--disabled">
                    <i class="fas fa-angle-left d-lg-inline"></i>
                    <span class="d-none d-lg-inline">
                        {{ __('common.pagination.previous') }}
                    </span>
                </span>
            @else
                <a class="ds-pagination__link ds-pagination__link--quick" href="{{ $object->url($currentPage - 1) }}">
                    <i class="fas fa-angle-left d-lg-inline"></i>
                    <span class="d-none d-lg-inline">
                        {{ __('common.pagination.previous') }}
                    </span>
                </a>
            @endif
        </div>

        <ul class="ds-pagination__col ds-pagination__col--pages">
            {{-- decide if we're showing first page link separately --}}
            @if ($currentPage > 3)
                <li class="ds-pagination__item">
                    <a class="ds-pagination__link" href="{{ $object->url(1) }}">1</a>
                </li>
            @endif

            @if ($currentPage > 4)
                <li class="ds-pagination__item">
                    <span class="ds-pagination__link">...</span>
                </li>
            @endif

            @foreach(range(max($currentPage - 2, 1), min($currentPage + 2, $object->lastPage())) as $page)
                <li class="ds-pagination__item">
                    @if ($page === $currentPage)
                        <span class="ds-pagination__link ds-pagination__link--active">{{ $page }}</span>
                    @else
                        <a class="ds-pagination__link" href="{{ $object->url($page) }}">{{ $page }}</a>
                    @endif
                </li>
            @endforeach

            {{-- decide if we're showing last page link separately --}}
            {{-- first, see if `...` is needed --}}
            @if (($currentPage + 2) < ($object->lastPage() - 1))
                <li class="ds-pagination__item">
                    <span class="ds-pagination__link">...</span>
                </li>
            @endif

            {{-- see if the link is needed --}}
            @if (($currentPage + 2) < $object->lastPage())
                <li class="ds-pagination__item">
                    <a class="ds-pagination__link" href="{{ $object->url($object->lastPage()) }}">{{ $object->lastPage() }}</a>
                </li>
            @endif
        </ul>

        <div class="ds-pagination__col">
            @if ($currentPage >= $object->lastPage())
                <span class="ds-pagination__link ds-pagination__link--quick ds-pagination__link--disabled">
                    <span class="d-none d-lg-inline">
                        {{ __('common.pagination.next') }}
                    </span>
                    <i class="fas fa-angle-right d-lg-inline"></i>
                </span>
            @else
                <a class="ds-pagination__link ds-pagination__link--quick" href="{{ $object->url($currentPage + 1) }}">
                    <span class="d-none d-lg-inline">
                        {{ __('common.pagination.next') }}
                    </span>
                    <i class="fas fa-angle-right d-lg-inline"></i>
                </a>
            @endif
        </div>
    </nav>
@endif