@if ($customBoxes->isNotEmpty() && blank($search))
    <section id="custom-boxes"
        class="px-4 sm:px-8 lg:px-14 py-14 bg-gradient-to-b from-amber-50/70 to-zeus-cream-surface border-t border-amber-200/50">
        <div class="max-w-7xl mx-auto space-y-8">
            <div class="text-center max-w-2xl mx-auto space-y-2">
                <span class="text-xs font-black uppercase tracking-wider text-zeus-orange">CUSTOM BOXES</span>
                <h2 class="text-3xl sm:text-4xl font-display font-black text-zeus-chocolate uppercase">
                    Build Your Own Box
                </h2>
                <p class="text-xs sm:text-sm text-gray-600 font-medium">
                    Pick your favorite flavors and make a box that is uniquely yours.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
                @foreach ($customBoxes as $customBox)
                    @php
                        $returnUrl = route('home', [], false) . '#custom-boxes';
                        $customBoxUrl = route('products.show', $customBox->slug) . '?' . http_build_query(['return_to' => $returnUrl]);
                    @endphp

                    <article
                        class="bg-white rounded-2xl md:rounded-3xl p-4 md:p-5 border border-amber-100/80 shadow-xs md:shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col justify-between group">
                        <div>
                            <div class="flex items-center justify-between gap-3 mb-3">
                                <span class="text-[10px] md:text-xs font-black uppercase px-2.5 py-1 rounded-full bg-purple-100 text-purple-800">
                                    CUSTOM BOX
                                </span>
                                <span class="text-lg md:text-xl font-black text-zeus-pink">
                                    {{ format_currency($customBox->price) }}
                                </span>
                            </div>

                            <a href="{{ $customBoxUrl }}"
                                class="block aspect-[4/3] p-3 bg-amber-50/40 rounded-xl md:rounded-2xl mb-4 hover:bg-amber-100/40 transition-colors">
                                <img src="{{ asset($customBox->image ?: 'images/products/box-signature-6.svg') }}"
                                    alt="{{ $customBox->name }}" class="w-full h-full object-contain drop-shadow-md">
                            </a>

                            <h3 class="font-display font-bold text-base md:text-lg text-zeus-chocolate mb-1">
                                <a href="{{ $customBoxUrl }}" class="hover:text-zeus-pink transition-colors">
                                    {{ $customBox->name }}
                                </a>
                            </h3>
                            <p class="text-xs text-gray-500 mb-3 font-medium line-clamp-2">
                                {{ $customBox->description }}
                            </p>
                            <p class="text-xs font-bold text-zeus-chocolate">
                                Pick {{ $customBox->box_size }} flavors
                            </p>
                        </div>

                        <a href="{{ $customBoxUrl }}"
                            class="mt-4 w-full font-bold text-xs py-2.5 md:py-3 rounded-xl md:rounded-2xl flex items-center justify-center transition-all shadow-xs active:scale-95 bg-zeus-pink hover:bg-zeus-pink-hover text-white">
                            Customize Box ({{ $customBox->box_size }})
                        </a>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
