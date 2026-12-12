@php
    $settings = $settings ?? \App\Models\SiteSetting::getSettings();
    $seo = $seo ?? (object) [
        'meta_title' => 'Conditions Générales d\'Utilisation (CGU) — SteinMath Maroc',
        'meta_description' => 'Conditions Générales d\'Utilisation (CGU) de SteinMath Maroc : cadre d\'usage pédagogique des ressources PDF, respect des droits d\'auteur et signalement.',
        'meta_keywords' => 'cgu steinmath, conditions utilisation, propriété intellectuelle, cours maths biof maroc',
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
                <span class="text-slate-900 font-semibold">Conditions Générales d'Utilisation</span>
            </nav>

            <div class="max-w-3xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold mb-3">
                    <svg class="w-3.5 h-3.5 text-amber-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>Cadre d'Usage Pédagogique, Propriété Intellectuelle & Signalement</span>
                </div>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    Conditions Générales d'Utilisation (CGU)
                </h1>
                <p class="text-slate-600 text-base sm:text-lg mt-3 leading-relaxed">
                    Règles d'accès et d'utilisation du projet éducatif indépendant SteinMath, respect de la propriété intellectuelle et procédure de retrait ou d'attribution des documents pédagogiques.
                </p>
                <div class="flex items-center gap-4 text-xs text-slate-600 mt-4">
                    <span>Dernière mise à jour : <strong>Novembre 2026</strong></span>
                    <span>•</span>
                    <span>Législation : <strong>Droit Marocain (Loi n° 2-00 & Loi n° 09-08)</strong></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Content Canvas --}}
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-8">

        {{-- KEY TRANSPARENCY & INTELLECTUAL PROPERTY NOTICE --}}
        <div class="bg-gradient-to-br from-amber-50 via-white to-orange-50/50 rounded-2xl border-2 border-amber-300/80 p-6 sm:p-8 shadow-sm">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-amber-600 text-white flex items-center justify-center text-2xl shrink-0 shadow-sm shadow-amber-500/20">
                    ⚖️
                </div>
                <div class="space-y-3">
                    <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-950 text-[11px] font-bold uppercase tracking-wider">
                        Transparence Éditoriale & Usage Pédagogique
                    </div>
                    <h2 class="text-lg sm:text-xl font-black text-slate-900">
                        Vocation Pédagogique & Respect des Droits d'Auteur
                    </h2>
                    <p class="text-slate-700 text-xs sm:text-sm leading-relaxed">
                        <strong>SteinMath</strong> est un projet éducatif marocain indépendant qui sélectionne, structure, synthétise et met gratuitement à disposition des ressources pédagogiques, des résumés de chapitres, des séries d'exercices et des sujets d'évaluation alignés sur le programme marocain de mathématiques (cursus international <strong>BIOF</strong>, du Collège au Baccalauréat), dans le strict respect de la propriété intellectuelle et des droits des auteurs.
                    </p>
                    <div class="p-4 rounded-xl bg-white/90 border border-amber-200/90 text-xs sm:text-sm text-amber-950 font-medium space-y-2">
                        <p class="flex items-start gap-2">
                            <span class="text-emerald-700 font-bold text-base shrink-0">✓</span>
                            <span><strong>Usage autorisé :</strong> Consultation en ligne, impression et téléchargement gratuits pour un <u>usage personnel, scolaire, éducatif et strictement non commercial</u> par les élèves, parents et enseignants.</span>
                        </p>
                        <p class="flex items-start gap-2">
                            <span class="text-rose-700 font-bold text-base shrink-0">✗</span>
                            <span><strong>Usage interdit :</strong> Toute revente, exploitation commerciale, extraction automatisée massive (scraping) ou republication à but lucratif de l'organisation éditoriale et des textes pédagogiques de SteinMath est interdite.</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 1: Objet des CGU & Acceptation --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    1
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Objet & Acceptation des Conditions</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-3 pt-2">
                <p>
                    Les présentes Conditions Générales d'Utilisation (ci-après « <strong>CGU</strong> ») régissent les modalités d'accès, de navigation et d'utilisation du site éducatif <strong>SteinMath</strong>, accessible à l'adresse <a href="https://steinmath.com" class="text-blue-700 font-medium hover:underline">https://steinmath.com</a>.
                </p>
                <p>
                    SteinMath est une initiative pédagogique marocaine indépendante dédiée à simplifier l'apprentissage des mathématiques pour les élèves du secondaire collégial et qualifiant au Maroc (filière BIOF). La navigation sur le site implique l'acceptation sans réserve des présentes CGU ainsi que de notre <a href="{{ route('privacy') }}" class="text-blue-700 font-medium hover:underline">Politique de Confidentialité</a>.
                </p>
            </div>
        </section>

        {{-- Section 2: Mentions Légales & Éditeur --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    2
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Mentions Légales & Identification de l'Éditeur</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-3 pt-2">
                <p>
                    Le site SteinMath est édité et administré à titre de projet éducatif indépendant :
                </p>
                <div class="bg-slate-50 rounded-xl p-5 border border-slate-200/70 text-xs sm:text-sm space-y-2 font-mono text-slate-800">
                    <p><strong>Nom du site :</strong> SteinMath Maroc (https://steinmath.com)</p>
                    <p><strong>Statut :</strong> Projet éducatif marocain indépendant (non affilié au Ministère de l'Éducation Nationale ni à un organisme gouvernemental)</p>
                    <p><strong>Responsable éditorial :</strong> Équipe pédagogique SteinMath</p>
                    <p><strong>Localisation :</strong> Marrakech, Royaume du Maroc</p>
                    <p><strong>Courrier électronique officiel :</strong> <a href="mailto:contact@steinmath.com" class="text-blue-700 hover:underline">contact@steinmath.com</a></p>
                    <p><strong>Hébergement technique :</strong> Infrastructure Cloud sécurisée — Namecheap, Inc.</p>
                </div>
            </div>
        </section>

        {{-- Section 3: Propriété Intellectuelle & Curation Pédagogique --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center font-bold text-sm">
                    3
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Propriété Intellectuelle & Statut des Ressources</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-4 pt-2">
                <p>
                    Conformément aux dispositions de la <strong>loi marocaine n° 2-00 relative aux droits d'auteur et droits voisins</strong> (modifiée et complétée par les lois n° 34-05 et n° 79-12), SteinMath distingue clairement les éléments suivants :
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs sm:text-sm">
                    <div class="p-3.5 rounded-xl border border-slate-200/70 bg-slate-50/70">
                        <strong class="text-slate-900 block mb-1">🎨 Plateforme, Textes & Synthèses</strong>
                        <span>L'architecture du site, le code source, l'identité visuelle SteinMath, le classement par chapitre ainsi que les présentations, résumés de cours et conseils méthodologiques rédigés sur les pages web sont protégés par le droit d'auteur.</span>
                    </div>
                    <div class="p-3.5 rounded-xl border border-slate-200/70 bg-slate-50/70">
                        <strong class="text-slate-900 block mb-1">📄 Supports PDF & Séries d'Exercices</strong>
                        <span>SteinMath organise et met à disposition des supports de cours, fiches de révision et séries d'exercices conformes au programme BIOF à des fins exclusivement éducatives et gratuites, dans le respect des droits moraux et patrimoniaux de leurs auteurs respectifs.</span>
                    </div>
                    <div class="p-3.5 rounded-xl border border-slate-200/70 bg-slate-50/70">
                        <strong class="text-slate-900 block mb-1">🏛️ Sujets d'Examens & Évaluations</strong>
                        <span>Les sujets d'examens nationaux, régionaux et locaux sont partagés à titre strictement documentaire et pédagogique pour permettre l'entraînement des candidats aux épreuves officielles, sans revendication de propriété sur les énoncés ministériels.</span>
                    </div>
                    <div class="p-3.5 rounded-xl border border-slate-200/70 bg-slate-50/70">
                        <strong class="text-slate-900 block mb-1">🎓 Usage Scolaire Non Lucratif</strong>
                        <span>Les élèves et enseignants peuvent librement lire et télécharger les documents pour le travail personnel ou en classe, en conservant les mentions d'origine figurant sur les fichiers.</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 4: Procédure DMCA / Retrait & Attribution de Droits d'Auteur --}}
        <section class="bg-white rounded-2xl border border-blue-200/90 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    4
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Procédure de Signalement & Retrait (DMCA / Droits d'Auteur)</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-3 pt-2">
                <p>
                    SteinMath attache une importance absolue au respect du travail des enseignants, inspecteurs et auteurs d'ouvrages pédagogiques. Si vous êtes l'auteur ou l'ayant droit légitime d'un document référencé sur SteinMath et que vous souhaitez demander <strong>l'ajout d'une mention de paternité, la mise à jour ou le retrait immédiat</strong> d'un fichier PDF :
                </p>
                <ol class="list-decimal list-inside text-xs sm:text-sm space-y-2 text-slate-700 bg-slate-50 p-4 rounded-xl border border-slate-200/80">
                    <li>Envoyez une notification écrite à l'adresse officielle <a href="mailto:contact@steinmath.com" class="text-blue-700 font-bold underline">contact@steinmath.com</a> (ou via notre <a href="{{ route('contact') }}" class="text-blue-700 font-bold underline">Formulaire de Contact</a>) avec l'objet « <em>Droits d'auteur / Demande de retrait</em> ».</li>
                    <li>Indiquez l'URL exacte de la page ou du fichier concerné sur <code>steinmath.com</code>.</li>
                    <li>Précisez votre identité (enseignant, établissement, éditeur ou titulaire des droits) ainsi que la nature de votre demande (crédit d'auteur ou suppression).</li>
                </ol>
                <p class="text-xs sm:text-sm text-slate-600">
                    Dès réception d'une demande valide, notre équipe s'engage à vérifier le signalement et à procéder au retrait ou à la modification demandée dans un délai de <strong>48 à 72 heures ouvrables</strong>.
                </p>
            </div>
        </section>

        {{-- Section 5: Accès au Service, Gratuité & Publicité --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    5
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Disponibilité du Service, Gratuité & Financement</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-3 pt-2">
                <p>
                    L'accès aux ressources de SteinMath est <strong>100% gratuit et libre</strong>, sans abonnement ni création de compte obligatoire. Afin de financer l'hébergement serveur, la bande passante et la maintenance technique tout en garantissant cette gratuité pour tous les élèves, la plateforme peut afficher des annonces publicitaires gérées par des réseaux certifiés tels que <strong>Google AdSense</strong>.
                </p>
                <p>
                    SteinMath met tout en œuvre pour assurer une disponibilité continue du site, mais se réserve la possibilité d'interrompre temporairement l'accès pour des opérations de maintenance ou de mise à jour pédagogique.
                </p>
            </div>
        </section>

        {{-- Section 6: Limitation de Responsabilité Pédagogique --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    6
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Limitation de Responsabilité Pédagogique & Liens Externes</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-3 pt-2">
                <p>
                    Les résumés, explications et séries d'exercices proposés sur SteinMath sont préparés et vérifiés avec soin en cohérence avec les orientations pédagogiques officielles du programme marocain BIOF. Néanmoins, si une coquille typographique ou erreur matérielle subsiste, nous invitons les lecteurs à nous la signaler à <a href="mailto:contact@steinmath.com" class="text-blue-700 font-medium hover:underline">contact@steinmath.com</a> pour correction rapide.
                </p>
                <p>
                    Les supports mis en ligne constituent un complément d'étude au cours dispensé en classe par les professeurs. Le site peut également contenir des liens hypertextes vers des références académiques ou encyclopédiques externes sur lesquelles SteinMath n'exerce aucun contrôle éditorial.
                </p>
            </div>
        </section>

        {{-- Section 7: Droit Applicable & Contact --}}
        <section class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold text-sm">
                    7
                </div>
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Droit Applicable & Contact Officiel</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed space-y-3 pt-2">
                <p>
                    Les présentes Conditions Générales d'Utilisation sont régies par le <strong>droit en vigueur au Royaume du Maroc</strong> (notamment la loi n° 2-00 et la loi n° 09-08). En cas de différend, une solution amiable sera recherchée en priorité avant toute saisine des tribunaux compétents de Marrakech (Maroc).
                </p>
                <div class="p-5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mt-2">
                    <div class="text-xs sm:text-sm space-y-1">
                        <p class="font-bold text-slate-900">Équipe Pédagogique SteinMath</p>
                        <p class="text-slate-600">Marrakech, Royaume du Maroc</p>
                        <p class="text-slate-600">E-mail officiel : <a href="mailto:contact@steinmath.com" class="text-blue-700 font-medium hover:underline">contact@steinmath.com</a></p>
                    </div>
                    <a href="{{ route('contact') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-blue-600 text-white text-xs font-bold transition-all shadow-sm shrink-0">
                        <span>Formulaire de Contact</span>
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                </div>
            </div>
        </section>

    </div>

@endsection
