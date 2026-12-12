@php
    $settings = $settings ?? \App\Models\SiteSetting::getSettings();
    $seo = $seo ?? (object) [
        'meta_title' => 'Politique de Confidentialité & Cookies | SteinMath Maroc',
        'meta_description' => 'Politique de confidentialité, gestion des cookies Google AdSense et protection des données personnelles sur SteinMath conformément à la loi 09-08 au Maroc.',
        'meta_keywords' => 'confidentialité, cookies adsense, données personnelles, loi 09-08 maroc, steinmath',
        'og_image' => null,
    ];
@endphp
@extends('layouts.app')

@section('content')

    {{-- Editorial Header --}}
    <div class="bg-white border-b border-slate-200/70 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-600 mb-3" aria-label="Fil d'Ariane">
                <a href="{{ route('home') }}" class="hover:text-blue-600 transition-colors">Accueil</a>
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
                <span class="text-slate-900 font-semibold">Politique de Confidentialité</span>
            </nav>

            <div class="max-w-3xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-200/80 text-blue-700 text-xs font-semibold mb-3">
                    <svg class="w-3.5 h-3.5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    <span>Protection des Données, Cookies & Vie Privée — Loi n° 09-08</span>
                </div>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    Politique de Confidentialité
                </h1>
                <p class="text-slate-600 text-base sm:text-lg mt-3 leading-relaxed">
                    Engagement de SteinMath pour la protection de vos données personnelles, la transparence sur l'utilisation des cookies et le respect de votre vie privée conformément à la législation marocaine et aux standards internationaux.
                </p>
                <div class="flex items-center gap-4 text-xs text-slate-600 mt-4">
                    <span>Dernière mise à jour : <strong>Novembre 2026</strong></span>
                    <span>•</span>
                    <span>Juridiction : <strong>Royaume du Maroc</strong></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Content Canvas --}}
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">

        {{-- Highlight Key Commitments Banner --}}
        <div class="bg-gradient-to-br from-blue-50 to-indigo-50/60 rounded-2xl border border-blue-100 p-6 sm:p-8">
            <h2 class="text-base sm:text-lg font-bold text-blue-950 flex items-center gap-2 mb-3">
                <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                Nos engagements fondamentaux en bref
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs sm:text-sm text-slate-700">
                <div class="bg-white/90 p-4 rounded-xl border border-blue-100/80 shadow-2xs">
                    <p class="font-bold text-slate-900 mb-1">100% Gratuit & Sans Compte</p>
                    <p class="text-slate-600 text-xs">Aucune création de compte obligatoire pour consulter et télécharger les cours PDF.</p>
                </div>
                <div class="bg-white/90 p-4 rounded-xl border border-blue-100/80 shadow-2xs">
                    <p class="font-bold text-slate-900 mb-1">Zéro Vente de Données</p>
                    <p class="text-slate-600 text-xs">Vos coordonnées personnelles (e-mail, nom) ne sont jamais vendues ni cédées à des tiers.</p>
                </div>
                <div class="bg-white/90 p-4 rounded-xl border border-blue-100/80 shadow-2xs">
                    <p class="font-bold text-slate-900 mb-1">Respect de la Loi 09-08</p>
                    <p class="text-slate-600 text-xs">Traitement transparent et respectueux des droits garantis par la législation marocaine.</p>
                </div>
            </div>
        </div>

        {{-- Section 1: Introduction & Cadre Légal --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    1
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Introduction & Cadre Légal</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-3 pt-2">
                <p>
                    La plateforme <strong>SteinMath</strong>, accessible à l'adresse <a href="https://steinmath.com" class="text-blue-700 font-medium hover:underline">https://steinmath.com</a>, est un portail éducatif indépendant dédié à l'enseignement des mathématiques pour les élèves du Royaume du Maroc (cycles Collège et Lycée / Baccalauréat BIOF).
                </p>
                <p>
                    Nous accordons une importance primordiale à la protection de votre vie privée. La présente Politique de Confidentialité vous informe de manière claire sur les modalités de collecte, d'utilisation et de protection des informations lors de votre navigation, conformément aux principes de la <strong>loi marocaine n° 09-08</strong> relative à la protection des personnes physiques à l'égard du traitement des données à caractère personnel (promulguée par le Dahir n° 1-09-15 du 22 safar 1430 / 18 février 2009) ainsi qu'aux exigences internationales en matière de transparence numérique.
                </p>
            </div>
        </section>

        {{-- Section 2: Responsable du Traitement --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    2
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Éditeur & Responsable du Traitement</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-3 pt-2">
                <p>
                    L'administration éditoriale et la gestion des données collectées via la plateforme sont assurées par :
                </p>
                <div class="bg-slate-50 rounded-xl p-5 border border-slate-200/70 text-xs sm:text-sm space-y-2 font-mono text-slate-800">
                    <p><strong>Plateforme :</strong> SteinMath Maroc (https://steinmath.com)</p>
                    <p><strong>Responsable éditorial :</strong> Équipe pédagogique SteinMath (Projet éducatif indépendant)</p>
                    <p><strong>Siège / Localisation :</strong> Marrakech, Royaume du Maroc</p>
                    <p><strong>E-mail de contact :</strong> <a href="mailto:contact@steinmath.com" class="text-blue-700 hover:underline">contact@steinmath.com</a></p>
                    <p><strong>Téléphone / WhatsApp :</strong> <a href="tel:+212662139336" class="text-blue-700 hover:underline">+212 662-139336</a></p>
                </div>
            </div>
        </section>

        {{-- Section 3: Données Collectées --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    3
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Données Collectées & Modes de Collecte</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-4 pt-2">
                <div class="border-l-4 border-blue-500 pl-4 py-1">
                    <h3 class="font-bold text-slate-900 text-sm">A. Consultation libre (Sans création de compte)</h3>
                    <p class="text-xs sm:text-sm text-slate-600 mt-1">
                        L'accès à l'intégralité des cours, résumés, séries d'exercices, examens et fiches PDF sur SteinMath ne requiert <strong>aucune inscription préalable</strong>. Vous pouvez consulter et télécharger gratuitement toutes les ressources pédagogiques sans fournir votre identité.
                    </p>
                </div>

                <div class="border-l-4 border-emerald-500 pl-4 py-1">
                    <h3 class="font-bold text-slate-900 text-sm">B. Données transmises volontairement via le Formulaire de Contact</h3>
                    <p class="text-xs sm:text-sm text-slate-600 mt-1">
                        Lorsque vous nous écrivez via la page de contact ou par courrier électronique, nous collectons uniquement les éléments nécessaires au traitement de votre message :
                    </p>
                    <ul class="list-disc list-inside mt-2 text-xs sm:text-sm text-slate-600 space-y-1">
                        <li>Votre nom ou pseudonyme ;</li>
                        <li>Votre adresse e-mail afin de pouvoir vous répondre ;</li>
                        <li>L'objet et le contenu de votre message pédagogique ou technique.</li>
                    </ul>
                </div>

                <div class="border-l-4 border-indigo-500 pl-4 py-1">
                    <h3 class="font-bold text-slate-900 text-sm">C. Données techniques de navigation & Mesure d'audience</h3>
                    <p class="text-xs sm:text-sm text-slate-600 mt-1">
                        Lors de votre visite, des données techniques standards sont enregistrées automatiquement par nos serveurs et nos outils d'analyse (tels que Google Analytics) :
                    </p>
                    <ul class="list-disc list-inside mt-2 text-xs sm:text-sm text-slate-600 space-y-1">
                        <li>Adresse IP (traitée de manière anonymisée) et localisation géographique approximative (pays/ville) ;</li>
                        <li>Type d'appareil (ordinateur, smartphone, tablette), système d'exploitation et navigateur utilisé ;</li>
                        <li>Pages visitées, durée de consultation et fichiers téléchargés afin d'améliorer nos contenus.</li>
                    </ul>
                </div>
            </div>
        </section>

        {{-- Section 4: Finalités du Traitement --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    4
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Finalités du Traitement des Données</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-3 pt-2">
                <p>
                    Conformément à l'article 3 de la loi n° 09-08, les informations collectées le sont pour des finalités déterminées, explicites et légitimes :
                </p>
                <ul class="space-y-2 text-xs sm:text-sm">
                    <li class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-emerald-600 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span><strong>Accompagnement pédagogique :</strong> répondre aux questions des élèves et enseignants reçues via le formulaire de contact.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-emerald-600 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span><strong>Sécurité informatique :</strong> protéger le site contre les accès frauduleux, le spam et les attaques par déni de service (DDoS).</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-emerald-600 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span><strong>Financement de la gratuité du site :</strong> afficher des annonces publicitaires via des partenaires certifiés (tels que Google AdSense) permettant de maintenir l'accès 100% gratuit aux cours et serveurs de téléchargement.</span>
                    </li>
                </ul>
                <div class="p-3.5 bg-blue-50/80 border border-blue-200/80 rounded-xl text-blue-950 text-xs font-semibold">
                    🔒 <strong>Respect de vos coordonnées :</strong> SteinMath ne vend et ne loue jamais les adresses e-mail ou coordonnées nominatives transmises via son formulaire de contact à des tiers.
                </div>
            </div>
        </section>

        {{-- Section 5: Cookies & Publicité Google AdSense (100% Conforme AdSense Policy) --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    5
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Cookies & Publicité (Google AdSense)</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-3.5 pt-2">
                <p>
                    Un cookie est un petit fichier texte enregistré par votre navigateur lors de la visite d'un site internet. SteinMath utilise trois catégories de cookies :
                </p>
                <ul class="list-disc list-inside text-xs sm:text-sm space-y-2 text-slate-600">
                    <li>
                        <strong>Cookies techniques essentiels :</strong> nécessaires au bon fonctionnement du site, à la sécurité de la navigation et à la protection des formulaires (jetons de sécurité CSRF).
                    </li>
                    <li>
                        <strong>Cookies analytiques (Google Analytics) :</strong> permettent de mesurer l'audience de manière agrégée et anonyme afin d'identifier les chapitres et niveaux scolaires les plus consultés.
                    </li>
                    <li>
                        <strong>Cookies publicitaires tiers (Google AdSense) :</strong> pour financer l'hébergement et maintenir la gratuité totale de nos ressources, nous faisons appel à des fournisseurs tiers, y compris <strong>Google</strong>, qui utilisent des cookies (tels que le cookie DoubleClick) pour diffuser des annonces pertinentes en fonction des visites antérieures des utilisateurs sur SteinMath ou sur d'autres sites web.
                    </li>
                </ul>

                <div class="bg-slate-50 rounded-xl p-4 border border-slate-200/80 text-xs sm:text-sm space-y-2">
                    <p class="font-bold text-slate-900">Contrôle et désactivation des cookies publicitaires :</p>
                    <p class="text-slate-600 leading-relaxed">
                        Grâce à l'utilisation des cookies publicitaires, Google et ses partenaires adaptent les annonces qui vous sont présentées en fonction de votre navigation. Vous avez à tout moment la liberté de :
                    </p>
                    <ul class="list-disc list-inside text-slate-600 space-y-1">
                        <li>
                            Désactiver la publicité personnalisée de Google en consultant la page officielle des <a href="https://adssettings.google.com" target="_blank" rel="noopener noreferrer" class="text-blue-700 font-semibold underline">Paramètres des annonces Google</a> ;
                        </li>
                        <li>
                            En savoir plus sur la manière dont Google utilise les données lorsque vous consultez les sites de ses partenaires sur <a href="https://policies.google.com/technologies/partner-sites?hl=fr" target="_blank" rel="noopener noreferrer" class="text-blue-700 font-semibold underline">Règles de confidentialité et conditions d'utilisation de Google</a> ;
                        </li>
                        <li>
                            Configurer directement votre navigateur web (Chrome, Firefox, Safari, Edge) pour refuser ou supprimer tout ou partie des cookies. Le blocage des cookies publicitaires n'empêche en aucun cas la consultation des cours et le téléchargement des PDF sur SteinMath.
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        {{-- Section 6: Durée de Conservation --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    6
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Durée de Conservation des Données</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-3 pt-2">
                <p>
                    Conformément à l'article 3 (alinéa 1-e) de la loi n° 09-08, les données sont conservées pendant une durée n'excédant pas celle nécessaire à la réalisation des finalités pour lesquelles elles sont collectées :
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                        <p class="font-bold text-slate-900 mb-1">Messages de contact & e-mails</p>
                        <p class="text-slate-600">Conservés pendant une durée maximale de <strong>12 mois</strong> à compter du traitement de votre demande, puis supprimés.</p>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                        <p class="font-bold text-slate-900 mb-1">Journaux techniques (Logs) & Cookies</p>
                        <p class="text-slate-600">Les logs de sécurité et cookies de mesure d'audience sont conservés pour une durée maximale de <strong>12 à 13 mois</strong> conformément aux standards en vigueur.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 7: Vos Droits (Loi Marocaine 09-08) --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    7
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Vos Droits Légaux (Loi Marocaine n° 09-08)</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-3 pt-2">
                <p>
                    En vertu des articles 5, 7, 8 et 9 de la loi n° 09-08 relative à la protection des personnes physiques à l'égard du traitement des données à caractère personnel au Maroc, vous disposez des droits suivants :
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs sm:text-sm">
                    <div class="p-3.5 rounded-xl border border-slate-200/70 bg-slate-50/50">
                        <strong class="text-slate-900 block mb-0.5">Droit à l'information (Article 5)</strong>
                        <span>Être informé de manière expresse et précise sur les finalités du traitement de vos données.</span>
                    </div>
                    <div class="p-3.5 rounded-xl border border-slate-200/70 bg-slate-50/50">
                        <strong class="text-slate-900 block mb-0.5">Droit d'accès (Article 7)</strong>
                        <span>Obtenir la confirmation que des données vous concernant font ou ne font pas l'objet d'un traitement.</span>
                    </div>
                    <div class="p-3.5 rounded-xl border border-slate-200/70 bg-slate-50/50">
                        <strong class="text-slate-900 block mb-0.5">Droit de rectification et d'effacement (Article 8)</strong>
                        <span>Demander la mise à jour, la rectification, le verrouillage ou l'effacement de vos données personnelles.</span>
                    </div>
                    <div class="p-3.5 rounded-xl border border-slate-200/70 bg-slate-50/50">
                        <strong class="text-slate-900 block mb-0.5">Droit d'opposition (Article 9)</strong>
                        <span>Vous opposer, pour des motifs légitimes, à ce que des données vous concernant fassent l'objet d'un traitement.</span>
                    </div>
                </div>

                <div class="mt-4 p-4 rounded-xl bg-blue-50/70 border border-blue-200/80 text-xs sm:text-sm text-blue-950">
                    <p class="font-bold mb-1">Comment exercer vos droits ?</p>
                    <p>
                        Vous pouvez exercer ces droits gratuitement à tout moment en nous contactant par e-mail à l'adresse :
                        <a href="mailto:contact@steinmath.com" class="font-bold underline text-blue-700">contact@steinmath.com</a>
                        ou via notre <a href="{{ route('contact') }}" class="font-bold underline text-blue-700">Formulaire de Contact</a>. Nous traiterons votre demande dans les meilleurs délais.
                    </p>
                </div>
            </div>
        </section>

        {{-- Section 8: Sécurité des Données --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    8
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Sécurité & Chiffrement (Article 23 de la Loi 09-08)</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-3 pt-2">
                <p>
                    Conformément aux articles 23 et suivants de la loi n° 09-08, SteinMath met en œuvre toutes les mesures techniques et organisationnelles appropriées pour garantir la confidentialité et l'intégrité des données :
                </p>
                <ul class="list-disc list-inside text-xs sm:text-sm space-y-1.5 text-slate-600">
                    <li>Chiffrement intégral des communications via le protocole sécurisé <strong>HTTPS (SSL/TLS)</strong> ;</li>
                    <li>Protection des serveurs par pare-feu applicatif et mises à jour de sécurité régulières ;</li>
                    <li>Accès à l'interface d'administration strictement restreint et protégé par authentification forte.</li>
                </ul>
            </div>
        </section>

        {{-- Section 9: Modification & Contact --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    9
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Mise à jour & Contact</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-3 pt-2">
                <p>
                    SteinMath se réserve le droit d'actualiser la présente Politique de Confidentialité afin de refléter toute évolution législative au Maroc ou toute mise à jour technique de ses services.
                </p>
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4 p-5 rounded-xl bg-slate-50 border border-slate-200/80 mt-4">
                    <div>
                        <p class="font-bold text-slate-900 text-sm">Une question concernant cette politique ou vos données ?</p>
                        <p class="text-xs text-slate-600 mt-0.5">Notre équipe à Marrakech est à votre écoute pour toute demande d'information.</p>
                    </div>
                    <a href="{{ route('contact') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-all shadow-sm shrink-0">
                        <span>Nous Contacter</span>
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                </div>
            </div>
        </section>

    </div>

@endsection