<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Maintenance en cours — SteinMath Maroc</title>
    <meta name="description" content="SteinMath est temporairement en maintenance pour des améliorations techniques et pédagogiques. Nous revenons très vite !">

    {{-- Favicon --}}
    <link rel="icon" href="/favicon.ico">

    {{-- Google Fonts: Plus Jakarta Sans --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    {{-- Tailwind CSS CDN for self-contained pre-rendered maintenance view --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
        }
        @keyframes pulse-subtle {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.85; transform: scale(1.03); }
        }
        .animate-pulse-subtle {
            animation: pulse-subtle 3s ease-in-out infinite;
        }
    </style>
</head>
<body class="bg-[#F8FAFC] text-slate-800 antialiased min-h-full flex flex-col justify-between selection:bg-blue-600 selection:text-white">

    {{-- Header Banner / Brand --}}
    <header class="w-full py-6 sm:py-8 border-b border-slate-200/70 bg-white/80 backdrop-blur-sm">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 flex items-center justify-center text-white shadow-md shadow-blue-500/20 font-serif font-black text-xl select-none">
                    ∑
                </div>
                <div class="flex flex-col">
                    <div class="flex items-center tracking-tight leading-none text-2xl font-black">
                        <span class="text-slate-900">Stein</span>
                        <span class="text-blue-600">Math</span>
                    </div>
                    <span class="text-[10px] font-semibold text-slate-400 tracking-wider uppercase mt-0.5">Cursus National Marocain</span>
                </div>
            </div>

            <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full bg-amber-50 border border-amber-200/80 text-amber-800 text-xs font-semibold">
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                <span>Intervention Technique en Cours</span>
            </div>
        </div>
    </header>

    {{-- Main Content Canvas --}}
    <main class="flex-grow flex items-center justify-center py-12 sm:py-16 px-4 sm:px-6">
        <div class="max-w-2xl w-full">

            {{-- Main Maintenance Card --}}
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xl shadow-slate-200/50 p-7 sm:p-12 text-center relative overflow-hidden">
                
                {{-- Decorative background glow --}}
                <div class="absolute -top-24 -right-24 w-64 h-64 bg-blue-100/60 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-24 -left-24 w-64 h-64 bg-indigo-100/50 rounded-full blur-3xl pointer-events-none"></div>

                {{-- Status Badge (Mobile view) --}}
                <div class="sm:hidden inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold mb-6">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    <span>Intervention Technique</span>
                </div>

                {{-- Animated Icon Illustration --}}
                <div class="relative mx-auto w-20 h-20 sm:w-24 sm:h-24 mb-6 animate-pulse-subtle">
                    <div class="w-full h-full rounded-2xl bg-gradient-to-tr from-blue-500 via-indigo-600 to-blue-700 flex items-center justify-center text-white text-3xl sm:text-4xl shadow-lg shadow-blue-500/25">
                        <svg class="w-10 h-10 sm:w-12 sm:h-12 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z" />
                        </svg>
                    </div>
                    <div class="absolute -bottom-2 -right-2 w-8 h-8 rounded-full bg-amber-400 text-white flex items-center justify-center text-sm shadow-md border-2 border-white">
                        ⚡
                    </div>
                </div>

                {{-- Headline --}}
                <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight mb-4">
                    Amélioration de votre plateforme en cours
                </h1>

                {{-- Explanatory message in French --}}
                <p class="text-slate-600 text-sm sm:text-base leading-relaxed mb-6 max-w-xl mx-auto">
                    Chers élèves, parents et professeurs, la plateforme <strong>SteinMath</strong> est temporairement inaccessible afin de déployer des mises à jour techniques et de nouveaux supports pédagogiques (cours, fiches résumées et séries d'exercices).
                </p>

                {{-- Progress / Reassurance Box --}}
                <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 sm:p-5 mb-8 text-left max-w-lg mx-auto">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center shrink-0 font-bold text-sm mt-0.5">
                            ℹ️
                        </div>
                        <div class="text-xs sm:text-sm text-slate-600 space-y-1">
                            <p class="font-bold text-slate-900">Retour très rapide en ligne</p>
                            <p>Toutes les ressources pédagogiques et fiches PDF sont préservées et seront disponibles dès la fin de cette opération d'optimisation.</p>
                        </div>
                    </div>
                </div>

                {{-- Contact Section / Emergency Inquiries --}}
                <div class="border-t border-slate-100 pt-6">
                    <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-4">
                        Une question urgente ? Contactez directement l'enseignant :
                    </p>
                    <div class="flex flex-col sm:flex-row items-center justify-center gap-3 sm:gap-6 text-xs sm:text-sm">
                        
                        {{-- Email Link --}}
                        <a href="mailto:contact@steinmath.com"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-50 hover:bg-blue-50 text-slate-700 hover:text-blue-700 border border-slate-200 transition-colors font-semibold group w-full sm:w-auto justify-center">
                            <svg class="w-4 h-4 text-blue-600 shrink-0 group-hover:scale-110 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span>contact@steinmath.com</span>
                        </a>

                        {{-- Phone / WhatsApp Link --}}
                        <a href="https://wa.me/212662139336"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100/80 text-emerald-800 border border-emerald-200 transition-colors font-semibold group w-full sm:w-auto justify-center">
                            <svg class="w-4 h-4 text-emerald-600 shrink-0 group-hover:scale-110 transition-transform" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2z"/>
                            </svg>
                            <span>+212 662-139336</span>
                        </a>

                    </div>
                </div>

            </div>

        </div>
    </main>

    {{-- Footer --}}
    <footer class="w-full py-6 border-t border-slate-200/70 bg-white/60 text-center text-xs text-slate-500">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-2">
            <p>© {{ date('Y') }} SteinMath.com — Tous droits réservés.</p>
            <p class="text-slate-400">Plateforme Pédagogique Marocaine de Mathématiques • Marrakech, Maroc</p>
        </div>
    </footer>

</body>
</html>
