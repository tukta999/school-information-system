@if ($paginator->hasPages())
    @php
        $currentPage = $paginator->currentPage();
        $lastPage = $paginator->lastPage();
        $pageNumbers = collect([1, $lastPage])
            ->merge(range(max(1, $currentPage - 2), min($lastPage, $currentPage + 2)))
            ->unique()
            ->sort()
            ->values();
        $previousRenderedPage = null;
    @endphp

    <nav class="sis-pagination" role="navigation" aria-label="การแบ่งหน้ารายการ">
        <div class="sis-pagination-meta">
            <span class="sis-pagination-range">
                แสดง <strong>{{ number_format($paginator->firstItem()) }}–{{ number_format($paginator->lastItem()) }}</strong>
                จากทั้งหมด <strong>{{ number_format($paginator->total()) }}</strong> รายการ
            </span>
            <span class="sis-pagination-page-info">
                หน้า <strong>{{ number_format($currentPage) }}</strong> / {{ number_format($lastPage) }}
            </span>
        </div>

        <ul class="pagination sis-pagination-pages">
            @if ($paginator->onFirstPage())
                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link" aria-hidden="true">
                        <i class="bi bi-chevron-left"></i>
                    </span>
                </li>
            @else
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="หน้าก่อนหน้า">
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </a>
                </li>
            @endif

            @foreach ($pageNumbers as $page)
                @if ($previousRenderedPage !== null && $page > $previousRenderedPage + 1)
                    <li class="page-item disabled sis-pagination-ellipsis" aria-hidden="true">
                        <span class="page-link">…</span>
                    </li>
                @endif

                @php
                    $isCurrentPage = $page === $currentPage;
                    $isEdgePage = $page === 1 || $page === $lastPage;
                    $isDistantPage = abs($page - $currentPage) > 1;
                @endphp
                <li class="page-item sis-pagination-page {{ $isCurrentPage ? 'active' : '' }} {{ $isEdgePage ? 'is-edge' : '' }} {{ $isDistantPage ? 'is-distant' : '' }}"
                    @if ($isCurrentPage) aria-current="page" @endif>
                    @if ($isCurrentPage)
                        <span class="page-link">{{ number_format($page) }}</span>
                    @else
                        <a class="page-link" href="{{ $paginator->url($page) }}" aria-label="ไปหน้าที่ {{ $page }}">
                            {{ number_format($page) }}
                        </a>
                    @endif
                </li>

                @php $previousRenderedPage = $page; @endphp
            @endforeach

            @if ($paginator->hasMorePages())
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="หน้าถัดไป">
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </a>
                </li>
            @else
                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link" aria-hidden="true">
                        <i class="bi bi-chevron-right"></i>
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
