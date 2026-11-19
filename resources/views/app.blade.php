<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b0c0e">
    <script>
        try {
            if (localStorage.getItem('watch-inventory-theme') === 'light') {
                document.documentElement.dataset.theme = 'light'
                document.querySelector('meta[name="theme-color"]').content = '#f6f7f3'
            }
        } catch {
            // Use the default dark palette when browser storage is unavailable.
        }
    </script>
    @vite('resources/js/app.js')
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
