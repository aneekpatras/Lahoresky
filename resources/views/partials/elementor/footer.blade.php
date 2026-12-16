<script id="elementor-webpack-runtime-js" src="{{ url('/wp-content/plugins/elementor/assets/js/webpack.runtime.min.js') }}?ver=4.3.2"></script>
<script id="elementor-frontend-modules-js" src="{{ url('/wp-content/plugins/elementor/assets/js/frontend-modules.min.js') }}?ver=4.3.2"></script>
<script id="jquery-ui-core-js-before">
jQuery.uiBackCompat = true;
//# sourceURL=jquery-ui-core-js-before
</script>
<script id="jquery-ui-core-js" src="{{ url('/wp-includes/js/jquery/ui/core.min.js') }}?ver=1.14.2"></script>
<script id="elementor-frontend-js-before">
var elementorFrontendConfig = {!! json_encode($elementorFrontendConfig, JSON_UNESCAPED_UNICODE) !!};
//# sourceURL=elementor-frontend-js-before
</script>
<script id="elementor-frontend-js" src="{{ url('/wp-content/plugins/elementor/assets/js/frontend.min.js') }}?ver=4.3.2"></script>
