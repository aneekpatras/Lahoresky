<!DOCTYPE html>
<html lang="en-US">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="icon" type="image/png" href="{{ url('/wp-content/uploads/2024/07/Lahore-Sky-.png') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <title>{!! $pageTitle !!}</title>
<meta name='robots' content='max-image-preview:large' />
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="alternate" type="application/rss+xml" title="Lahore Sky &raquo; Feed" href="{{ wp_url('/feed/') }}" />
@include('partials.legacy.wp-head-early')
<link rel='stylesheet' id='style-css' href='{{ $themeUri }}/assets/css/style.css?ver=7.1.5' media='all' />
<link rel='stylesheet' id='typography-css' href='{{ $themeUri }}/assets/css/typography.css?ver=7.1.5' media='all' />
<link rel='stylesheet' id='custom1-css' href='{{ $themeUri }}/assets/css/custom1.css?ver=7.1.5' media='all' />
<link rel='stylesheet' id='cdn-slider-css' href='{{ $themeUri }}/assets/css/cdn-slider.css?ver=7.1.5' media='all' />
<link rel='stylesheet' id='aos-animation-css' href='{{ $themeUri }}/assets/css/aos-animation.css?ver=7.1.5' media='all' />
@include('partials.legacy.wp-head-core-styles')
<link rel='stylesheet' id='hostinger-reach-subscription-block-css' href='{{ url('/wp-content/plugins/hostinger-reach/frontend/dist/blocks/subscription.css') }}?ver=1787566116' media='all' />
@if ($commentsOpen ?? false)
<link rel='stylesheet' id='generate-comments-css' href='{{ url('/wp-content/themes/generatepress/assets/css/components/comments.min.css') }}?ver=3.6.1' media='all' />
@endif
<link rel='stylesheet' id='generate-style-css' href='{{ url('/wp-content/themes/generatepress/assets/css/main.min.css') }}?ver=3.6.1' media='all' />
@include('partials.legacy.wp-head-generate-inline')
<link rel='stylesheet' id='generate-child-css' href='{{ $themeUri }}/style.css?ver=1717149673' media='all' />
@if ($elementorStyles ?? false)
<link rel='stylesheet' id='elementor-frontend-css' href='{{ url('/wp-content/plugins/elementor/assets/css/frontend.min.css') }}?ver=4.3.2' media='all' />
<link rel='stylesheet' id='elementor-post-1927-css' href='{{ url('/wp-content/uploads/elementor/css/post-1927.css') }}?ver=1797251112' media='all' />
@stack('elementor_head')
<link rel='stylesheet' id='elementor-gf-roboto-css' href='https://fonts.googleapis.com/css?family=Roboto:100,100italic,200,200italic,300,300italic,400,400italic,500,500italic,600,600italic,700,700italic,800,800italic,900,900italic&#038;display=swap' media='all' />
<link rel='stylesheet' id='elementor-gf-robotoslab-css' href='https://fonts.googleapis.com/css?family=Roboto+Slab:100,100italic,200,200italic,300,300italic,400,400italic,500,500italic,600,600italic,700,700italic,800,800italic,900,900italic&#038;display=swap' media='all' />
@endif
@stack('elementor_fonts')
<script id="google-recaptcha-js" src="https://www.google.com/recaptcha/api.js"></script>
<script id="jquery-core-js" src="{{ url('/wp-includes/js/jquery/jquery.min.js') }}?ver=3.7.1"></script>
<script id="jquery-migrate-js" src="{{ url('/wp-includes/js/jquery/jquery-migrate.min.js') }}?ver=3.4.1"></script>
@include('partials.tracking.google-tag')
{{-- rel_canonical() / wp_shortlink_wp_head(): live prints them on singular views only (home, pages, posts, properties) --}}
@isset($canonical)
<link rel="canonical" href="{{ $canonical }}" />
@endisset
@isset($shortlink)
<link rel='shortlink' href='{{ $shortlink }}' />
@endisset
@include('partials.modals')
@stack('wp_head')
@include('partials.legacy.wp-head-elementor-lazy')
<link rel="icon" href="{{ url('/wp-content/uploads/2024/04/PNG-logo-.png') }}" sizes="32x32" />
<link rel="icon" href="{{ url('/wp-content/uploads/2024/04/PNG-logo-.png') }}" sizes="192x192" />
<link rel="apple-touch-icon" href="{{ url('/wp-content/uploads/2024/04/PNG-logo-.png') }}" />
<meta name="msapplication-TileImage" content="{{ url('/wp-content/uploads/2024/04/PNG-logo-.png') }}" />

@include('partials.tracking.gtm-head')
@include('partials.tracking.meta-pixel')
@foreach ([['Lahore Sky', '/'], ['Property', '/property/'], ['Blogs', '/blogs/'], ['Lahore Sky live', '/lahore-sky-live/'], ['Lahore Sky Project', '/lahore-sky-project/'], ['About Us', '/about-us/']] as [$navName, $navPath])
    <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@type": "SiteNavigationElement",
            "name": @json($navName),
            "url": @json(wp_url($navPath))
        }
    </script>
@endforeach
</head>

<body class="{{ $bodyClass }}">
@include('partials.header')
@yield('content')
@include('partials.footer')
</body>

</html>
