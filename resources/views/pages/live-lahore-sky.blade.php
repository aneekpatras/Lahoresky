@extends('layouts.app')

@section('content')

<section class="main-live main-live1">
    <div class="container">
        <h1>
            {!! $sec->text('b01.text1') !!}
        </h1>
    </div>
</section>

<div class="container live-video">
    <div class="live-text">
        <p>{!! $sec->text('b02.text1') !!}</p>
        <p>
            {!! $sec->text('b02.text2') !!}
        </p>
    </div>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12 video-live">
<!--                 <iframe class="elementor-video" width="640" height="360" src="https://www.youtube.com/embed/{{ $site->option('live_video', '') }}?autoplay=1&mute=1"></iframe> -->
			<iframe class="elementor-video" width="640" height="360"
  src="https://www.youtube.com/embed/GXqSzEvnkY8?autoplay=1&mute=1&playsinline=1"
  frameborder="0"
  allow="autoplay; encrypted-media"
  allowfullscreen>
</iframe>
            </div>
        </div>
    </div>
</div>

<section class="construction">
    <div class="container">
        <h2>{!! $sec->text('b03.text1') !!}</h2>
        <div class="swiper mySwiper desktop-slider">
    <div class="swiper-wrapper">
        @foreach ($constructionSliders as $s)
<div class="swiper-slide mobile-image-slider"><img src="{{ $s->image }}" /></div>
@endforeach

    </div>
      <div class="swiper-button-next update_swiper_button"></div>
			<div class="swiper-button-prev update_swiper_button"></div>
			<div class="swiper-pagination mtb-1"></div>
</div>

<div class="swiper mySwiper mobile-slider">
    <div class="swiper-wrapper">
        @foreach ($constructionSliders as $s)
@if ($s->image_mobile !== '')
<div class="swiper-slide mobile-image-slider">@if ($s->link_mobile !== '')<a href="{{ $s->link_mobile }}">@endif<img class="" src="{{ $s->image_mobile }}" />@if ($s->link_mobile !== '')</a>@endif</div>
@endif
@endforeach

               
    </div>
     <div class="swiper-button-next update_swiper_button"></div>
			<div class="swiper-button-prev update_swiper_button"></div>
			<div class="swiper-pagination mtb-1"></div>
</div>

        <script>
            var swiper = new Swiper(".mySwiper", {
                slidesPerView: 1,

                loop: true,
                autoplay: {
                    delay: 2000,
                    disableOnInteraction: false,
                },
                speed: 1000,
                spaceBetween: 0,
                loop: true,
                pagination: {
                    el: ".swiper-pagination",
                    clickable: true,
                },
                navigation: {
                    nextEl: ".swiper-button-next",
                    prevEl: ".swiper-button-prev",
                },
            });
        </script>

        <div class="row last-live">
            <div class="col-md-6">
                <h2>{!! $sec->text('b03.text2') !!}</h2>
                <p><i class="fa fa-check" style="color: #fff; background-color: green; padding: 5px;"></i><strong> {!! $sec->text('b03.text3') !!}</strong> {!! $sec->text('b03.text4') !!}</p>
                <p><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i><strong> {!! $sec->text('b03.text5') !!}</strong> {!! $sec->text('b03.text6') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text7') !!}</strong> {!! $sec->text('b03.text8') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text9') !!}</strong> {!! $sec->text('b03.text10') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text11') !!}</strong> {!! $sec->text('b03.text12') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text13') !!}</strong> {!! $sec->text('b03.text14') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text15') !!}</strong> {!! $sec->text('b03.text16') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text17') !!}</strong> {!! $sec->text('b03.text18') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text19') !!}</strong> {!! $sec->text('b03.text20') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text21') !!}</strong> {!! $sec->text('b03.text22') !!}</p>
            </div>
            <div class="col-md-6">
                <h2>{!! $sec->text('b03.text23') !!}</h2>
                <p>{!! $sec->text('b03.text24') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text25') !!}</strong> {!! $sec->text('b03.text26') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text27') !!}</strong> {!! $sec->text('b03.text28') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text29') !!}</strong> {!! $sec->text('b03.text30') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text31') !!}</strong> {!! $sec->text('b03.text32') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text33') !!}</strong> {!! $sec->text('b03.text34') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text35') !!}</strong> {!! $sec->text('b03.text36') !!}</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> {!! $sec->text('b03.text37') !!}</strong> {!! $sec->text('b03.text38') !!}</p>
            </div>
        </div>
    </div>
</section>


@endsection
