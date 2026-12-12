@php
    $footerSettings = \App\Models\SiteSetting::getSettings();
@endphp

<footer class="bg-[#0F172A] text-slate-300 mt-0 border-t border-slate-800/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">

            {{-- Column 1: SteinMath Logo & Short Description --}}
            <div class="space-y-3">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 group">
                    <img src="{{ asset('images/steinmath-footer-logo-white-stein.png') }}"
                         alt="SteinMath Logo" class="h-10 w-auto object-contain">
                </a>

                <p class="text-xs text-slate-400 leading-relaxed pr-2">
                    {{ $footerSettings->footer_description ?? 'Projet éducatif marocain indépendant dédié aux mathématiques, du Collège au Baccalauréat (BIOF). Cours structurés, résumés et séries d\'exercices en PDF.' }}
                </p>
            </div>

            {{-- Column 2: Quick Pages Links --}}
            <div>
                <h3 class="text-white font-bold text-xs uppercase tracking-wider mb-3.5 border-l-2 border-blue-500 pl-2">
                    Navigation Rapide
                </h3>
                <ul class="space-y-2 text-xs">
                    <li>
                        <a href="{{ route('home') }}" class="text-slate-400 hover:text-white transition-colors flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                            <span>Accueil</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('about') }}" aria-label="About Us" class="text-slate-400 hover:text-white transition-colors flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                            <span>À Propos</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('contact') }}" class="text-slate-400 hover:text-white transition-colors flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                            <span>Contact</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('privacy') }}" aria-label="Privacy Policy" class="text-slate-400 hover:text-white transition-colors flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                            <span>Confidentialité</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('terms') }}" aria-label="Terms of Service" class="text-slate-400 hover:text-white transition-colors flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                            <span>Conditions d'Utilisation</span>
                        </a>
                    </li>
                </ul>
            </div>

            {{-- Column 3: Contact Info --}}
            <div>
                <h3 class="text-white font-bold text-xs uppercase tracking-wider mb-3.5 border-l-2 border-emerald-500 pl-2">
                    Coordonnées
                </h3>
                <ul class="space-y-2.5 text-xs">
                    @if(!empty($footerSettings->contact_email))
                        <li class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <a href="mailto:{{ $footerSettings->contact_email }}" class="text-slate-300 hover:text-white transition-colors truncate">
                                {{ $footerSettings->contact_email }}
                            </a>
                        </li>
                    @endif

                    @if(!empty($footerSettings->contact_phone))
                        <li class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                            <span class="text-slate-300">{{ $footerSettings->contact_phone }}</span>
                        </li>
                    @endif

                    @if(!empty($footerSettings->contact_whatsapp))
                        <li class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2z"/>
                            </svg>
                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $footerSettings->contact_whatsapp) }}"
                               target="_blank" class="text-emerald-400 hover:underline">
                                {{ $footerSettings->contact_whatsapp }}
                            </a>
                        </li>
                    @endif

                    @if(!empty($footerSettings->contact_address ?? $footerSettings->address))
                        <li class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            </svg>
                            <span class="text-slate-400 truncate">{{ $footerSettings->contact_address ?? $footerSettings->address }}</span>
                        </li>
                    @endif
                </ul>
            </div>

            {{-- Column 4: Social Media Icons --}}
            <div>
                <h3 class="text-white font-bold text-xs uppercase tracking-wider mb-3.5 border-l-2 border-indigo-500 pl-2">
                    Réseaux Sociaux
                </h3>
                <p class="text-xs text-slate-400 mb-3">
                    Suivez SteinMath sur les réseaux pour les nouveaux cours et astuces d'examen.
                </p>
                <x-social-links :settings="$footerSettings" class="flex flex-wrap items-center gap-2" />
            </div>

        </div>

        {{-- Bottom Bar: Copyright & Legal Links --}}
        <div class="border-t border-slate-800/80 mt-8 pt-6 flex flex-col sm:flex-row items-center justify-between text-[11px] text-slate-500 gap-3">
            <p>
                {{ $footerSettings->footer_copyright ?? ('© ' . date('Y') . ' SteinMath.com — Tous droits réservés.') }}
            </p>
            <div class="flex items-center gap-4 text-slate-400">
                <a href="{{ route('privacy') }}" class="hover:text-slate-200 transition-colors">Politique de Confidentialité</a>
                <span class="text-slate-700">•</span>
                <a href="{{ route('terms') }}" class="hover:text-slate-200 transition-colors">Conditions d'Utilisation (CGU)</a>
            </div>
            <p class="text-slate-600">
                Cursus National Marocain — Mathématiques
            </p>
        </div>
    </div>
</footer>