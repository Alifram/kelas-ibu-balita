@if ($paginator->hasPages())
    <div class="pagination">
        <div class="muted">
            Menampilkan
            {{ $paginator->firstItem() ?? 0 }}
            sampai
            {{ $paginator->lastItem() ?? 0 }}
            dari
            {{ $paginator->total() }} data
        </div>

        <div class="pagination-links">
            @if ($paginator->onFirstPage())
                <span class="btn btn-outline btn-sm disabled">Sebelumnya</span>
            @else
                <a
                    href="{{ $paginator->previousPageUrl() }}"
                    class="btn btn-outline btn-sm"
                >
                    Sebelumnya
                </a>
            @endif

            <span class="badge">
                Halaman {{ $paginator->currentPage() }}
                dari {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    class="btn btn-outline btn-sm"
                >
                    Berikutnya
                </a>
            @else
                <span class="btn btn-outline btn-sm disabled">Berikutnya</span>
            @endif
        </div>
    </div>
@endif
