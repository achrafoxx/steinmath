@php
    $seo = \App\Models\PageSeo::forPage('contact');
    $settings = \App\Models\SiteSetting::getSettings();
@endphp
@extends('layouts.app')

@section('content')

    {{-- Clean Header --}}
    <div class="bg-white border-b border-slate-200/70 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-3" aria-label="Fil d'Ariane">
                <a href="{{ route('home') }}" class="hover:text-blue-600 transition-colors">Accueil</a>
                <svg class="w-3.5 h-3.5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <span class="text-slate-800 font-semibold">Contact</span>
            </nav>

            <div class="max-w-3xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-200/80 text-blue-700 text-xs font-semibold mb-3">
                    <span>Projet Éducatif Marocain Indépendant</span>
                </div>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    Contactez l'Équipe SteinMath
                </h1>
                <p class="text-slate-600 text-base sm:text-lg mt-3 leading-relaxed">
                    SteinMath est une initiative pédagogique marocaine indépendante dédiée à simplifier les mathématiques. Une question sur un chapitre, un signalement d'erreur ou une demande relative aux droits d'auteur ? Écrivez-nous directement.
                </p>
            </div>
        </div>
    </div>

    {{-- Split Screen Layout --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">

            {{-- Left Side: Contact Form (7 cols) --}}
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-8 sm:p-10 shadow-sm">
                <h2 class="text-xl font-bold text-slate-900 mb-1">Envoyez-nous un message</h2>
                <p class="text-xs text-slate-500 mb-6">Nous répondons généralement sous 24 à 48 heures ouvrables.</p>

                @if(session('success'))
                    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-start gap-3">
                        <svg class="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div>
                            <span class="font-bold">Message envoyé avec succès !</span>
                            <p class="mt-0.5 text-emerald-700">{{ session('success') }}</p>
                        </div>
                    </div>
                @endif

                <form action="{{ route('contact.send') }}" method="POST" class="space-y-4">
                    @csrf

                    {{-- Anti-Spam Honeypot Field (invisible to humans, traps spambots) --}}
                    <div class="hidden" aria-hidden="true" style="display: none !important;">
                        <input type="text" name="website_hp" tabindex="-1" autocomplete="off" value="">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Nom Complet <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   id="name"
                                   name="name"
                                   value="{{ old('name') }}"
                                   placeholder="Votre nom"
                                   required
                                   class="w-full px-4 py-2.5 text-xs bg-slate-50 focus:bg-white border border-slate-200 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all @error('name') border-rose-300 ring-2 ring-rose-100 @enderror">
                            @error('name')
                                <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Adresse Email <span class="text-rose-500">*</span>
                            </label>
                            <input type="email"
                                   id="email"
                                   name="email"
                                   value="{{ old('email') }}"
                                   placeholder="votre@email.com"
                                   required
                                   class="w-full px-4 py-2.5 text-xs bg-slate-50 focus:bg-white border border-slate-200 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all @error('email') border-rose-300 ring-2 ring-rose-100 @enderror">
                            @error('email')
                                <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="subject" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Sujet du message
                        </label>
                        <input type="text"
                               id="subject"
                               name="subject"
                               value="{{ old('subject') }}"
                               placeholder="ex: Question sur le cours de Dérivation (1BACSM)"
                               class="w-full px-4 py-2.5 text-xs bg-slate-50 focus:bg-white border border-slate-200 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all">
                    </div>

                    <div>
                        <label for="message" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Votre Message <span class="text-rose-500">*</span>
                        </label>
                        <textarea id="message"
                                  name="message"
                                  rows="6"
                                  placeholder="Décrivez votre demande en quelques lignes..."
                                  required
                                  class="w-full px-4 py-3 text-xs bg-slate-50 focus:bg-white border border-slate-200 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all resize-none @error('message') border-rose-300 ring-2 ring-rose-100 @enderror">{{ old('message') }}</textarea>
                        @error('message')
                            <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                            class="w-full py-3.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md shadow-blue-500/20 hover:shadow-lg hover:shadow-blue-500/30 transition-all flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                        <span>Envoyer le Message</span>
                    </button>
                </form>
            </div>

            {{-- Right Side: Contact Info Cards & Social Media (5 cols) --}}
            <div class="lg:col-span-5 space-y-4">

                {{-- Direct Coordinates Cards --}}
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider border-b border-slate-100 pb-3">
                        Coordonnées Directes
                    </h3>

                    {{-- Email --}}
                    @php
                        $publicContactEmail = $settings->contact_email ?: 'contact@steinmath.com';
                    @endphp
                    <div class="flex items-start gap-3.5 p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="w-9 h-9 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-[11px] font-semibold text-slate-400 block">Email Officiel</span>
                            <a href="mailto:{{ $publicContactEmail }}" class="text-xs font-bold text-slate-800 hover:text-blue-600 transition-colors">
                                {{ $publicContactEmail }}
                            </a>
                        </div>
                    </div>

                    {{-- WhatsApp Direct Button --}}
                    @if(!empty($settings->contact_whatsapp))
                        <div class="flex items-start gap-3.5 p-3 rounded-xl bg-green-50/70 border border-green-100">
                            <div class="w-9 h-9 rounded-lg bg-green-600 text-white flex items-center justify-center flex-shrink-0 mt-0.5 shadow-2xs">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2z"/>
                                </svg>
                            </div>
                            <div class="flex-1">
                                <span class="text-[11px] font-semibold text-green-700 block">Assistance Rapide WhatsApp</span>
                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $settings->contact_whatsapp) }}"
                                   target="_blank"
                                   class="text-xs font-bold text-green-800 hover:underline flex items-center gap-1 mt-0.5">
                                    <span>{{ $settings->contact_whatsapp }}</span>
                                    <span>→</span>
                                </a>
                            </div>
                        </div>
                    @endif

                    {{-- Phone --}}
                    @if(!empty($settings->contact_phone))
                        <div class="flex items-start gap-3.5 p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="w-9 h-9 rounded-lg bg-slate-200 text-slate-700 flex items-center justify-center flex-shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                            </div>
                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 block">Téléphone</span>
                                <span class="text-xs font-bold text-slate-800">{{ $settings->contact_phone }}</span>
                            </div>
                        </div>
                    @endif

                    {{-- Address --}}
                    @if(!empty($settings->contact_address ?? $settings->address))
                        <div class="flex items-start gap-3.5 p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="w-9 h-9 rounded-lg bg-slate-200 text-slate-700 flex items-center justify-center flex-shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 block">Localisation</span>
                                <span class="text-xs font-bold text-slate-800">{{ $settings->contact_address ?? $settings->address }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Social Media Community Box --}}
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-900 mb-1">Réseaux Sociaux Officiels</h3>
                    <p class="text-xs text-slate-500 mb-4">Rejoignez nos canaux pour suivre les nouveaux supports de cours, séries d'exercices et fiches résumées.</p>

                    <x-social-links :settings="$settings" class="flex flex-wrap items-center gap-2.5" />
                </div>

            </div>

        </div>
    </div>

@endsection
