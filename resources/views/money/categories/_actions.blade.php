{{-- Edit and delete buttons, shared by parent rows and child rows. --}}
<div class="flex items-center gap-1 shrink-0">
    <button type="button"
        x-on:click="openEdit(@js([
            'id' => $category->id,
            'name' => $category->name,
            'type' => $category->type,
            'parent_id' => $category->parent_id ?? '',
            'color' => $category->displayColor(),
            'sort_order' => $category->sort_order,
            'is_active' => (bool) $category->is_active,
        ]))"
        class="w-7 h-7 rounded-lg text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 flex items-center justify-center"
        title="Edit" aria-label="Edit {{ $category->name }}"><i class="fas fa-pen text-[11px]"></i></button>

    <form method="POST" action="{{ route('money.categories.destroy', $category) }}" data-confirm-delete
        data-confirm-delete-message="Categories already used by an entry are deactivated instead of deleted.">
        @csrf @method('DELETE')
        <button type="submit"
            class="w-7 h-7 rounded-lg text-gray-500 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center"
            title="Delete" aria-label="Delete {{ $category->name }}"><i class="fas fa-trash text-[11px]"></i></button>
    </form>
</div>
