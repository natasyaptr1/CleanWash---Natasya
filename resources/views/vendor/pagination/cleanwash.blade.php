@if ($paginator->hasPages())
    <nav class="halaman" aria-label="Halaman">
        <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        <div class="tombol">
            @if ($paginator->onFirstPage())
                <span class="mati">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
            @endif
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
            @else
                <span class="mati">Berikutnya</span>
            @endif
        </div>
    </nav>
@endif
