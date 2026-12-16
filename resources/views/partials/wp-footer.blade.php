{{-- Equivalent of wp_footer() output on the live site, in the same order. --}}
@include('partials.lightbox-scripts')
@include('partials.legacy.wp-footer-core')
@stack('block_supports')
			<script id="custom-footer-js" src="{{ $themeUri }}/template-parts/footer/custom-footer.js"></script>
<script id="index-js" src="{{ $themeUri }}/assets/js/index.js?ver=7.1.5"></script>
<script id="custom1-js" src="{{ $themeUri }}/assets/js/custom1.js?ver=7.1.5"></script>
<script id="cdn-slider-js" src="{{ $themeUri }}/assets/js/cdn-slider.js?ver=7.1.5"></script>
<script id="aos-animation-js" src="{{ $themeUri }}/assets/js/aos-animation.js?ver=7.1.5"></script>
@include('partials.legacy.wp-footer-generate-menu')
<script id="generate-menu-js" src="{{ url('/wp-content/themes/generatepress/assets/js/menu.min.js') }}?ver=3.6.1"></script>
@stack('elementor_footer')
