@php
    $siteSettings = $settings ?? \App\Models\SiteSetting::getSettings();

    // Fonction d'optimisation automatique du logo en WebP léger (294x98) pour un LCP < 1.8s
    if (!function_exists('steinmath_optimized_logo_url')) {
        function steinmath_optimized_logo_url($logoRelativePath) {
            if (empty($logoRelativePath)) return null;
            $sourcePath = storage_path('app/public/' . $logoRelativePath);
            if (!file_exists($sourcePath)) {
                return asset('storage/' . $logoRelativePath);
            }
            $info = pathinfo($logoRelativePath);
            $webpRel = ($info['dirname'] !== '.' ? $info['dirname'] . '/' : '') . $info['filename'] . '-opt-294.webp';
            $webpFull = storage_path('app/public/' . $webpRel);

            if (file_exists($webpFull) && filemtime($webpFull) >= filemtime($sourcePath)) {
                return asset('storage/' . $webpRel);
            }

            if (function_exists('imagecreatefrompng') && function_exists('imagewebp')) {
                try {
                    $ext = strtolower($info['extension'] ?? 'png');
                    $srcImg = ($ext === 'png') ? @imagecreatefrompng($sourcePath) : (($ext === 'jpg' || $ext === 'jpeg') ? @imagecreatefromjpeg($sourcePath) : null);
                    if ($srcImg) {
                        $origW = imagesx($srcImg);
                        $origH = imagesy($srcImg);
                        $targetH = 112; // 2x Retina pour h-14 (56px)
                        $targetW = (int) round(($origW / max($origH, 1)) * $targetH);
                        $dstImg = imagecreatetruecolor($targetW, $targetH);
                        imagealphablending($dstImg, false);
                        imagesavealpha($dstImg, true);
                        $transparent = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
                        imagefilledrectangle($dstImg, 0, 0, $targetW, $targetH, $transparent);
                        imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
                        @imagewebp($dstImg, $webpFull, 82);
                        imagedestroy($srcImg);
                        imagedestroy($dstImg);
                        if (file_exists($webpFull)) {
                            return asset('storage/' . $webpRel);
                        }
                    }
                } catch (\Throwable $e) {
                    // Fallback silencieux si GD échoue
                }
            }
            return asset('storage/' . $logoRelativePath);
        }
    }

    $optimizedLogoUrl = !empty($siteSettings->site_logo) ? steinmath_optimized_logo_url($siteSettings->site_logo) : null;

    if (!function_exists('steinmath_meta_limit')) {
        function steinmath_meta_limit(?string $text, int $maxLength = 155, string $suffix = '...'): string {
            $clean = preg_replace('/\s+/u', ' ', trim(strip_tags((string) $text)));
            if ($clean === '' || mb_strlen($clean) <= $maxLength) {
                return $clean;
            }
            $limit = max(20, $maxLength - mb_strlen($suffix));
            $slice = mb_substr($clean, 0, $limit + 1);
            $lastSpace = mb_strrpos($slice, ' ');
            if ($lastSpace !== false && $lastSpace >= (int) ($limit * 0.6)) {
                $slice = mb_substr($slice, 0, $lastSpace);
            } else {
                $slice = mb_substr($clean, 0, $limit);
            }
            return rtrim($slice, " \t\n\r\0\x0B,;:.-–") . $suffix;
        }
    }

    $rawMetaTitle = $seo->meta_title ?? config('app.name', 'SteinMath');
    $rawMetaDesc = $seo->meta_description ?? 'Projet éducatif marocain indépendant de mathématiques du Collège au Baccalauréat (BIOF) : cours PDF, résumés et séries d\'exercices.';
    $cleanMetaDesc = steinmath_meta_limit($rawMetaDesc, 158);
@endphp
<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Anti-CLS Critique : Empêche le menu mobile de s'ouvrir avant le chargement JS --}}
    <style>
        [x-cloak] { display: none !important; }
    </style>

    {{-- Preload de l'image LCP (Logo) pour chargement instantané --}}
    @if($optimizedLogoUrl)
        <link rel="preload" as="image" href="{{ $optimizedLogoUrl }}" fetchpriority="high">
    @endif

    @php
        $cleanCanonical = $canonicalUrl ?? (rtrim(config('app.url', 'https://steinmath.com'), '/') . '/' . ltrim(request()->path(), '/'));
        $cleanCanonical = preg_replace('#^http://#', 'https://', $cleanCanonical);
        $cleanCanonical = preg_replace('#^https://www\.#', 'https://', $cleanCanonical);
    @endphp
    <link rel="canonical" href="{{ $cleanCanonical }}">

    {{-- Dynamic SEO Meta Tags --}}
    <title>{{ $rawMetaTitle }}</title>
    <meta name="description" content="{{ $cleanMetaDesc }}">
    @if(!empty($seo->meta_keywords))
        <meta name="keywords" content="{{ $seo->meta_keywords }}">
    @endif

    {{-- Open Graph --}}
    <meta property="og:site_name" content="SteinMath">
    <meta name="author" content="Équipe Pédagogique SteinMath">
    @if(!empty($isLessonPage))
        @if(!empty($publishedTime))
            <meta property="article:published_time" content="{{ $publishedTime }}">
        @endif
        @if(!empty($modifiedTime))
            <meta property="article:modified_time" content="{{ $modifiedTime }}">
        @endif
    @endif
    <meta property="og:title" content="{{ $rawMetaTitle }}">
    <meta property="og:description" content="{{ $cleanMetaDesc }}">
    <meta property="og:type" content="{{ !empty($isLessonPage) ? 'article' : 'website' }}">
    <meta property="og:url" content="{{ $cleanCanonical }}">
    <meta property="og:image" content="{{ !empty($seo->og_image) ? asset('storage/' . $seo->og_image) : ($optimizedLogoUrl ?? 'https://steinmath.com/storage/settings/IhYMSck7WhtTU2BwoiUNys0eUw9V1RBCkEqOfsyf.png') }}">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $rawMetaTitle }}">
    <meta name="twitter:description" content="{{ $cleanMetaDesc }}">
    <meta name="twitter:image" content="{{ !empty($seo->og_image) ? asset('storage/' . $seo->og_image) : ($optimizedLogoUrl ?? 'https://steinmath.com/storage/settings/IhYMSck7WhtTU2BwoiUNys0eUw9V1RBCkEqOfsyf.png') }}">

    {{-- Favicon --}}
    @if(!empty($siteSettings->site_favicon))
        <link rel="icon" href="{{ asset('storage/' . $siteSettings->site_favicon) }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    {{-- Google Search Console Verification (Ignore dummy tokens) --}}
    @php
        $gscVerification = trim((string) ($siteSettings->google_site_verification ?? ''));
        $hasValidGsc = $gscVerification !== ''
            && stripos($gscVerification, 'google-site-verification') === false
            && stripos($gscVerification, 'verification-token') === false
            && stripos($gscVerification, 'placeholder') === false;
    @endphp
    @if($hasValidGsc)
        <meta name="google-site-verification" content="{{ $gscVerification }}">
    @endif

    {{-- Google Fonts Non-Bloquant (Zéro latence sur l'Arborescence du réseau et zéro CLS) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=optional">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=optional" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=optional" rel="stylesheet">
    </noscript>

    @verbatim
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@graph": [
        {
          "@type": "WebSite",
          "name": "SteinMath",
          "url": "https://steinmath.com",
          "description": "Projet éducatif marocain de mathématiques du Collège au Baccalauréat (BIOF) : cours PDF, résumés de chapitres, séries d'exercices et sujets d'examens.",
          "inLanguage": "fr"
        },
        {
          "@type": "EducationalOrganization",
          "name": "SteinMath",
          "url": "https://steinmath.com",
          "email": "contact@steinmath.com",
          "logo": "https://steinmath.com/storage/settings/IhYMSck7WhtTU2BwoiUNys0eUw9V1RBCkEqOfsyf.png",
          "areaServed": "MA",
          "sameAs": [
            "https://www.wikidata.org/wiki/Q395",
            "https://fr.wikipedia.org/wiki/Math%C3%A9matiques"
          ]
        }
      ]
    }
    </script>
    @endverbatim

    @stack('head')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F8FAFC] text-slate-800 font-sans antialiased selection:bg-blue-600 selection:text-white min-h-screen flex flex-col justify-between">

    {{-- Navigation Bar --}}
    @include('components.navbar')

    {{-- Main Content Canvas --}}
    <main class="flex-grow">
        @yield('content')
    </main>

    {{-- Collaborators & Partners Infinite Marquee Slider (Strictly Conditional) --}}
    @include('components.partners-marquee')

    {{-- Footer --}}
    @include('components.footer')

    @stack('scripts')

    {{-- Optimisation automatique du logo du footer (Lazy loading + dimensions explicites) --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('footer img').forEach(function (img) {
                if (!img.hasAttribute('loading')) img.setAttribute('loading', 'lazy');
                if (!img.hasAttribute('decoding')) img.setAttribute('decoding', 'async');
                if (!img.hasAttribute('width')) img.setAttribute('width', '140');
                if (!img.hasAttribute('height')) img.setAttribute('height', '40');
            });
        });
    </script>

    {{-- Chargement différé intelligent de GTM & GA4 (Économise 478 KiB de JS au démarrage mobile) --}}
    <script>
        (function() {
            var gtmLoaded = false;
            function initTracking() {
                if (gtmLoaded) return;
                gtmLoaded = true;

                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                window.gtag = gtag;
                gtag('js', new Date());

                // Chargement GTM
                var gtmScript = document.createElement('script');
                gtmScript.async = true;
                gtmScript.src = 'https://www.googletagmanager.com/gtm.js?id=GTM-WTH5SJ6D';
                document.head.appendChild(gtmScript);

                // Chargement GA4 (uniquement si ce n'est pas l'ID de test factice G-ABCDEF1234)
                @if(!empty($siteSettings->google_analytics_id) && $siteSettings->google_analytics_id !== 'G-ABCDEF1234')
                    var gaScript = document.createElement('script');
                    gaScript.async = true;
                    gaScript.src = 'https://www.googletagmanager.com/gtag/js?id={{ $siteSettings->google_analytics_id }}';
                    document.head.appendChild(gaScript);
                    gtag('config', '{{ $siteSettings->google_analytics_id }}');
                @endif
            }

            // Déclencher après interaction utilisateur ou après 3.5 secondes
            ['scroll', 'mousemove', 'touchstart', 'click', 'keydown'].forEach(function(evt) {
                window.addEventListener(evt, initTracking, { once: true, passive: true });
            });
            setTimeout(initTracking, 3500);
        })();
    </script>

    {{-- Custom Head Scripts (Google AdSense, etc. - Exclus les doublons G-ABCDEF1234) --}}
    @if(!empty($siteSettings->custom_head_scripts))
        @php
            $cleanedCustomScripts = preg_replace('/<script[^>]*G-ABCDEF1234[^>]*>.*?<\/script>/is', '', $siteSettings->custom_head_scripts);
            $cleanedCustomScripts = str_replace('G-ABCDEF1234', '', $cleanedCustomScripts);
        @endphp
        {!! $cleanedCustomScripts !!}
    @endif
</body>
</html>