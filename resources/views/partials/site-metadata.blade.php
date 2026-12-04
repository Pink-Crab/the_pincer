<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
@unless ($indexable)
<meta name="robots" content="noindex, nofollow">
@endunless
<link rel="canonical" href="{{ $canonical }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $name }}">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $image }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="The Pink Pincer — a fictional pub and real Statamic demo, by PinkCrab and MultiVac.">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="{{ $image }}">
<meta name="twitter:image:alt" content="The Pink Pincer — a fictional pub and real Statamic demo, by PinkCrab and MultiVac.">
<script type="application/ld+json" nonce="{{ $nonce }}">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) !!}</script>
