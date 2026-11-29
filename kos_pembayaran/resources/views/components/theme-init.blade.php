<script>
    const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';

    try {
        const savedTheme = localStorage.getItem('kosku-theme');
        document.documentElement.dataset.theme = savedTheme === 'dark' || savedTheme === 'light'
            ? savedTheme
            : systemTheme;
    } catch (error) {
        console.warn('KosKu could not load the saved theme preference.', error);
        document.documentElement.dataset.theme = systemTheme;
    }
</script>
