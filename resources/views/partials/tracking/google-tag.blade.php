@if (config('site.tracking.google_tag_id'))
<script id="google_gtagjs-js" src="https://www.googletagmanager.com/gtag/js?id={{ config('site.tracking.google_tag_id') }}" async></script>
<script id="google_gtagjs-js-after">
window.dataLayer = window.dataLayer || [];function gtag(){dataLayer.push(arguments);}
gtag("set","linker",{"domains":[@json(request()->getHost())]});
gtag("js", new Date());
gtag("config", @json(config('site.tracking.google_tag_id')));
</script>
@endif
