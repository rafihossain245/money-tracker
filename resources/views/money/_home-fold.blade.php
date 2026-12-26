{{-- One chart on the home page: behind its title on a phone, in the open on a wide
     screen. Needs $id, $title, $place, $link as [text, address], and $body, the
     view that draws it. --}}
<section x-data="{ open: false }"
    class="{{ $place }} max-lg:overflow-hidden max-lg:rounded-2xl max-lg:border max-lg:border-gray-200 max-lg:bg-white">
    <h2 class="lg:hidden">
        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-expanded="false" aria-controls="{{ $id }}"
            class="flex min-h-12 w-full items-center justify-between gap-3 px-4 text-left text-sm font-semibold text-slate-800 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-700">
            {{ $title }}
            <i class="fas fa-chevron-down text-xs text-slate-500 transition-transform" x-bind:class="{ 'rotate-180': open }" aria-hidden="true"></i>
        </button>
    </h2>
    <div class="section-head max-lg:hidden">
        <h2>{{ $title }}</h2>
        <a href="{{ $link[1] }}" class="section-link">{{ $link[0] }}</a>
    </div>
    <div id="{{ $id }}" x-bind:class="{ 'max-lg:hidden': ! open }"
        class="p-4 max-lg:hidden max-lg:border-t max-lg:border-gray-100 lg:rounded-2xl lg:border lg:border-gray-200 lg:bg-white">
        @include($body)
    </div>
</section>
