@extends('layouts.app')

@push('elementor_head')
@include('partials.elementor.head')
@endpush
@push('elementor_fonts')
@include('partials.elementor.fonts')
@endpush
@push('elementor_footer')
@include('partials.elementor.footer')
@endpush

@section('content')
{!! $elementorHtml !!}
@endsection
