<?php

namespace App\Http\Requests\Money;

use App\Models\Money\Category;
use App\Models\Money\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Which fields matter depends entirely on `type`: a transfer needs two accounts
 * and no category, a lend needs a person, an expense needs neither. The rules
 * below encode that, and every foreign key is checked against the signed-in
 * person's own rows so a guessed id cannot reach someone else's data.
 */
class TransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        $ownedBy = fn (string $table) => Rule::exists($table, 'id')
            ->where('user_id', $userId)
            ->whereNull('deleted_at');

        $type = $this->input('type');
        $needsPerson = in_array($type, Transaction::PERSON_TYPES, true);

        return [
            'type' => ['required', Rule::in(array_keys(Transaction::TYPES))],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'fee' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'vat' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'txn_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:txn_date'],
            'title' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'reference' => ['nullable', 'string', 'max:255'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],

            'account_id' => ['required', $ownedBy('mm_accounts')],

            'to_account_id' => [
                $type === 'transfer' ? 'required' : 'nullable',
                'different:account_id',
                $ownedBy('mm_accounts'),
            ],

            // A name typed on the form stands in for picking one.
            'new_category' => ['nullable', 'string', 'max:120'],
            'new_person' => ['nullable', 'string', 'max:120'],

            'category_id' => [
                'nullable',
                Rule::requiredIf(fn () => in_array($type, Transaction::CATEGORY_TYPES, true) && ! $this->filled('new_category')),
                $ownedBy('mm_categories'),
            ],

            'person_id' => [
                $needsPerson && ! $this->filled('new_person') ? 'required' : 'nullable',
                $ownedBy('mm_people'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'to_account_id.required' => 'Choose the account the money is going to.',
            'to_account_id.different' => 'A transfer needs two different accounts.',
            'person_id.required' => 'Choose the person this money moved to or from.',
            'category_id.required' => 'Choose a category.',
            'account_id.required' => 'Choose which account this money moved through.',
        ];
    }

    /**
     * Fields that do not apply to the chosen type are blanked rather than
     * rejected, so switching type in the form never leaves a stale id behind.
     */
    protected function prepareForValidation(): void
    {
        $type = $this->input('type');

        $newCategory = in_array($type, Transaction::CATEGORY_TYPES, true) ? $this->input('new_category') : null;
        $newPerson = in_array($type, Transaction::PERSON_TYPES, true) ? $this->input('new_person') : null;

        $this->merge([
            'new_category' => $newCategory,
            'new_person' => $newPerson,
            // Only money lent or borrowed is expected back.
            'due_date' => in_array($type, ['lend', 'borrow'], true) ? $this->input('due_date') : null,
            'fee' => $this->filled('fee') ? $this->input('fee') : 0,
            'vat' => $this->filled('vat') ? $this->input('vat') : 0,
            'to_account_id' => $type === 'transfer' ? $this->input('to_account_id') : null,
            'category_id' => in_array($type, Transaction::CATEGORY_TYPES, true) && ! $newCategory ? $this->input('category_id') : null,
            'person_id' => in_array($type, Transaction::PERSON_TYPES, true) && ! $newPerson ? $this->input('person_id') : null,
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            // An income filed under an expense category (or the reverse) would
            // quietly poison every report, so it is caught here.
            $type = $this->input('type');
            $categoryId = $this->input('category_id');

            if (! $categoryId || ! in_array($type, Transaction::CATEGORY_TYPES, true)) {
                return;
            }

            $categoryType = Category::whereKey($categoryId)->value('type');

            if ($categoryType && $categoryType !== $type) {
                $validator->errors()->add('category_id', "That is a {$categoryType} category — pick a {$type} one.");
            }
        });
    }
}
