{{-- Edit and delete buttons, shared by parent rows and child rows. --}}
<div class="flex shrink-0 items-center">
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
        class="icon-btn"
        title="Edit" aria-label="Edit {{ $category->name }}"><i class="fas fa-pen text-sm"></i></button>

    <form method="POST" action="{{ route('money.categories.destroy', $category) }}" data-confirm-delete="লেনদেনে ব্যবহার হলে মোছে না, বন্ধ হয়ে যায়।">
        @csrf @method('DELETE')
        <button type="submit"
            class="icon-btn hover:text-rose-700"
            title="Delete" aria-label="Delete {{ $category->name }}"><i class="fas fa-trash text-sm"></i></button>
    </form>
</div>
