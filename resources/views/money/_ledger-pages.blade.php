{{-- Laravel's own page links. Needs $visible, a paginator. --}}
@if ($visible->hasPages())
    <div class="border-t border-gray-200 px-4 py-3">{{ $visible->links() }}</div>
@endif
