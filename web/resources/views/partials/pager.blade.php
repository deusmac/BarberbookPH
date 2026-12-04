@if ($rows->hasPages())
<div class="row sp" style="margin-top:12px">
    <span class="small muted">Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }} ({{ $rows->total() }} total)</span>
    <span class="row">
        @if ($rows->previousPageUrl())<a class="btn secondary sm" href="{{ $rows->previousPageUrl() }}">Previous</a>@endif
        @if ($rows->nextPageUrl())<a class="btn secondary sm" href="{{ $rows->nextPageUrl() }}">Next</a>@endif
    </span>
</div>
@endif
