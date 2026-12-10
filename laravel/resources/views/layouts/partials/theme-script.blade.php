{{--
    Runs before first paint. The server already rendered the saved theme on
    <html> (App\Dashboard\Theme\ThemeState); only "system" depends on the
    device, so it is resolved here — dark-mode users never see a light flash.
--}}
<script @if ($nonce = \Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ $nonce }}" @endif>
    if (document.documentElement.dataset.theme === 'system' && matchMedia('(prefers-color-scheme: dark)').matches) {
        document.documentElement.classList.add('dark');
    }
</script>
