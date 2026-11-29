<?php

namespace App\Http\Controllers;

/**
 * The files that make the site installable on a phone. They are served by routes
 * rather than from public/, which neither git nor the deploy carries.
 */
class PwaController extends Controller
{
    public function manifest()
    {
        $icon = fn (int $size, string $purpose) => [
            'src' => route('pwa.icon', $size),
            'sizes' => "{$size}x{$size}",
            'type' => 'image/png',
            'purpose' => $purpose,
        ];

        return response()->json([
            'name' => config('app.name'),
            'short_name' => config('app.name'),
            'start_url' => url('dashboard'),
            'scope' => url('/').'/',
            'display' => 'standalone',
            'background_color' => '#faf8f6',
            'theme_color' => '#0f172a',
            'icons' => [$icon(192, 'any'), $icon(512, 'any'), $icon(512, 'maskable')],
            'shortcuts' => [
                ['name' => 'Add entry', 'url' => url('transactions/create')],
                ['name' => 'Day sheet', 'url' => url('day')],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES);
    }

    public function worker()
    {
        return response()->view('pwa.sw')->header('Content-Type', 'application/javascript');
    }

    public function offline()
    {
        return view('pwa.offline');
    }

    public function logo()
    {
        return response()->file(resource_path('pwa/logo.svg'), ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'public, max-age=604800']);
    }

    public function icon(int $size)
    {
        return response()->file(resource_path("pwa/icon-{$size}.png"), ['Cache-Control' => 'public, max-age=604800']);
    }
}
