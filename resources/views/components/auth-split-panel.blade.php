@props(['headline', 'subtitle', 'footer'])

<aside class="sp-panel">
    <div class="sp-logo">Zeus Doughnuts</div>
    <div class="sp-panel-center">
        <div class="sp-panel-copy">
            <h2 class="sp-enter sp-enter--one">{{ $headline }}</h2>
            <p class="sp-enter sp-enter--two">{{ $subtitle }}</p>
        </div>
        <div class="sp-visual" aria-hidden="true">
            @if (file_exists(public_path('images/donut.webp')))
                <div class="sp-donut-float">
                    <span class="sp-donut-glow"></span>
                    <img
                        class="sp-donut"
                        src="{{ asset('images/donut.webp') }}"
                        alt=""
                        width="500"
                        height="500"
                        loading="eager"
                        decoding="async"
                    >
                </div>
            @endif
        </div>
    </div>
    <p class="sp-quote">{{ $footer }}</p>
    <div class="sp-decoration" aria-hidden="true">
        <span class="sp-blob sp-blob--one"></span>
        <span class="sp-blob sp-blob--two"></span>
        <span class="sp-blob sp-blob--three"></span>
    </div>
</aside>
