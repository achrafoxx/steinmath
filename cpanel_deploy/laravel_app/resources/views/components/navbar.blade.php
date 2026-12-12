@php
    $allLevels = \App\Models\Level::orderBy('order')->get()->groupBy('cycle');
    $navSettings = \App\Models\SiteSetting::getSettings();
    $navLogoUrl = !empty($navSettings->site_logo)
        ? (function_exists('steinmath_optimized_logo_url') ? steinmath_optimized_logo_url($navSettings->site_logo) : asset('storage/' . $navSettings->site_logo))
        : null;
@endphp

<header class="bg-white/95 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-50 shadow-[0_2px_15px_-3px_rgba(0,0,0,0.03)]"
        x-data="{ activeDropdown: null, mobileOpen: false }"
        @click.outside="activeDropdown = null"
        @keydown.escape.window="activeDropdown = null; mobileOpen = false">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-[72px]">

            {{-- Brand Logo (Dimensions fixes + fetchpriority=high pour LCP optimal et CLS=0) --}}
            <div class="shrink-0 flex items-center mr-8 lg:mr-10">
                <a href="{{ route('home') }}" class="group flex items-center gap-2.5 transition-transform duration-200 hover:scale-[1.02]">
                    @if($navLogoUrl)
                        <img src="{{ $navLogoUrl }}"
                             alt="SteinMath Logo"
                             width="168"
                             height="56"
                             fetchpriority="high"
                             decoding="sync"
                             class="h-14 w-auto object-contain">
                    @else
                        {{-- Human-crafted Math Emblem Logo --}}
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 flex items-center justify-center text-white shadow-md shadow-blue-500/25 group-hover:shadow-blue-600/35 transition-all">
                            <span class="text-xl font-bold font-serif select-none">∑</span>
                        </div>
                        <div class="flex flex-col">
                            <div class="flex items-center tracking-tight leading-none text-2xl font-black">
                                <span class="text-slate-900">Stein</span>
                                <span class="text-blue-600">Math</span>
                            </div>
                            <span class="text-[10px] font-semibold text-slate-400 tracking-wider uppercase mt-0.5">Cursus Marocain</span>
                        </div>
                    @endif
                </a>
            </div>

            {{-- Desktop Navigation (Only ONE dropdown active at a time) --}}
            <nav class="hidden lg:flex items-center space-x-1" @mouseleave="activeDropdown = null">

                {{-- Accueil --}}
                <a href="{{ route('home') }}"
                   class="whitespace-nowrap px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('home') ? 'text-blue-600 bg-blue-50/80' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                    Accueil
                </a>

                {{-- Collège Dropdown --}}
                @if($allLevels->has('Collège'))
                <div class="relative"
                     @mouseenter="activeDropdown = 'college'">
                    <button type="button"
                            @click="activeDropdown = activeDropdown === 'college' ? null : 'college'"
                            :class="activeDropdown === 'college' ? 'text-blue-600 bg-blue-50/80' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50'"
                            class="whitespace-nowrap px-3 py-2 rounded-xl text-sm font-semibold flex items-center gap-1.5 transition-all duration-150">
                        <span>Collège</span>
                        <svg class="w-4 h-4 transition-transform duration-200" :class="activeDropdown === 'college' ? 'rotate-180 text-blue-600' : 'text-slate-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="activeDropdown === 'college'"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                         x-cloak
                         style="display: none;"
                         class="absolute left-0 mt-1 w-64 bg-white rounded-2xl shadow-xl shadow-slate-900/10 border border-slate-100 p-2 z-50">
                        <div class="px-3 py-1.5 border-b border-slate-100 mb-1">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Enseignement Collégial</span>
                        </div>
                        <div class="space-y-0.5">
                            @foreach($allLevels['Collège'] as $level)
                                <a href="{{ route('lessons.level', $level->slug) }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium text-slate-700 hover:bg-blue-50/70 hover:text-blue-700 transition-colors group">
                                    <span class="truncate">{{ $level->name }}</span>
                                    <span class="ml-2 text-xs font-bold bg-blue-100 text-blue-700 px-2 py-0.5 rounded-md group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                        {{ $level->code }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif

                {{-- Tronc Commun Dropdown --}}
                @if($allLevels->has('Tronc Commun'))
                <div class="relative"
                     @mouseenter="activeDropdown = 'tc'">
                    <button type="button"
                            @click="activeDropdown = activeDropdown === 'tc' ? null : 'tc'"
                            :class="activeDropdown === 'tc' ? 'text-blue-600 bg-blue-50/80' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50'"
                            class="whitespace-nowrap px-3 py-2 rounded-xl text-sm font-semibold flex items-center gap-1.5 transition-all duration-150">
                        <span>Tronc Commun</span>
                        <svg class="w-4 h-4 transition-transform duration-200" :class="activeDropdown === 'tc' ? 'rotate-180 text-blue-600' : 'text-slate-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="activeDropdown === 'tc'"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                         x-cloak
                         style="display: none;"
                         class="absolute left-0 mt-1 w-68 bg-white rounded-2xl shadow-xl shadow-slate-900/10 border border-slate-100 p-2 z-50">
                        <div class="px-3 py-1.5 border-b border-slate-100 mb-1">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tronc Commun Lycée</span>
                        </div>
                        <div class="space-y-0.5">
                            @foreach($allLevels['Tronc Commun'] as $level)
                                <a href="{{ route('lessons.level', $level->slug) }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium text-slate-700 hover:bg-orange-50/70 hover:text-orange-700 transition-colors group">
                                    <span class="truncate">{{ $level->name }}</span>
                                    <span class="ml-2 text-xs font-bold bg-orange-100 text-orange-700 px-2 py-0.5 rounded-md group-hover:bg-orange-600 group-hover:text-white transition-colors">
                                        {{ $level->code }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif

                {{-- 1ère Bac Dropdown --}}
                @if($allLevels->has('1ère Bac'))
                <div class="relative"
                     @mouseenter="activeDropdown = '1bac'">
                    <button type="button"
                            @click="activeDropdown = activeDropdown === '1bac' ? null : '1bac'"
                            :class="activeDropdown === '1bac' ? 'text-blue-600 bg-blue-50/80' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50'"
                            class="whitespace-nowrap px-3 py-2 rounded-xl text-sm font-semibold flex items-center gap-1.5 transition-all duration-150">
                        <span>1ère Bac</span>
                        <svg class="w-4 h-4 transition-transform duration-200" :class="activeDropdown === '1bac' ? 'rotate-180 text-blue-600' : 'text-slate-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="activeDropdown === '1bac'"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                         x-cloak
                         style="display: none;"
                         class="absolute left-0 mt-1 w-72 bg-white rounded-2xl shadow-xl shadow-slate-900/10 border border-slate-100 p-2 z-50">
                        <div class="px-3 py-1.5 border-b border-slate-100 mb-1">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">1ère Année Baccalauréat</span>
                        </div>
                        <div class="space-y-0.5">
                            @foreach($allLevels['1ère Bac'] as $level)
                                <a href="{{ route('lessons.level', $level->slug) }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium text-slate-700 hover:bg-emerald-50/70 hover:text-emerald-700 transition-colors group">
                                    <span class="truncate">{{ $level->name }}</span>
                                    <span class="ml-2 text-xs font-bold bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-md group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                                        {{ $level->code }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif

                {{-- 2ème Bac Dropdown --}}
                @if($allLevels->has('2ème Bac'))
                <div class="relative"
                     @mouseenter="activeDropdown = '2bac'">
                    <button type="button"
                            @click="activeDropdown = activeDropdown === '2bac' ? null : '2bac'"
                            :class="activeDropdown === '2bac' ? 'text-blue-600 bg-blue-50/80' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50'"
                            class="whitespace-nowrap px-3 py-2 rounded-xl text-sm font-semibold flex items-center gap-1.5 transition-all duration-150">
                        <span>2ème Bac</span>
                        <svg class="w-4 h-4 transition-transform duration-200" :class="activeDropdown === '2bac' ? 'rotate-180 text-blue-600' : 'text-slate-400'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="activeDropdown === '2bac'"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                         x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                         x-cloak
                         style="display: none;"
                         class="absolute right-0 mt-1 w-72 bg-white rounded-2xl shadow-xl shadow-slate-900/10 border border-slate-100 p-2 z-50">
                        <div class="px-3 py-1.5 border-b border-slate-100 mb-1">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">2ème Année Baccalauréat (National)</span>
                        </div>
                        <div class="space-y-0.5">
                            @foreach($allLevels['2ème Bac'] as $level)
                                <a href="{{ route('lessons.level', $level->slug) }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium text-slate-700 hover:bg-rose-50/70 hover:text-rose-700 transition-colors group">
                                    <span class="truncate">{{ $level->name }}</span>
                                    <span class="ml-2 text-xs font-bold bg-rose-100 text-rose-700 px-2 py-0.5 rounded-md group-hover:bg-rose-600 group-hover:text-white transition-colors">
                                        {{ $level->code }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif

                {{-- À Propos --}}
                <a href="{{ route('about') }}"
                   class="whitespace-nowrap px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('about') ? 'text-blue-600 bg-blue-50/80' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                    À Propos
                </a>

                {{-- Contact --}}
                <a href="{{ route('contact') }}"
                   class="whitespace-nowrap px-3 py-2 rounded-xl text-sm font-semibold transition-all duration-150 {{ request()->routeIs('contact') ? 'text-blue-600 bg-blue-50/80' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                    Contact
                </a>
            </nav>

            {{-- Right Search Bar & Mobile Hamburger --}}
            <div class="flex items-center gap-3">

                {{-- Search Bar with shortcut hint (Compact & Sleek) --}}
                <form action="{{ route('lessons.search') }}" method="GET" class="hidden md:flex items-center relative">
                    <div class="relative w-40 lg:w-48 focus-within:w-56 transition-all duration-200">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text"
                               name="q"
                               value="{{ request('q') }}"
                               placeholder="Chercher..."
                               class="w-full pl-8 pr-7 py-1.5 text-xs bg-slate-100/80 hover:bg-slate-100 focus:bg-white text-slate-800 placeholder-slate-400 rounded-lg border border-transparent focus:border-blue-400 focus:ring-2 focus:ring-blue-100 focus:outline-none transition-all">
                        <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[9px] font-mono text-slate-400 bg-white border border-slate-200 px-1 py-0.5 rounded shadow-2xs">
                            ↵
                        </span>
                    </div>
                </form>

                {{-- Mobile Menu Trigger Button --}}
                <button type="button"
                        @click="mobileOpen = !mobileOpen"
                        aria-label="Menu principal"
                        class="lg:hidden p-2.5 rounded-xl text-slate-600 hover:text-blue-600 hover:bg-slate-100 transition-colors">
                    <svg x-show="!mobileOpen" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg x-show="mobileOpen" x-cloak style="display: none;" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Full Navigation Drawer (style="display: none;" garantit CLS = 0.00 avant chargement JS) --}}
        <div x-show="mobileOpen"
             x-data="{ openCycle: null }"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             x-cloak
             style="display: none;"
             class="lg:hidden border-t border-slate-100 py-4 space-y-4">

            {{-- Mobile Search --}}
            <form action="{{ route('lessons.search') }}" method="GET" class="relative">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Rechercher un chapitre, cours..."
                       class="w-full pl-9 pr-4 py-2 text-sm bg-slate-100 rounded-xl border-none focus:ring-2 focus:ring-blue-500 text-slate-800">
            </form>

            {{-- Mobile Links & Collapsible Accordions --}}
            <div class="flex flex-col space-y-1.5">
                {{-- 1. Accueil --}}
                <a href="{{ route('home') }}"
                   class="px-3 py-2.5 rounded-xl text-sm font-medium text-slate-700 hover:bg-blue-50/80 hover:text-blue-600 transition-colors {{ request()->routeIs('home') ? 'bg-blue-50/80 text-blue-600 font-semibold' : '' }}">
                    Accueil
                </a>

                {{-- 2. Accordions for the 4 Educational Cycles (default closed) --}}
                @foreach($allLevels as $cycle => $cycleLevels)
                    @php
                        $cycleKey = \Illuminate\Support\Str::slug($cycle);
                        $dotColor = 'bg-slate-400';
                        if ($cycle === 'Collège') $dotColor = 'bg-blue-500';
                        elseif ($cycle === 'Tronc Commun') $dotColor = 'bg-amber-500';
                        elseif ($cycle === '1ère Bac') $dotColor = 'bg-emerald-500';
                        elseif ($cycle === '2ème Bac') $dotColor = 'bg-rose-500';
                    @endphp
                    <div class="border border-slate-200/80 rounded-xl overflow-hidden bg-white">
                        <button type="button"
                                @click="openCycle = (openCycle === '{{ $cycleKey }}' ? null : '{{ $cycleKey }}')"
                                class="w-full px-3 py-2.5 text-sm font-semibold flex items-center justify-between text-slate-700 hover:text-blue-600 hover:bg-slate-50 transition-colors">
                            <div class="flex items-center gap-2.5">
                                <span class="w-2 h-2 rounded-full {{ $dotColor }}"></span>
                                <span>{{ $cycle }}</span>
                            </div>
                            <svg class="w-4 h-4 text-slate-400 transition-transform duration-200"
                                 :class="openCycle === '{{ $cycleKey }}' ? 'rotate-180 text-blue-600' : ''"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="openCycle === '{{ $cycleKey }}'"
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 -translate-y-1"
                             x-cloak
                             style="display: none;"
                             class="flex flex-col gap-1 pl-3 pr-2 pt-1 pb-2 border-t border-slate-100 bg-slate-50/60">
                            @foreach($cycleLevels as $level)
                                <a href="{{ route('lessons.level', $level->slug) }}"
                                   class="text-sm text-slate-700 hover:text-blue-600 hover:bg-blue-50/70 py-2 px-3 rounded-lg flex items-center justify-between transition-colors">
                                    <span class="font-medium pr-2">{{ $level->name }}</span>
                                    <span class="font-bold text-[11px] px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-700 shadow-2xs shrink-0">
                                        {{ $level->code }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                {{-- 3. Divider & Static Pages --}}
                <div class="border-t border-slate-200/80 pt-2 mt-2 flex flex-col space-y-1">
                    <a href="{{ route('about') }}"
                       class="px-3 py-2.5 rounded-xl text-sm font-medium text-slate-700 hover:bg-blue-50/80 hover:text-blue-600 transition-colors {{ request()->routeIs('about') ? 'bg-blue-50/80 text-blue-600 font-semibold' : '' }}">
                        À Propos
                    </a>
                    <a href="{{ route('contact') }}"
                       class="px-3 py-2.5 rounded-xl text-sm font-medium text-slate-700 hover:bg-blue-50/80 hover:text-blue-600 transition-colors {{ request()->routeIs('contact') ? 'bg-blue-50/80 text-blue-600 font-semibold' : '' }}">
                        Contact
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>