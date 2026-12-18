@extends('layouts.app')

{{-- mobile_logo_home(): printed in wp_head on the front page only --}}
@push('wp_head')
@include('partials.home-inline-style')
@endpush

@section('content')

<!-- Home-banner-slider -->
<div class="swiper mySwiper desktop-slider">
    <div class="swiper-wrapper">
        @foreach ($homeSliders as $s)
<div class="swiper-slide mobile-image-slider"><img src="{{ $s->image }}" /></div>@endforeach

    </div>
</div>

<div class="swiper mySwiper mobile-slider">
    <div class="swiper-wrapper">
        @foreach ($homeSliders as $s)
@if ($s->image_mobile !== '')
<div class="swiper-slide mobile-image-slider">@if ($s->link_mobile !== '')<a href="{{ $s->link_mobile }}">@endif<img class="" src="{{ $s->image_mobile }}" />@if ($s->link_mobile !== '')</a>@endif</div>@endif
@endforeach

    </div>
</div>




<!-- LAHORE-SKY-OVERVIEW -->
<section class="overviewbg">
    <div class="container">
        <div class="w-width p-5">
            <!-- Column for text content -->
            <div class="w-40 pr-2">
                <div class="row">
                    <div class="col-1">
                        <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8; height: 12px;" xml:space="preserve">
                            <style type="text/css">
                                .st0 {
                                    fill: #5DAED3;
                                }
                            </style>
                            <g>
                                <rect x="2" y="1" class="st0" width="3" height="3"></rect>
                            </g>
                            <g>
                                <rect x="2" y="5" class="st0" width="3" height="3"></rect>
                            </g>
                            <g>
                                <rect x="6" y="1" class="st0" width="3" height="3"></rect>
                            </g>
                            <g>
                                <rect x="6" y="5" class="st0" width="3" height="3"></rect>
                            </g>
                            <g>
                                <rect x="10" y="1" class="st0" width="3" height="3"></rect>
                            </g>
                            <g>
                                <rect x="14" y="1" class="st0" width="3" height="3"></rect>
                            </g>
                            <g>
                                <rect x="10" y="5" class="st0" width="3" height="3"></rect>
                            </g>
                        </svg>
                    </div>
                    <div class="col-10 overviewtitle">
                        <h4>{!! $sec->text('b03.text1') !!}</h4>
                    </div>
                </div>
                <div class="linear"></div>
                <p class="overview">{!! $sec->text('b03.text2') !!} <b><a href="{!! $sec->url('b03.link1') !!}">{!! $sec->text('b03.text3') !!}</a></b> {!! $sec->text('b03.text4') !!}
                </p>
                <div class="d-flex button-plan desktop-button">

                    <button class="openModal btn-primary">
                        {!! $sec->text('b03.text5') !!}
                    </button>

                    <a href="{!! $sec->url('b03.link2') !!}" class="btn-primary" target="_blank">{!! $sec->text('b03.text6') !!}</a>

                </div>
            </div>

            <div class="w-60">
                <div class="newbanner">
                    <div class="elementor-widget-container">
                        <img src="{!! $sec->url('b03.img1') !!}" alt="{!! $sec->attr('b03.img1-alt') !!}">
                    </div>
                </div>
            </div>
			 <div class="d-flex button-plan mobile-button p-3">

                    <button class="openModal btn-primary">
                        {!! $sec->text('b03.text7') !!}
                    </button>

                    <a href="{!! $sec->url('b03.link3') !!}" class="btn-primary" target="_blank">{!! $sec->text('b03.text8') !!}</a>

                </div>
        </div>
    </div>
</section>

<!-- SERVICES CENTER -->
<div class="container">
    <div class="swiper services">
        <div class="swiper-wrapper">
            <div class="swiper-slide">
                <img src="{!! $sec->url('b04.img1') !!}" alt="{!! $sec->attr('b04.img1-alt') !!}">
            </div>
            <div class="swiper-slide">
                <img src="{!! $sec->url('b04.img2') !!}" alt="{!! $sec->attr('b04.img2-alt') !!}">
            </div>
            <div class="swiper-slide">
                <img src="{!! $sec->url('b04.img3') !!}" alt="{!! $sec->attr('b04.img3-alt') !!}">
            </div>
            <div class="swiper-slide">
                <img src="{!! $sec->url('b04.img4') !!}" alt="{!! $sec->attr('b04.img4-alt') !!}">
            </div>
        </div>
        <div class="swiper-pagination"></div>
    </div>
</div>

<!-- VIDEO -->
<div class="container">
    <div class="row">
        <div class="col-12 video-nawa" style="position: relative;">
            <img src="{!! $sec->url('b05.img1') !!}" alt="{!! $sec->attr('b05.img1-alt') !!}" style="width: 100%; height: auto; cursor: pointer;" onclick="loadVideo()">
            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);" onclick="loadVideo()">
                <svg height="50px" version="1.1" viewBox="0 0 68 48" width="50px">
                    <path class="ytp-large-play-button-bg" d="M66.52,7.74c-0.78-2.93-2.49-5.41-5.42-6.19C55.79,.13,34,0,34,0S12.21,.13,6.9,1.55 C3.97,2.33,2.27,4.81,1.48,7.74C0.06,13.05,0,24,0,24s0.06,10.95,1.48,16.26c0.78,2.93,2.49,5.41,5.42,6.19 C12.21,47.87,34,48,34,48s21.79-0.13,27.1-1.55c2.93-0.78,4.64-3.26,5.42-6.19C67.94,34.95,68,24,68,24S67.94,13.05,66.52,7.74z" fill="#f00"></path>
                    <path d="M 45,24 27,14 27,34" fill="#fff"></path>
                </svg>
            </div>
            <script>
                function loadVideo() {
                    var videoFrame = document.createElement("iframe");
                    videoFrame.width = "100%";
                    videoFrame.height = "650px";
                    videoFrame.src = "https://www.youtube.com/embed/SB0kxjFWCb4";
                    videoFrame.loading = "lazy";
                    videoFrame.title = "home-page-video";
                    videoFrame.frameBorder = "0";
                    videoFrame.allowFullscreen = true;
                    document.querySelector(".video-nawa").innerHTML = "";
                    document.querySelector(".video-nawa").appendChild(videoFrame);
                }
            </script>
        </div>
    </div>
</div>




<!-- Counting DETAILS MObile -->
<section class="details-mobile">
    <div class="container">
        <div class="swiper details detailsimg">
            <div class="swiper-wrapper">
                <div class="swiper-slide details-2">
                    <img src="{!! $sec->url('b06.img1') !!}" alt="{!! $sec->attr('b06.img1-alt') !!}">
                </div>
                <div class="swiper-slide details-2">
                    <img src="{!! $sec->url('b06.img2') !!}" alt="{!! $sec->attr('b06.img2-alt') !!}">
                </div>
                <div class="swiper-slide details-2">
                    <img src="{!! $sec->url('b06.img3') !!}" alt="{!! $sec->attr('b06.img3-alt') !!}">
                </div>
                <div class="swiper-slide details-2">
                    <img src="{!! $sec->url('b06.img4') !!}" alt="{!! $sec->attr('b06.img4-alt') !!}">
                </div>
                <div class="swiper-slide details-2">
                    <img src="{!! $sec->url('b06.img5') !!}" alt="{!! $sec->attr('b06.img5-alt') !!}">
                </div>
            </div>
            <div class="swiper-pagination"></div>
        </div>
    </div>
</section>

<!-- AMENITIES -->
<section class="amenitiesbg">
    <div class="container">
        <div class="row p-5">
            <!-- Column for text content -->
            <div class="col-12 col-md-12 col-lg-6">
                <div class="swiper amenities-slider">
                    <div class="swiper-wrapper">
                        <img class="swiper-slide" src="{!! $sec->url('b07.img1') !!}" alt="{!! $sec->attr('b07.img1-alt') !!}">
                        <img class="swiper-slide" src="{!! $sec->url('b07.img2') !!}" alt="{!! $sec->attr('b07.img2-alt') !!}">
                        <img class="swiper-slide" src="{!! $sec->url('b07.img3') !!}" alt="{!! $sec->attr('b07.img3-alt') !!}">
                        <img class="swiper-slide" src="{!! $sec->url('b07.img4') !!}" alt="{!! $sec->attr('b07.img4-alt') !!}">
                        <img class="swiper-slide" src="{!! $sec->url('b07.img5') !!}" alt="{!! $sec->attr('b07.img5-alt') !!}">
                    </div>
                    <div class="swiper-button-prev"></div>
                    <div class="swiper-button-next"></div>
                </div>
            </div>


            <div class="col-12 col-md-12 col-lg-6 amenities-content">
                <div class="row">
                    <div class="col-1">
                        <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8; height: 12px;" xml:space="preserve">
                            <style type="text/css">
                                .st0 {
                                    fill: #5DAED3;
                                }
                            </style>
                            <g>
                                <rect x="2" y="1" class="st0" width="3" height="3"></rect>
                            </g>
                            <g>
                                <rect x="2" y="5" class="st0" width="3" height="3"></rect>
                            </g>
                            <g>
                                <rect x="6" y="1" class="st0" width="3" height="3"></rect>
                            </g>
                            <g>
                                <rect x="6" y="5" class="st0" width="3" height="3"></rect>
                            </g>
                            <g>
                                <rect x="10" y="1" class="st0" width="3" height="3"></rect>
                            </g>
                            <g>
                                <rect x="14" y="1" class="st0" width="3" height="3"></rect>
                            </g>
                            <g>
                                <rect x="10" y="5" class="st0" width="3" height="3"></rect>
                            </g>
                        </svg>
                    </div>
                    <div class="col-10">
                        <h4>{!! $sec->text('b07.text1') !!}</h4>
                    </div>
                </div>
                <p class="overview">{!! $sec->text('b07.text2') !!}</p>
                <p class="overview">{!! $sec->text('b07.text3') !!}</p>
                <div class="row">
                    <div class="col-6">
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b07.text4') !!}</p>
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b07.text5') !!}</p>
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b07.text6') !!}</p>
                    </div>
                    <div class="col-6">
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b07.text7') !!}</p>
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b07.text8') !!}</p>
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b07.text9') !!}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FEATUREs -->
<section class="featurebg">
    <div class="container">
        <div class="swiper features">
            <div class="swiper-wrapper">
                <div class="swiper-slide featuresimg">
                    <img src="{!! $sec->url('b08.img1') !!}" alt="{!! $sec->attr('b08.img1-alt') !!}">
                    <h6>{!! $sec->text('b08.text1') !!}</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{!! $sec->url('b08.img2') !!}" alt="{!! $sec->attr('b08.img2-alt') !!}">
                    <h6>{!! $sec->text('b08.text2') !!}</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{!! $sec->url('b08.img3') !!}" alt="{!! $sec->attr('b08.img3-alt') !!}">
                    <h6>{!! $sec->text('b08.text3') !!}</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{!! $sec->url('b08.img4') !!}" alt="{!! $sec->attr('b08.img4-alt') !!}">
                    <h6>{!! $sec->text('b08.text4') !!}</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{!! $sec->url('b08.img5') !!}" alt="{!! $sec->attr('b08.img5-alt') !!}">
                    <h6>{!! $sec->text('b08.text5') !!}</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{!! $sec->url('b08.img6') !!}" alt="{!! $sec->attr('b08.img6-alt') !!}">
                    <h6>{!! $sec->text('b08.text6') !!}</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{!! $sec->url('b08.img7') !!}" alt="{!! $sec->attr('b08.img7-alt') !!}">
                    <h6>{!! $sec->text('b08.text7') !!}</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{!! $sec->url('b08.img8') !!}" alt="{!! $sec->attr('b08.img8-alt') !!}">
                    <h6>{!! $sec->text('b08.text8') !!}</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{!! $sec->url('b08.img9') !!}" alt="{!! $sec->attr('b08.img9-alt') !!}">
                    <h6>{!! $sec->text('b08.text9') !!}</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{!! $sec->url('b08.img10') !!}" alt="{!! $sec->attr('b08.img10-alt') !!}">
                    <h6>{!! $sec->text('b08.text10') !!}</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{!! $sec->url('b08.img11') !!}" alt="{!! $sec->attr('b08.img11-alt') !!}">
                    <h6>{!! $sec->text('b08.text11') !!}</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{!! $sec->url('b08.img12') !!}" alt="{!! $sec->attr('b08.img12-alt') !!}">
                    <h6>{!! $sec->text('b08.text12') !!}</h6>
                </div>
            </div>
            <div class="swiper-button-prev"></div>
            <div class="swiper-button-next"></div>
        </div>
    </div>
</section>

<!-- CHOOSE US -->
<section class="choosebg">
    <div class="container p-3">
        <h3 class="chooseus">{!! $sec->text('b09.text1') !!}</h3>
        <div class="w-width">
            <!-- Column for text content -->
            <div class="w-60">
                <div class="newbanner">
                    <div class="elementor-widget-container">
                        <img src="{!! $sec->url('b09.img1') !!}" alt="{!! $sec->attr('b09.img1-alt') !!}">
                    </div>
                </div>
            </div>
            <div class="w-40 prl-2">
                <ul class="choosedetails">
                    <li>
                        {!! $sec->rich('b09.text2') !!}
                    </li>
                    <li>
                        {!! $sec->rich('b09.text3') !!}
                    </li>
                    <li>
                        {!! $sec->rich('b09.text4') !!}
                    </li>
                    <li>
                        {!! $sec->rich('b09.text5') !!}
                    </li>
                    <li>
                        {!! $sec->rich('b09.text6') !!}
                    </li>
                </ul>
                <div class="d-flex button-plan">
                    <a href="{!! $sec->url('b09.link1') !!}" target="_blank" class="btn-primary">{!! $sec->text('b09.text7') !!}</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- QUALITY -->
<section class="qualitybg p-3">
    <div class="container">
        <div class="swiper qualities">
            <div class="swiper-wrapper">
                <div class="swiper-slide">
                    <div class="qualityimg">
                        <img src="{!! $sec->url('b10.img1') !!}" alt="{!! $sec->attr('b10.img1-alt') !!}">
                        <h6>{!! $sec->text('b10.text1') !!}</h6>
                    </div>
                </div>
                <div class="swiper-slide">
                    <div class="qualityimg">
                        <img src="{!! $sec->url('b10.img2') !!}" alt="{!! $sec->attr('b10.img2-alt') !!}">
                        <h6>{!! $sec->text('b10.text2') !!}</h6>
                    </div>
                </div>
                <div class="swiper-slide">
                    <div class="qualityimg">
                        <img src="{!! $sec->url('b10.img3') !!}" alt="{!! $sec->attr('b10.img3-alt') !!}">
                        <h6>{!! $sec->text('b10.text3') !!}</h6>
                    </div>
                </div>
                <div class="swiper-slide">
                    <div class="qualityimg">
                        <img src="{!! $sec->url('b10.img4') !!}" alt="{!! $sec->attr('b10.img4-alt') !!}">
                        <h6>{!! $sec->text('b10.text4') !!}</h6>
                    </div>
                </div>
                <div class="swiper-slide">
                    <div class="qualityimg">
                        <img src="{!! $sec->url('b10.img5') !!}" alt="{!! $sec->attr('b10.img5-alt') !!}">
                        <h6>{!! $sec->text('b10.text5') !!}</h6>
                    </div>
                </div>
                <div class="swiper-slide">
                    <div class="qualityimg">
                        <img src="{!! $sec->url('b10.img6') !!}" alt="{!! $sec->attr('b10.img6-alt') !!}">
                        <h6>{!! $sec->text('b10.text6') !!}</h6>
                    </div>
                </div>
            </div>
            <div class="swiper-button-prev"></div>
            <div class="swiper-button-next"></div>
        </div>
    </div>
</section>

<!-- Testimonials section -->
<section class="testimonialbg">
    <div class="container">
        <div class="swiper mytestimonial">
            <div class="swiper-wrapper">
                @foreach ($testimonials as $t)
<div class="text-center swiper-slide"><svg version="1.1" x="0px" y="0px" width="58px" height="58px" viewBox="0 0 58 58" enable-background="new 0 0 58 58" xml:space="preserve"><g><path fill="#C28562" d="M16.224,9.591c1.103,1.935,1.878,3.85,2.327,5.75c0.448,1.9,0.673,3.817,0.673,5.75
                        c0,2.267-0.297,4.5-0.888,6.7c-0.59,2.2-1.391,4.334-2.4,6.4s-2.18,4.033-3.513,5.898c-1.334,1.867-2.734,3.635-4.2,5.301l-0.4-0.4
                        c-0.135-0.133-0.2-0.299-0.2-0.5c0-0.064,0.065-0.232,0.2-0.5c2.933-4,5.166-7.699,6.7-11.1c1.533-3.4,2.3-6.766,2.3-10.1
                        c0-2.133-0.234-3.95-0.7-5.45c-0.467-1.5-1.167-3.15-2.1-4.95c-0.267-0.533-0.4-0.865-0.4-1c0-0.333,0.2-0.6,0.6-0.8L16.224,9.591z
                        M40.123,9.591c1.104,1.935,1.879,3.85,2.327,5.75s0.673,3.817,0.673,5.75c0,2.267-0.283,4.5-0.85,6.7
                        c-0.566,2.2-1.35,4.334-2.35,6.4s-2.168,4.033-3.5,5.898c-1.334,1.867-2.734,3.635-4.2,5.301l-0.399-0.4
                        c-0.135-0.133-0.201-0.299-0.201-0.5c0-0.064,0.066-0.232,0.201-0.5c2.899-4,5.109-7.699,6.625-11.1
                        c1.516-3.4,2.274-6.766,2.274-10.1c0-2.133-0.234-3.95-0.7-5.45c-0.467-1.5-1.167-3.15-2.1-4.95c-0.268-0.533-0.4-0.865-0.4-1
                        c0-0.333,0.2-0.6,0.6-0.8L40.123,9.591z"></path><g><g opacity="0.4"><path fill="#C28562" d="M22.137,14.218c1.103,1.935,1.878,3.85,2.327,5.75c0.448,1.9,0.673,3.817,0.673,5.75
                    c0,2.267-0.297,4.5-0.888,6.7c-0.59,2.199-1.391,4.334-2.4,6.4s-2.18,4.033-3.513,5.9c-1.334,1.867-2.734,3.633-4.2,5.299l-0.4-0.4
                    c-0.135-0.133-0.2-0.299-0.2-0.5c0-0.064,0.065-0.232,0.2-0.5c2.933-4,5.166-7.699,6.7-11.1c1.533-3.4,2.3-6.766,2.3-10.099
                    c0-2.133-0.234-3.95-0.7-5.45c-0.467-1.5-1.167-3.15-2.1-4.95c-0.267-0.533-0.4-0.865-0.4-1c0-0.333,0.2-0.6,0.6-0.8L22.137,14.218
                    z M46.037,14.218c1.103,1.935,1.877,3.85,2.326,5.75c0.448,1.9,0.674,3.817,0.674,5.75c0,2.267-0.285,4.5-0.851,6.7
                    c-0.567,2.199-1.351,4.334-2.351,6.4s-2.166,4.033-3.5,5.9s-2.734,3.633-4.199,5.299l-0.4-0.4c-0.135-0.133-0.199-0.299-0.199-0.5
                    c0-0.064,0.064-0.232,0.199-0.5c2.9-4,5.109-7.699,6.625-11.1s2.275-6.766,2.275-10.099c0-2.133-0.234-3.95-0.7-5.45
                    c-0.468-1.5-1.167-3.15-2.101-4.95c-0.267-0.533-0.399-0.865-0.399-1c0-0.333,0.2-0.6,0.601-0.8L46.037,14.218z"></path></g></svg><h1 class="testimonial-title">{!! $sec->text('b11.text1') !!}</h1><p class="testimonial-content" data-aos="fade-left">{!! $t->content !!}</p><div class="author-name"><h5>{{ $t->client_name }}</h5><p>{{ $t->designation === '' ? '' : ' - '.$t->designation }}</p></div></div>@endforeach

            </div>
            <!-- Add pagination and navigation elements -->
            <div class="conatiner">
                <div class="swiper-pagination"></div>
                <div class="custom-swiper-button-prev custom-swiper-button">
                    <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" x="0px" y="0px" width="74px" height="40px" viewBox="0 0 74 40" enable-background="new 0 0 74 40" xml:space="preserve">
                        <g>
                            <circle opacity="0.5" fill="none" stroke="#C28562" cx="71%" cy="50%" r="24%" style=""></circle>
                            <circle fill="none" stroke="#C28562" cx="71%" cy="50%" r="24%"></circle>
                        </g>
                        <polygon fill="#C28562" points="49.525,14.265 48.898,15.044 54.481,19.541 6.444,19.541 6.444,20.541 54.464,20.541 48.901,24.954 49.522,25.737 56.7,20.044 ">
                        </polygon>
                    </svg>
                </div>
                <div class="custom-swiper-button-next custom-swiper-button">
                    <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" x="0px" y="0px" width="74px" height="40px" viewBox="0 0 74 40" enable-background="new 0 0 74 40" xml:space="preserve">
                        <g>
                            <circle opacity="0.5" fill="none" stroke="#C28562" cx="71%" cy="50%" r="24%" style=""></circle>
                            <circle fill="none" stroke="#C28562" cx="71%" cy="50%" r="24%"></circle>
                        </g>
                        <polygon fill="#C28562" points="49.525,14.265 48.898,15.044 54.481,19.541 6.444,19.541 6.444,20.541 54.464,20.541 48.901,24.954 49.522,25.737 56.7,20.044 ">
                        </polygon>
                    </svg>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- REQUEST A FORM -->
<section>
    <div class="requestbg">
        <div class="container">
            <div class="row">
                <div class="col-md-12 contact-us-main">
                    <div class="bg-image">
                        <h2>{!! $sec->text('b12.text1') !!}</h2>

                        <form id="footer-form" method="post">
							<input type="text" name="name" id="inputName" placeholder="Full name" aria-required="true" />
							<span class="invalid-feedback" style="display:none; color:red;">The field is required</span>
							<input name="email" type="email" class="form-control" id="inputEmail" placeholder="Email">
							<span class="invalid-feedback" style="display:none; color:red;">The field is required</span>
							<input type="tel" name="phone" id="inputPhone" placeholder="Phone" aria-required="true" />
							<span class="invalid-feedback" style="display:none; color:red;">The field is required</span>
							<textarea placeholder="Message" name="message" id="message" cols="30" rows="2" aria-required="true"></textarea>
<!-- 							<div class="g-recaptcha" data-sitekey="{{ config('site.recaptcha.site_key') }}" style="margin-bottom:10px"></div> -->
							<div class="line-btn">
								<button type="submit" name="submit" class="custom-btn">Contact</button>
							</div>
							<div class="response"></div>
						</form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- // Lastest Blog -->
<div class="container">

    <h1 class="m-blogs">{!! $sec->text('b13.text1') !!}</h1>    <div class="col-lg-12 px-3 col-md-12">
        <div class="row">
@forelse ($latestPosts as $post)
                    <div class="col-lg-4 pb-4 col-md-6 full-card">
                        <div class="card">
                            <a href="{{ $post->url }}">{!! $post->thumbnail !!}</a>
                            <div class="card-body">
								<div class="card-content">
									<h2 class="card-title-custom pt-3">
										<a href="{{ $post->url }}">
											{!! $post->title !!}										</a>
									</h2>
									<p>{!! $post->excerpt_html !!}</p>
								</div>
                                <div class="d-flex items-justified-space-between mt-4">
                                    <!-- <p class="text-secondary   date-size ">{{ \Illuminate\Support\Carbon::parse($post->date)->format('F d,Y') }}</p> -->
                                    <div class="text-end ">
                                        <a href="{{ $post->url }}" class="btn-color-blog">{!! $sec->text('b13.text2') !!}
                                        </a>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

@empty
                <p></p>
@endforelse



        </div>

    </div>
</div>
@endsection
