{{-- SEO / AEO / GEO head tags. State comes from App\Services\Seo\Seo (set in controllers). --}}
@php
    $seoTitle = trim($__env->yieldContent('title')) ?: $seo->resolvedTitle();
    $seoDescription = trim($__env->yieldContent('meta_description')) ?: $seo->resolvedDescription();
    $seoCanonical = $seo->resolvedCanonical();
    $gsv = \App\Models\Setting::get('seo.google_site_verification');
    $bsv = \App\Models\Setting::get('seo.bing_site_verification');
@endphp
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<link rel="canonical" href="{{ $seoCanonical }}">
<meta name="robots" content="{{ $seo->isNoindex() ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1' }}">
<link rel="alternate" hreflang="en-IN" href="{{ $seoCanonical }}">
<link rel="alternate" type="text/markdown" title="LLM summary" href="{{ route('seo.llms') }}">
@if ($gsv)<meta name="google-site-verification" content="{{ $gsv }}">@endif
@if ($bsv)<meta name="msvalidate.01" content="{{ $bsv }}">@endif

<meta property="og:site_name" content="{{ $seo->siteName() }}">
<meta property="og:type" content="{{ $seo->ogType() }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoCanonical }}">
<meta property="og:image" content="{{ $seo->resolvedImage() }}">
<meta property="og:locale" content="en_IN">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seo->resolvedImage() }}">

@foreach ($seo->allSchemas() as $schema)
<script type="application/ld+json">{!! json_encode(array_filter($schema, fn ($v) => $v !== null && $v !== []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endforeach
