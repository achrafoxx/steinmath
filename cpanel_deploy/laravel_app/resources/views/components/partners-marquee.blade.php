@php
    $partners = \App\Models\Partner::where('is_active', true)
        ->whereNotNull('logo_path')
        ->where('logo_path', '!=', '')
        ->orderBy('sort_order')
        ->get();
@endphp

@if($partners->isNotEmpty())
    @php
        $displayPartners = collect();
        $multiplier = max(1, (int) ceil(8 / $partners->count()));
        for ($i = 0; $i < $multiplier; $i++) {
            $displayPartners = $displayPartners->concat($partners);
        }
    @endphp

    <style>
        @keyframes partner-marquee {
            0% { transform: translateX(0%); }
            100% { transform: translateX(-50%); }
        }
        .partner-marquee-track {
            display: flex;
            width: max-content;
            animation: partner-marquee 28s linear infinite;
        }
        .partner-marquee-track:hover {
            animation-play-state: paused;
        }
    </style>

    <section class="bg-white border-t border-slate-200/80 py-10 sm:py-12 mb-0 overflow-hidden" aria-label="Nos Collaborateurs et Partenaires">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h3 class="text-sm font-bold uppercase tracking-widest text-slate-500 text-center mb-8">
                Nos Collaborateurs & Partenaires
            </h3>
        </div>

        {{-- Marquee Slider Container with Fade Masks --}}
        <div class="relative w-full overflow-hidden select-none py-2">
            {{-- Soft Left & Right Fade Masks --}}
            <div class="pointer-events-none absolute inset-y-0 left-0 w-20 sm:w-32 bg-gradient-to-r from-white to-transparent z-10"></div>
            <div class="pointer-events-none absolute inset-y-0 right-0 w-20 sm:w-32 bg-gradient-to-l from-white to-transparent z-10"></div>

            {{-- Horizontal Scrolling Track (50% Loop) --}}
            <div class="flex overflow-hidden">
                <div class="partner-marquee-track items-center gap-14 sm:gap-20 pr-14 sm:pr-20">
                    {{-- Set 1 --}}
                    @foreach($displayPartners as $partner)
                        @php
                            $logoUrl = asset('storage/' . $partner->logo_path);
                        @endphp
                        @if(!empty($partner->website_url))
                            <a href="{{ $partner->website_url }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="flex items-center justify-center shrink-0 px-4 group/item"
                               title="{{ $partner->name }}">
                                <img src="{{ $logoUrl }}"
                                     alt="{{ $partner->name }}"
                                     class="h-20 sm:h-24 md:h-28 w-auto max-w-[220px] object-contain opacity-95 group-hover/item:opacity-100 group-hover/item:scale-105 transition-all duration-300"
                                     loading="lazy">
                            </a>
                        @else
                            <div class="flex items-center justify-center shrink-0 px-4" title="{{ $partner->name }}">
                                <img src="{{ $logoUrl }}"
                                     alt="{{ $partner->name }}"
                                     class="h-20 sm:h-24 md:h-28 w-auto max-w-[220px] object-contain opacity-95 hover:opacity-100 hover:scale-105 transition-all duration-300"
                                     loading="lazy">
                            </div>
                        @endif
                    @endforeach

                    {{-- Set 2 (Exact Duplicate for Seamless -50% Loop) --}}
                    @foreach($displayPartners as $partner)
                        @php
                            $logoUrl = asset('storage/' . $partner->logo_path);
                        @endphp
                        @if(!empty($partner->website_url))
                            <a href="{{ $partner->website_url }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               tabindex="-1"
                               class="flex items-center justify-center shrink-0 px-4 group/item"
                               title="{{ $partner->name }}">
                                <img src="{{ $logoUrl }}"
                                     alt="{{ $partner->name }}"
                                     class="h-20 sm:h-24 md:h-28 w-auto max-w-[220px] object-contain opacity-95 group-hover/item:opacity-100 group-hover/item:scale-105 transition-all duration-300"
                                     loading="lazy">
                            </a>
                        @else
                            <div class="flex items-center justify-center shrink-0 px-4" title="{{ $partner->name }}">
                                <img src="{{ $logoUrl }}"
                                     alt="{{ $partner->name }}"
                                     class="h-20 sm:h-24 md:h-28 w-auto max-w-[220px] object-contain opacity-95 hover:opacity-100 hover:scale-105 transition-all duration-300"
                                     loading="lazy">
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endif
