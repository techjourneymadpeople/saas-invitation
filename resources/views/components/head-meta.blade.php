@props([
    'title' => config('app.name', 'Admin Panel'),
    'description' => null,
])

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="color-scheme" content="light">

@php
    $metaDesc = $description ?? ($website->meta_description ?? ($website->site_description ?? null));
    $robots = ($website->robots_indexing ?? true) ? 'index, follow' : 'noindex, nofollow';
@endphp

@if ($metaDesc)
    <meta name="description" content="{{ $metaDesc }}">
    <meta property="og:description" content="{{ $metaDesc }}">
@endif
<meta name="robots" content="{{ $robots }}">

@if (!empty($website->meta_site_name))
    <meta property="og:site_name" content="{{ $website->meta_site_name }}">
@endif

@if (!empty($website->meta_title))
    <meta property="og:title" content="{{ $website->meta_title }}">
@else
    <meta property="og:title" content="{{ $title }}">
@endif

@if (!empty($website->meta_og_image))
    <meta property="og:image" content="{{ $website->meta_og_image }}">
@endif
@if (!empty($website->google_search_console_token))
    <meta name="google-site-verification" content="{{ $website->google_search_console_token }}">
@endif

@if (!empty($website->schema_org_json))
    <script type="application/ld+json">
        {!! $website->schema_org_json !!}
    </script>
@endif

<title>{{ !empty($website->meta_title) && request()->is('/') ? $website->meta_title : $title . ' | ' . ($branding->app_name ?? config('app.name', 'MAD PANEL')) }}</title>

<!-- Favicon & Icons -->
@php
    $favIcon = $branding->admin_favicon ?: ($website->site_favicon ?: null);
@endphp
@if (!empty($favIcon))
    <link rel="icon" href="{{ $favIcon }}">
    <link rel="shortcut icon" href="{{ $favIcon }}">
@else
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('logo.svg') }}">
@endif
<link rel="manifest" href="{{ asset('site.webmanifest') }}">

<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

<style>
    :root {
        color-scheme: light;
    }
    body {
        font-family: 'Plus Jakarta Sans', sans-serif;
    }
    [x-cloak] { display: none !important; }
</style>

@vite(['resources/css/app.css', 'resources/js/app.js'])
