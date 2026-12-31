<button type="button" id="theme-toggle" class="btn btn-sm btn-outline-secondary" aria-label="Switch between light and dark">
    <i class="bi bi-circle-half"></i>
</button>
<script>
    document.getElementById('theme-toggle').addEventListener('click', () => {
        const root = document.documentElement;
        root.dataset.bsTheme = root.dataset.bsTheme === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem('theme', root.dataset.bsTheme); } catch (error) { /* storage is blocked */ }
        document.dispatchEvent(new Event('themechange'));
    });
</script>
