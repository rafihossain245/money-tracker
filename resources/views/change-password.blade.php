{{-- Opened by any .changePasswordBtn on the page. --}}
<div x-data="{
        open: false,
        busy: false,
        done: false,
        error: '',
        async save(form) {
            this.busy = true;
            this.error = '';
            try {
                const response = await fetch(@js(route('money.change.password')), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                    body: new FormData(form),
                });
                const result = await response.json().catch(() => ({}));
                if (response.status === 429) {
                    this.error = 'অনেকবার চেষ্টা হয়েছে। এক মিনিট পরে আবার করুন।';
                } else if (response.ok && result.success) {
                    this.done = true;
                    form.reset();
                    setTimeout(() => { this.open = false }, 1800);
                } else {
                    this.error = result.message || 'Password বদলানো যায়নি। আবার চেষ্টা করুন।';
                }
            } catch (e) {
                this.error = 'Internet সংযোগ দেখে আবার চেষ্টা করুন।';
            }
            this.busy = false;
        },
    }"
    x-on:click.window="if ($event.target.closest('.changePasswordBtn')) { open = true; done = false; error = '' }">
    <x-money.modal title="Change password" state="open" width="max-w-md">
        @if (auth()->user()->has_password === false)
            {{-- Came in through Google and never chose a password here. --}}
            <div class="space-y-3 text-sm text-slate-700">
                <p>আপনি Google দিয়ে sign in করেন, তাই এখানে আপনার কোনো password নেই। Google-এর password বদলাতে হয় Google-এ গিয়ে।</p>
                <p>Email আর password দিয়েও ঢুকতে চাইলে sign out করে “Forgot password?” চাপুন। Password বসানোর link email-এ যাবে।</p>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-5">
                @csrf
                <button type="submit" class="btn btn-secondary w-full"><i class="fas fa-arrow-right-from-bracket"></i>Sign out</button>
            </form>
        @else
            @php
                $input = 'w-full rounded-lg border border-gray-300 px-3 py-3 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100';
            @endphp
            <form x-on:submit.prevent="save($event.target)" class="space-y-4">
                @foreach (['current_password' => ['Current password', 'current-password'], 'new_password' => ['New password (8+ characters)', 'new-password'], 'new_password_confirmation' => ['Confirm new password', 'new-password']] as $field => [$text, $auto])
                    <div>
                        <label for="password-{{ $field }}" class="mb-1 block text-xs font-semibold text-slate-700">{{ $text }}</label>
                        <input id="password-{{ $field }}" type="password" name="{{ $field }}" required autocomplete="{{ $auto }}"
                            @if ($field !== 'current_password') minlength="8" @endif class="{{ $input }}">
                    </div>
                @endforeach

                <p x-show="error" x-cloak x-text="error" role="alert" class="text-sm text-rose-700"></p>
                <p x-show="done" x-cloak role="status" class="text-sm font-semibold text-brand-800">Password বদলানো হয়েছে। অন্য device থেকে sign out হয়ে গেছে।</p>

                <button type="submit" x-bind:disabled="busy"
                    class="w-full rounded-lg bg-brand-700 py-3 text-sm font-semibold text-white hover:bg-brand-800 disabled:opacity-60">
                    <span x-text="busy ? 'Saving…' : 'Change password'">Change password</span>
                </button>
            </form>
        @endif
    </x-money.modal>
</div>
