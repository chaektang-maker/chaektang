<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'จิตตัง') }}</title>

        <!-- SEO Meta Tags -->
        <meta name="description" content="จิตตัง (Jittang) - ศาสตร์มงคล เลขเด็ด ตรวจผลสลากกินแบ่งรัฐบาล วิเคราะห์เบอร์โทรมงคล ป้ายทะเบียนมงคล บ้านเลขที่มงคล ทำนายฝัน และสมุดจดหวยส่วนตัวฟรี">
        <meta name="keywords" content="จิตตัง, jittang, ตรวจหวย, ผลหวย, เลขเด็ด, เลขชนหลายสำนัก, วิเคราะห์เบอร์โทรมงคล, ป้ายทะเบียนมงคล, บ้านเลขที่มงคล, ทำนายฝัน, สถิติหวย">
        <meta name="author" content="จิตตัง (Jittang)">
        <meta name="robots" content="index, follow">
        <meta name="language" content="Thai">
        <meta name="revisit-after" content="1 days">
        
        <!-- Open Graph / Facebook -->
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ config('app.url') }}">
        <meta property="og:title" content="จิตตัง (Jittang) - ตรวจหวย เลขเด็ด & ศาสตร์มงคลครบวงจร">
        <meta property="og:description" content="ตรวจหวยออนไลน์ เลขชนหลายสำนัก สมุดจดหวยตรวจอัตโนมัติ วิเคราะห์เบอร์โทรมงคล ป้ายทะเบียนมงคล บ้านเลขที่มงคล และทำนายฝันฟรี">
        <meta property="og:image" content="{{ config('app.url') }}/jittang-og.jpg">
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="จิตตัง (JITTANG.COM) - ศาสตร์มงคล ตรวจหวย เลขมงคลส่วนตัว">
        <meta property="og:locale" content="th_TH">
        <meta property="og:site_name" content="{{ config('app.name', 'จิตตัง') }}">
        
        <!-- Twitter -->
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:url" content="{{ config('app.url') }}">
        <meta name="twitter:title" content="{{ config('app.name', 'จิตตัง') }} - ตรวจหวย เลขเด็ด & ศาสตร์มงคล">
        <meta name="twitter:description" content="ตรวจหวยออนไลน์ เลขชนหลายสำนัก วิเคราะห์เบอร์โทรมงคล ป้ายทะเบียนมงคล บ้านเลขที่มงคล และทำนายฝันฟรี">
        <meta name="twitter:image" content="{{ config('app.url') }}/jittang-og.jpg">
        <meta name="twitter:image:alt" content="จิตตัง (JITTANG.COM) - ศาสตร์มงคล ตรวจหวย เลขมงคลส่วนตัว">
        
        <!-- Canonical URL -->
        <link rel="canonical" href="{{ config('app.url') }}{{ request()->getPathInfo() }}">
        
        <!-- Structured Data (JSON-LD) -->
        <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => config('app.name', 'จิตตัง'),
            'alternateName' => ['จิตตัง', 'Jittang', 'jittang.com'],
            'url' => config('app.url'),
            'description' => 'จิตตัง (Jittang) - ตรวจหวยออนไลน์ เลขชนหลายสำนัก วิเคราะห์เบอร์โทรมงคล ป้ายทะเบียนมงคล บ้านเลขที่มงคล และทำนายฝันฟรี',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => config('app.url') . '/dream-interpretation?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
        
        <!-- Favicon -->
        <link rel="icon" type="image/svg+xml" href="{{ asset('jittang-logo.svg') }}">
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('jittang-logo.svg') }}">
        <link rel="manifest" href="{{ asset('manifest.json') }}">
        <meta name="theme-color" content="#1c1917">

        <!-- Google Analytics -->
        @include('partials.google-analytics')
        
        <!-- Google AdSense -->
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-5880634868894114"
            crossorigin="anonymous"></script>

        <!-- Fonts: โหลดแบบไม่ block render (ลด FCP/LCP ตาม PageSpeed) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="preload" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" as="style" />
        <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'" />
        <noscript><link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" /></noscript>

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased" style="font-family: 'Noto Sans Thai', 'Inter', sans-serif;">
        @inertia
    </body>
</html>
