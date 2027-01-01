{{-- Public-page SEO tags. Include in <head>: @include('layouts.seo', ['title' => ..., 'description' => ...]) --}}
@php
    $seoTitle = $title ?? config('app.name').' - Track family and personal money';
    $seoDesc = $description ?? 'A simple, private money manager for you and your family: expenses, budgets, bills, goals and reports.';
    $seoUrl = url()->current();
@endphp
<meta name="description" content="{{ $seoDesc }}">
<link rel="canonical" href="{{ $seoUrl }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDesc }}">
<meta property="og:url" content="{{ $seoUrl }}">
<meta property="og:image" content="{{ asset('icons/icon-512.png') }}">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDesc }}">
<meta name="twitter:image" content="{{ asset('icons/icon-512.png') }}">
