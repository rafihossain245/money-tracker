{{-- Rejecting asks for the reason here, so the rows stay clear and one tap cannot
     do it. The page holds `rejecting` in its x-data. --}}
<x-money.modal state="rejecting" title="Payment reject করবেন?" width="max-w-md">
    <form method="POST" x-ref="reject" x-bind:action="rejecting.action" class="space-y-4" onsubmit="this.querySelector('[type=submit]').disabled = true">
        @csrf
        <p class="break-words text-sm text-slate-600">
            <span class="block text-base font-semibold text-slate-900" x-text="rejecting.name"></span>
            <span x-text="rejecting.what"></span>
        </p>
        <div>
            <label for="admin_note" class="field-label">কারণ</label>
            <input id="admin_note" name="admin_note" maxlength="255" placeholder="যেমন: TrxID মেলেনি" aria-describedby="admin_note_help" class="field">
            <p id="admin_note_help" class="mt-1 text-sm text-slate-600">গ্রাহক এটা তাঁর Subscription পাতায় দেখতে পাবেন।</p>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <button type="button" x-on:click="rejecting = false" class="btn btn-secondary">থাক</button>
            <button type="submit" class="btn btn-danger">Reject</button>
        </div>
    </form>
</x-money.modal>
