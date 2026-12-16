@if (config('site.tracking.google_ads_conversion'))
<!-- Event snippet for Submit lead form conversion page -->
<script>
  gtag('event', 'conversion', {
      'send_to': @json(config('site.tracking.google_ads_conversion')),
      'value': 1.0,
      'currency': 'PKR'
  });
</script>
@endif
