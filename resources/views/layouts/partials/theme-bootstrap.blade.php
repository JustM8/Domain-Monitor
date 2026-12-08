<script>
(function () {
    var root = document.documentElement, preference = 'system', collapsed = 'false';
    try {
        var saved = localStorage.getItem('portal-theme');
        if (['light', 'dark', 'system'].indexOf(saved) !== -1) preference = saved;
        collapsed = localStorage.getItem('portal-sidebar-collapsed') === 'true' ? 'true' : 'false';
    } catch (error) {}
    var dark = preference === 'dark' || (preference === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    root.dataset.themePreference = preference;
    root.dataset.theme = dark ? 'dark' : 'light';
    root.dataset.bsTheme = root.dataset.theme;
    root.dataset.sidebarCollapsed = collapsed;
    root.style.colorScheme = root.dataset.theme;
})();
</script>
