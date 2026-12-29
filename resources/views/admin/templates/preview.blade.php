<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preview: {{ $template->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (!empty($renderedCss))
        <style>{!! $renderedCss !!}</style>
    @endif
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    {!! $renderedHtml !!}
</body>
</html>
