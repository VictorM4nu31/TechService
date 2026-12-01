<script>
    (() => {
        const key = 'flux.appearance';
        const preferences = ['light', 'dark', 'system'];

        const applyAppearance = (preference) => {
            const appearance = preferences.includes(preference) ? preference : 'light';
            const dark = appearance === 'dark'
                || (appearance === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);

            document.documentElement.classList.toggle('dark', dark);
            window.localStorage.setItem(key, appearance);
        };

        // Flux reads the saved preference when Alpine starts.
        applyAppearance(window.localStorage.getItem(key));
        window.Flux = { ...window.Flux, applyAppearance };
    })();
</script>
