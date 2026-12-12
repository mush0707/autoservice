<!DOCTYPE html>
{{-- The public site (AS-024, B-SITE-3): its own bundle and look, no Tabler; Armenian at `/`, Russian under `/ru`. --}}
<html lang="{{ request()->segment(1) === 'ru' ? 'ru' : 'hy' }}">
    <head>
        <meta charset="utf-8">
        {{-- G-UX-09: zoom is never switched off; fields draw 16 px on a phone instead. --}}
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>XYZ Motors</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;600;700&family=Noto+Sans+Armenian:wght@300;400;600;700&display=swap">
        @vite('resources/js/site.ts')
        @inertiaHead
    </head>
    <body class="site-body">
        @inertia
    </body>
</html>
