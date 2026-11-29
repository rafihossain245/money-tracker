<?php

namespace App\Http\Controllers\Money;

use App\Http\Controllers\Controller;
use App\Models\Money\Category;
use App\Models\Money\Transaction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::owned()->with('children')->whereNull('parent_id')
            ->orderBy('sort_order')->orderBy('name')->get();

        return view('money.categories.index', [
            'title' => 'Categories',
            'monthTotals' => Transaction::owned()
                ->between(now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString())
                ->whereIn('type', Transaction::CATEGORY_TYPES)
                ->groupBy('category_id')
                ->selectRaw('category_id, SUM(amount) as total')
                ->pluck('total', 'category_id'),
            'incomeCategories' => $categories->where('type', 'income')->values(),
            'expenseCategories' => $categories->where('type', 'expense')->values(),
            'allParents' => Category::owned()->whereNull('parent_id')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Category::create($this->validated($request));

        return back()->with('success', 'Category added.');
    }

    public function update(Request $request, Category $category)
    {
        abort_unless($category->user_id === auth()->id(), 404);

        $data = $this->validated($request);

        // A category cannot be filed under itself, and a parent that already has
        // children cannot become a child — that would make a three-level tree.
        if ((int) ($data['parent_id'] ?? 0) === $category->id) {
            $data['parent_id'] = null;
        }

        if (! empty($data['parent_id']) && $category->children()->exists()) {
            return back()->with('error', 'Move or delete the sub-categories first.');
        }

        $category->update($data);

        return back()->with('success', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        abort_unless($category->user_id === auth()->id(), 404);

        // Transactions keep pointing at a soft-deleted category, so reports for
        // past months stay intact; the category just stops being offered.
        if ($category->transactions()->exists()) {
            $category->update(['is_active' => false]);

            return back()->with('info', 'That category is in use, so it was deactivated instead of deleted.');
        }

        $category->children()->update(['parent_id' => null]);
        $category->delete();

        return back()->with('success', 'Category deleted.');
    }

    private function validated(Request $request): array
    {
        $userId = auth()->id();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'parent_id' => [
                'nullable',
                Rule::exists('mm_categories', 'id')->where('user_id', $userId)->whereNull('deleted_at'),
            ],
            'color' => ['nullable', 'string', 'max:20'],
            'icon' => ['nullable', 'string', 'max:40'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
