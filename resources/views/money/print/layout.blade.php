{{-- Every printable page. Styles live in resources/css/app.css under .print-page. --}}
@php $holder = auth()->user(); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="print-page">
    <div class="toolbar">
        <div>@yield('toolbar')</div>
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </div>

    <div class="sheet">
        <div class="head">
            <div>
                <h1>{{ $holder->name }}</h1>
                @if ($holder->phone)<div class="muted">{{ $holder->phone }}</div>@endif
                @if ($holder->address)<div class="muted">{{ $holder->address }}</div>@endif
            </div>
            <div class="doc">
                <strong>@yield('heading')</strong>
                <span class="muted">@yield('subheading')</span>
            </div>
        </div>

        @yield('content')

        <div class="foot">
            <span>Computer generated from personal records.</span>
            <span>Printed on {{ now()->format('d M Y, g:i A') }}</span>
        </div>
    </div>
</body>
</html>
