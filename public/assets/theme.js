// Applies a theme the reader picked earlier before the page paints. Without one, the page
// follows prefers-color-scheme through tokens.css.
(function () {
    try {
        var theme = localStorage.getItem('carrier-theme');

        if (theme === 'light' || theme === 'dark') {
            document.documentElement.dataset.theme = theme;
        }
    } catch (error) {
        // storage blocked: follow the system
    }
})();
