<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-bs-theme="light">
    <head>
        <meta charset="utf-8">
        {{-- G-UX-09: zoom is never switched off; fields draw 16 px on a phone instead. --}}
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Ավտոսերվիս</title>
        {{-- The theme before the first paint, so a dark choice does not flash light (resources/js/stores/prefs.ts). --}}
        <script>
            try {
                var t = localStorage.getItem('tb.theme');
                if (t !== 'light' && t !== 'dark') t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                document.documentElement.setAttribute('data-bs-theme', t);
            } catch (e) {}
        </script>
        @vite('resources/js/app.ts')
        @inertiaHead
    </head>
    <body>
        @inertia
    </body>
</html>
