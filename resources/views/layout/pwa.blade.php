<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="theme-color" content="#0b3d2e">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<link rel="apple-touch-icon" href="{{ route('pwa.icon', 180) }}">
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register(@js(route('pwa.worker'))).catch(() => {}));
    }
</script>
