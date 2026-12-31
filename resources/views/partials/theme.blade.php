<script>
    // Runs before the page is drawn, so the saved theme does not flash.
    (() => {
        let theme = null;
        try { theme = localStorage.getItem('theme'); } catch (error) { /* storage is blocked */ }
        theme ??= matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        document.documentElement.dataset.bsTheme = theme;
    })();
</script>
<link href="{{ asset('css/glass.css') }}?v={{ filemtime(public_path('css/glass.css')) }}" rel="stylesheet">
