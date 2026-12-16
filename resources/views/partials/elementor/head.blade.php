@foreach ($elementorWidgets as $w)
@if (in_array($w, ['heading', 'image'], true))
<link rel='stylesheet' id='widget-{{ $w }}-css' href='{{ url('/wp-content/plugins/elementor/assets/css/widget-'.$w.'.min.css') }}?ver=4.3.2' media='all' />
@endif
@endforeach
<link rel='stylesheet' id='elementor-post-{{ $elementorPostId }}-css' href='{{ url('/wp-content/uploads/elementor/css/post-'.$elementorPostId.'.css') }}?ver={{ $elementorCssVersion }}' media='all' />
