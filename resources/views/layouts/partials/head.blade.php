<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<meta name="csrf-token" content="{{ csrf_token() }}"/>
<title>{{ $title ?? 'DanaOrmawa UNUSIDA - Transparansi & Keuangan Ormawa' }}</title>
<link rel="preload" href="{{ asset('vendor/fonts/material-symbols-subset.woff2') }}" as="font" type="font/woff2" crossorigin/>
<link rel="preload" href="{{ asset('vendor/fonts/plus-jakarta-sans-4.woff2') }}" as="font" type="font/woff2" crossorigin/>
<link href="{{ asset('vendor/fonts/fonts.css') }}" rel="stylesheet"/>
@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('vendor-scripts')
