@extends('layouts.app')

@section('content')

<!-- Nawa Lahore -->
<section class="nawabg">
    <div class="container-fluid">
        <div class="w-width p-3">
            <div class="w-40">
                <div class="nawa-content">
                    <div class="nawa-logo">
                        <img
                            src="{!! $sec->url('b01.img1') !!}"
                            alt="{!! $sec->attr('b01.img1-alt') !!}"
                        />
                    </div>
                    <div class="nawa-slogan">
                        <img
                            src="{!! $sec->url('b01.img2') !!}"
                            alt="{!! $sec->attr('b01.img2-alt') !!}"
                        />
                    </div>
                    <div class="nawalahore"></div>
					  <div class="w-60 mobile-button">
                <div class="newbanner">
                    <div class="elementor-widget-container">
                        <img
                            src="{!! $sec->url('b01.img3') !!}"
                            alt="{!! $sec->attr('b01.img3-alt') !!}"
                        />
                    </div>
                </div>
					</div>
                    <div class="nawa-write">
                        <p class="overview">
                            {!! $sec->rich('b01.text1') !!}
                        </p>
                    </div>
                    <div class="d-flex button-plan desktop-button">
                        <button class="openModal btn-primary">
                            {!! $sec->text('b01.text2') !!}
                        </button>
                        <a
                            href="{!! $sec->url('b01.link1') !!}"
                            target="_blank"
                        >
                            <button class="btn-primary">{!! $sec->text('b01.text3') !!}</button>
                        </a>
                    </div>
                </div>
            </div>

            <div class="w-60">
                <div class="newbanner desktop-button">
                    <div class="elementor-widget-container">
                        <img
                            src="{!! $sec->url('b01.img4') !!}"
                            alt="{!! $sec->attr('b01.img4-alt') !!}"
                        />
                    </div>
                </div>
                <div class="d-flex button-plan mobile-button p-3">
                    <button class="openModal btn-primary">{!! $sec->text('b01.text4') !!}</button>

                    <a
                        href="{!! $sec->url('b01.link2') !!}"
                        class="btn-primary"
                        target="_blank"
                        >{!! $sec->text('b01.text5') !!}</a
                    >
                </div>
            </div>
        </div>
    </div>
</section>


<!-- VIDEO -->
<section class="nawabg">
    <div class="container p-3">
        <div class="row">
            <div class="col-12 video-nawa">
                <iframe id="videoFrame" width="100%" height="630px" src="{!! $sec->url('b02.video1') !!}" allow="autoplay; encrypted-media" frameborder="0" allowfullscreen></iframe>
            </div>
        </div>
    </div>
</section>
<!-- Modern Community Writes -->
<section>
    <div class="container">
        <p class="offer-writes">
            {!! $sec->text('b03.text1') !!}
        </p>
    </div>
</section>

<!-- Counting DETAILS MObile -->
<section class="details-mobile">
    <div class="container">
        <div class="swiper details detailsimg">
            <div class="swiper-wrapper">
                <div class="swiper-slide details-2">
                    <img src="{!! $sec->url('b04.img1') !!}" alt="{!! $sec->attr('b04.img1-alt') !!}">
                </div>
                <div class="swiper-slide details-2">
                    <img src="{!! $sec->url('b04.img2') !!}" alt="{!! $sec->attr('b04.img2-alt') !!}">
                </div>
                <div class="swiper-slide details-2">
                    <img src="{!! $sec->url('b04.img3') !!}" alt="{!! $sec->attr('b04.img3-alt') !!}">
                </div>
                <div class="swiper-slide details-2">
                    <img src="{!! $sec->url('b04.img4') !!}" alt="{!! $sec->attr('b04.img4-alt') !!}">
                </div>
                <div class="swiper-slide details-2">
                    <img src="{!! $sec->url('b04.img5') !!}" alt="{!! $sec->attr('b04.img5-alt') !!}">
                </div>
            </div>
            <div class="swiper-pagination"></div>
        </div>
    </div>
</section>

<!-- Flawless High Rise -->
<section class="nawabg mtb-1">
    <div class="container nawa-write">
        <div class="d-flex align-center custom-title mtb-1">
            <div>
                <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8; height: 16px;" xml:space="preserve">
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
            <h3 class="m-01">{!! $sec->text('b05.text1') !!}</h3>
        </div>
		<div class="mobile-button">
        <img src="{!! $sec->url('b05.img1') !!}" alt="{!! $sec->attr('b05.img1-alt') !!}">
    </div>
        <p class="overview">
            {!! $sec->text('b05.text2') !!}
        </p>
        <ul class="nawa-ul">
            <li>{!! $sec->text('b05.text3') !!}</li>
            <li>{!! $sec->text('b05.text4') !!}</li>
            <li>{!! $sec->text('b05.text5') !!}</li>
            <li>{!! $sec->text('b05.text6') !!}</li>
            <li>{!! $sec->text('b05.text7') !!}</li>
            <li>{!! $sec->text('b05.text8') !!}</li>
        </ul>
    </div>
    <div class="desktop-button">
        <img src="{!! $sec->url('b05.img2') !!}" alt="{!! $sec->attr('b05.img2-alt') !!}">
    </div>
</section>

<!-- AMENITIES -->
<section class="amenitiesbg">
    <div class="container">
		<div class="d-flex align-center custom-title mtb-1 mobile-button">
                    <div>
                        <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8; height: 16px;" xml:space="preserve">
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
                    <h3 class="m-01">{!! $sec->text('b06.text1') !!}</h3>
                </div>
        <div class="row p-3">
            <div class="col-12 col-md-12 col-lg-6">
                <div class="swiper amenities-slider">
                    <div class="swiper-wrapper">
                        <img class="swiper-slide" src="{!! $sec->url('b06.img1') !!}" alt="{!! $sec->attr('b06.img1-alt') !!}">
                        <img class="swiper-slide" src="{!! $sec->url('b06.img2') !!}" alt="{!! $sec->attr('b06.img2-alt') !!}">
                        <img class="swiper-slide" src="{!! $sec->url('b06.img3') !!}" alt="{!! $sec->attr('b06.img3-alt') !!}">
                        <img class="swiper-slide" src="{!! $sec->url('b06.img4') !!}" alt="{!! $sec->attr('b06.img4-alt') !!}">
                        <img class="swiper-slide" src="{!! $sec->url('b06.img5') !!}" alt="{!! $sec->attr('b06.img5-alt') !!}">
                    </div>
                    <div class="swiper-button-prev"></div>
                    <div class="swiper-button-next"></div>
                </div>
            </div>




            <div class="col-12 col-md-12 col-lg-6 amenities-content">
                <div class="d-flex align-center custom-title mtb-1 desktop-button">
                    <div>
                        <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8; height: 16px;" xml:space="preserve">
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
                    <h3 class="m-01">{!! $sec->text('b06.text2') !!}</h3>
                </div>
                <p class="overview">{!! $sec->text('b06.text3') !!}</p>
                <div class="row project-amenities">
                    <div class="col-12 col-md-6 col-lg-6">
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b06.text4') !!}</p>
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b06.text5') !!}</p>
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b06.text6') !!}</p>
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b06.text7') !!}</p>
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b06.text8') !!}</p>
                    </div>
                    <div class="col-12 col-md-6 col-lg-6">
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b06.text9') !!}</p>
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b06.text10') !!}</p>
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b06.text11') !!}</p>
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b06.text12') !!}</p>
                        <p><i class="fa-light fa-greater-than"></i> {!! $sec->text('b06.text13') !!}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Ideal Investment -->
<section class="nawabg mtb-1">
    <div class="w-width p-3">
        <div class="w-40 prl-2">
            <div class="ideal-invest">
                <h1>{!! $sec->rich('b07.text1') !!}</h1>
                <div class="nawa-write">
					<div class="w-60 mobile-button">
            <div class="newbanner">
                <div class="elementor-widget-container">
                    <img src="{!! $sec->url('b07.img1') !!}" alt="{!! $sec->attr('b07.img1-alt') !!}">
                </div>
            </div>
        </div>
                    <p class="overview">
                        {!! $sec->rich('b07.text2') !!}
                    </p>
                </div>
                <div class="d-flex button-plan">
                    <button class="btn-primary openModal">
                        {!! $sec->text('b07.text3') !!}
                    </button>
                </div>
            </div>
        </div>

        <div class="w-60 desktop-button">
            <div class="newbanner">
                <div class="elementor-widget-container">
                    <img src="{!! $sec->url('b07.img2') !!}" alt="{!! $sec->attr('b07.img2-alt') !!}">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Community Shop -->
<section class="nawabg mtb-1 p-3 desktop-button">
    <div class="newbanner">
        <div class="elementor-widget-container">
            <img src="{!! $sec->url('b08.img1') !!}" alt="{!! $sec->attr('b08.img1-alt') !!}">
        </div>
    </div>
</section>

<!-- Community and Luxury Life Style -->
<section class="nawabg p-3 mtb-1">
    <div class="container life-style">
        <div class="d-flex justify-content-center align-center custom-title mtb-1">
            <div>
                <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8; height: 16px;" xml:space="preserve">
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
            <h3 class="m-01">{!! $sec->text('b09.text1') !!}</h3>
        </div>
		<div class="newbanner mobile-button">
			<div class="elementor-widget-container">
				<img src="{!! $sec->url('b09.img1') !!}" alt="{!! $sec->attr('b09.img1-alt') !!}">
			</div>
    	</div>
        <p class="offer-writes">
            {!! $sec->text('b09.text2') !!}
        </p>
    </div>
</section>

<!-- Timeless Interior -->
<section class="nawabg">
	<div class="container-fluid">
    <div class="w-width p-3">
		<div class="timeless mobile-button">
                    <h3>{!! $sec->text('b10.text1') !!}</h3>
		</div>
        <div class="w-60">
            <div class="newbanner-black">
                <div class="elementor-widget-container floor-plan">
                    <img src="{!! $sec->url('b10.img1') !!}" alt="{!! $sec->attr('b10.img1-alt') !!}">
                </div>
            </div>
        </div>
        <div class="w-40">
            <div class="timeless-image">
                <div class="newbanner-black">
                    <div class="elementor-widget-container floor-plan">
                        <img src="{!! $sec->url('b10.img2') !!}" alt="{!! $sec->attr('b10.img2-alt') !!}">
                    </div>
                </div>
                <div class="timeless">
					<div class="desktop-button">
                    	<h3>{!! $sec->text('b10.text2') !!}</h3>
					</div>
                    <p class="overview">
                        {!! $sec->text('b10.text3') !!}
                    </p>
                </div>
            </div>
        </div>
    </div>
	</div>
</section>

<!-- Beds Apartments -->
<section class="nawabg p-3 mtb-1">
    <div class="container life-style">
        <div class="d-flex justify-content-center align-center custom-title mtb-1">
            <div>
                <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8; height: 16px;" xml:space="preserve">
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
            <h3 class="m-01">{!! $sec->text('b11.text1') !!}</h3>
        </div>
        <p class="offer-writes">
            {!! $sec->text('b11.text2') !!}
        </p>
    </div>
    <div class="container beds">
        <div class="newbanner-black">
            <div class="elementor-widget-container floor-plan">
                <img src="{!! $sec->url('b11.img1') !!}" alt="{!! $sec->attr('b11.img1-alt') !!}">
            </div>
        </div>
        <div class="newbanner-black">
            <div class="elementor-widget-container floor-plan">
                <img src="{!! $sec->url('b11.img2') !!}" alt="{!! $sec->attr('b11.img2-alt') !!}">
            </div>
        </div>
        <div class="newbanner-black">
            <div class="elementor-widget-container floor-plan">
                <img src="{!! $sec->url('b11.img3') !!}" alt="{!! $sec->attr('b11.img3-alt') !!}">
            </div>
        </div>
    </div>
</section>


<!-- Play Game -->
<section class="nawabg mtb-1">
    <div class="container nawa-write">
        <div class="d-flex align-center custom-title mtb-1">
            <div>
                <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8; height: 16px;" xml:space="preserve">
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
            <h3 class="m-01">{!! $sec->text('b12.text1') !!}</h3>
        </div>
        <p class="overview">
            {!! $sec->text('b12.text2') !!}
        </p>
    </div>

    <div class="container p-3">
        <div class="row">
            <div class="col-6 col-md-6 col-lg-4">
                <div class="newbanner playarea">
                    <div class="elementor-widget-container">
                        <img src="{!! $sec->url('b12.img1') !!}" alt="{!! $sec->attr('b12.img1-alt') !!}">
                    </div>
                </div>
                <div class="newbanner playarea">
                    <div class="elementor-widget-container">
                        <img src="{!! $sec->url('b12.img2') !!}" alt="{!! $sec->attr('b12.img2-alt') !!}">
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-6 col-lg-4">
                <div class="newbanner playarea">
                    <div class="elementor-widget-container">
                        <img src="{!! $sec->url('b12.img3') !!}" alt="{!! $sec->attr('b12.img3-alt') !!}">
                    </div>
                </div>
                <div class="newbanner playarea">
                    <div class="elementor-widget-container">
                        <img src="{!! $sec->url('b12.img4') !!}" alt="{!! $sec->attr('b12.img4-alt') !!}">
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-12 col-lg-4">
                <div class="newbanner playarea-big">
                    <div class="elementor-widget-container">
                        <img src="{!! $sec->url('b12.img5') !!}" alt="{!! $sec->attr('b12.img5-alt') !!}">
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- Penthouse -->
<section class="nawabg mtb-1 p-3">
    <div class="container">
        <div class="newbanner-black">
            <div class="elementor-widget-container floor-plan">
                <img src="{!! $sec->url('b13.img1') !!}" alt="{!! $sec->attr('b13.img1-alt') !!}">
            </div>
        </div>
    </div>
</section>


<!-- Neightborhoods -->
<section class="mapbg p-3 mtb-1">
    <div class="container map-title mtb-1">
        <div class="d-flex justify-content-center align-center custom-title mtb-1">
            <div>
                <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8; height: 16px;" xml:space="preserve">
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
            <h3 class="m-01">{!! $sec->text('b14.text1') !!}</h3>
        </div>
        <div class="container map-img">
            <img src="{!! $sec->url('b14.img1') !!}" alt="{!! $sec->attr('b14.img1-alt') !!}">
        </div>
</section>


<!-- Floor Plans -->
<section class="floorbg mtb-1 p-3">
    <div class="container floor-title">
        <div class="d-flex justify-content-center align-center custom-title">
            <div>
                <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8; height: 16px;" xml:space="preserve">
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
            <h3 class="m-01">{!! $sec->text('b15.text1') !!}</h3>
        </div>

        <div class="tab-container">
            <button class="tablink" onclick="openTab(event, 'tab1')">{!! $sec->text('b15.text2') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab2')">Car Parking & Ground Floor Plan</button>
            <button class="tablink" onclick="openTab(event, 'tab3')">{!! $sec->text('b15.text3') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab4')">{!! $sec->text('b15.text4') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab5')">{!! $sec->text('b15.text5') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab6')">{!! $sec->text('b15.text6') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab7')">{!! $sec->text('b15.text7') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab8')">{!! $sec->text('b15.text8') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab9')">{!! $sec->text('b15.text9') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab10')">{!! $sec->text('b15.text10') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab11')">{!! $sec->text('b15.text11') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab12')">{!! $sec->text('b15.text12') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab13')">{!! $sec->text('b15.text13') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab14')">{!! $sec->text('b15.text14') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab15')">{!! $sec->text('b15.text15') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab16')">{!! $sec->text('b15.text16') !!}</button>
            <button class="tablink" onclick="openTab(event, 'tab17')">18th & 22st Floor Plan</button>
        </div>

        <div id="tab1" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img1') !!}" alt="{!! $sec->attr('b15.img1-alt') !!}">
        </div>

        <div id="tab2" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img2') !!}" alt="{!! $sec->attr('b15.img2-alt') !!}">
        </div>

        <div id="tab3" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img3') !!}" alt="{!! $sec->attr('b15.img3-alt') !!}">
        </div>

        <div id="tab4" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img4') !!}" alt="{!! $sec->attr('b15.img4-alt') !!}">
        </div>

        <div id="tab5" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img5') !!}" alt="{!! $sec->attr('b15.img5-alt') !!}">
        </div>

        <div id="tab6" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img6') !!}" alt="{!! $sec->attr('b15.img6-alt') !!}">
        </div>

        <div id="tab7" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img7') !!}" alt="{!! $sec->attr('b15.img7-alt') !!}">
        </div>

        <div id="tab8" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img8') !!}" alt="{!! $sec->attr('b15.img8-alt') !!}">
        </div>

        <div id="tab9" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img9') !!}" alt="{!! $sec->attr('b15.img9-alt') !!}">
        </div>

        <div id="tab10" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img10') !!}" alt="{!! $sec->attr('b15.img10-alt') !!}">
        </div>

        <div id="tab11" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img11') !!}" alt="{!! $sec->attr('b15.img11-alt') !!}">
        </div>

        <div id="tab12" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img12') !!}" alt="{!! $sec->attr('b15.img12-alt') !!}">
        </div>

        <div id="tab13" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img13') !!}" alt="{!! $sec->attr('b15.img13-alt') !!}">
        </div>

        <div id="tab14" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img14') !!}" alt="{!! $sec->attr('b15.img14-alt') !!}">
        </div>

        <div id="tab15" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img15') !!}" alt="{!! $sec->attr('b15.img15-alt') !!}">
        </div>

        <div id="tab16" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img16') !!}" alt="18th,20th & 22nd Floor Plan">
        </div>

        <div id="tab17" class="tab-content floor-plan">
            <img src="{!! $sec->url('b15.img17') !!}" alt="18th & 22st Floor Plan">
        </div>
    </div>

</section>


<!-- Apartment Plans -->
<section class="floorbg mtb-1 p-3">
    <div class="container floor-title">
        <div class="d-flex justify-content-center align-center custom-title">
            <div>
                <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8; height: 16px;" xml:space="preserve">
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
            <h3 class="m-01">{!! $sec->text('b16.text1') !!}</h3>
        </div>

        <div class="tab-container-apartment">
            <button class="tablink-apartment" onclick="openApartmentTab(event, 'tab18')">{!! $sec->text('b16.text2') !!}</button>
            <button class="tablink-apartment" onclick="openApartmentTab(event, 'tab19')">{!! $sec->text('b16.text3') !!}</button>
            <button class="tablink-apartment" onclick="openApartmentTab(event, 'tab20')">{!! $sec->text('b16.text4') !!}</button>
            <button class="tablink-apartment" onclick="openApartmentTab(event, 'tab21')">{!! $sec->text('b16.text5') !!}</button>
        </div>

        <div id="tab18" class="tab-content-apartment">
            <div class="row">
                <div class="col-12 col-lg-6">
                    <h5>
                        {!! $sec->text('b16.text6') !!}
                    </h5>
                    <ul>
                        <li>{!! $sec->text('b16.text7') !!}</li>
                        <li>{!! $sec->text('b16.text8') !!}</li>
                        <li>{!! $sec->text('b16.text9') !!}</li>
                        <li>{!! $sec->text('b16.text10') !!}</li>
                    </ul>
                    <div>
                        <button class="openModal btn-primary">{!! $sec->text('b16.text11') !!}</button>
                    </div>
                </div>
                <div class="col-12 col-lg-6 floor-plan">
                    <img src="{!! $sec->url('b16.img1') !!}" alt="{!! $sec->attr('b16.img1-alt') !!}">
                </div>
            </div>
        </div>
        <div id="tab19" class="tab-content-apartment">
            <div class="row">
                <div class="col-12 col-lg-6">
                    <h5>
                        {!! $sec->text('b16.text12') !!}
                    </h5>
                    <ul>
                        <li>{!! $sec->text('b16.text13') !!}</li>
                        <li>{!! $sec->text('b16.text14') !!}</li>
                        <li>{!! $sec->text('b16.text15') !!}</li>
                        <li>{!! $sec->text('b16.text16') !!}</li>
                    </ul>
                    <div>
                        <button class="openModal btn-primary">{!! $sec->text('b16.text17') !!}</button>
                    </div>
                </div>
                <div class="col-12 col-lg-6 floor-plan">
                    <img src="{!! $sec->url('b16.img2') !!}" alt="{!! $sec->attr('b16.img2-alt') !!}">
                </div>
            </div>
        </div>
        <div id="tab20" class="tab-content-apartment">
            <div class="row">
                <div class="col-12 col-lg-6">
                    <h5>
                        {!! $sec->text('b16.text18') !!}
                    </h5>
                    <ul>
                        <li>{!! $sec->text('b16.text19') !!}</li>
                        <li>{!! $sec->text('b16.text20') !!}</li>
                        <li>{!! $sec->text('b16.text21') !!}</li>
                        <li>{!! $sec->text('b16.text22') !!}</li>
                    </ul>
                    <div>
                        <button class="openModal btn-primary">{!! $sec->text('b16.text23') !!}</button>
                    </div>
                </div>
                <div class="col-12 col-lg-6 floor-plan">
                    <img src="{!! $sec->url('b16.img3') !!}" alt="{!! $sec->attr('b16.img3-alt') !!}">
                </div>
            </div>
        </div>
        <div id="tab21" class="tab-content-apartment">
            <div class="row">
                <div class="col-12 col-lg-6">
                    <h5>
                        {!! $sec->text('b16.text24') !!}
                    </h5>
                    <ul>
                        <li>{!! $sec->text('b16.text25') !!}</li>
                        <li>{!! $sec->text('b16.text26') !!}</li>
                        <li>{!! $sec->text('b16.text27') !!}</li>
                        <li>{!! $sec->text('b16.text28') !!}</li>
                    </ul>
                    <div>
                        <button class="openModal btn-primary">{!! $sec->text('b16.text29') !!}</button>
                    </div>
                </div>
                <div class="col-12 col-lg-6 floor-plan">
                    <img src="{!! $sec->url('b16.img4') !!}" alt="{!! $sec->attr('b16.img4-alt') !!}">
                </div>
            </div>
        </div>
    </div>
</section>


<!-- Lahore sky gallery -->
<section id="portfolio">
    <div class="container">
        <div class="gallery col-lg-12 col-md-12 col-sm-12 col-xs-12 mx-auto">
            <div class="d-flex justify-content-center align-center custom-title">
                <div>
                    <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8; height: 16px;" xml:space="preserve">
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
                <h3 class="m-01">{!! $sec->text('b17.text1') !!}</h3>
            </div>
        </div>
        <div class="d-flex flex-wrap justify-content-center mtb-1">
            <button class="filter-button" data-filter="all">{!! $sec->text('b17.text2') !!}</button>
            <button class="filter-button" data-filter="exterior">{!! $sec->text('b17.text3') !!}</button>
            <button class="filter-button" data-filter="shops">{!! $sec->text('b17.text4') !!}</button>
            <button class="filter-button" data-filter="parking">{!! $sec->text('b17.text5') !!}</button>
            <button class="filter-button" data-filter="offices">{!! $sec->text('b17.text6') !!}</button>
        </div>
        <div class="row">
            <div class="col-md-3 imagezoom filter shops">
                <div class="item animated wow fadeIn ">
                    <img src="{!! $sec->url('b17.img1') !!}" alt="{!! $sec->attr('b17.img1-alt') !!}">
                    <div class="overlay fade-overlay">
                        <div class="text">{!! $sec->text('b17.text7') !!}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter offices">
                <div class="item animated wow fadeIn ">
                    <img src="{!! $sec->url('b17.img2') !!}" alt="{!! $sec->attr('b17.img2-alt') !!}">
                    <div class="overlay fade-overlay">
                        <div class="text">{!! $sec->text('b17.text8') !!}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter shops">
                <div class="item animated wow fadeIn ">
                    <img src="{!! $sec->url('b17.img3') !!}" alt="{!! $sec->attr('b17.img3-alt') !!}">
                    <div class="overlay fade-overlay">
                        <div class="text">{!! $sec->text('b17.text9') !!}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter exterior">
                <div class="item animated wow fadeIn ">
                    <img src="{!! $sec->url('b17.img4') !!}" alt="{!! $sec->attr('b17.img4-alt') !!}">
                    <div class="overlay fade-overlay">
                        <div class="text">{!! $sec->text('b17.text10') !!}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter exterior">
                <div class="item animated wow fadeIn ">
                    <img src="{!! $sec->url('b17.img5') !!}" alt="{!! $sec->attr('b17.img5-alt') !!}">
                    <div class="overlay fade-overlay">
                        <div class="text">{!! $sec->text('b17.text11') !!}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter exterior">
                <div class="item animated wow fadeIn ">
                    <img src="{!! $sec->url('b17.img6') !!}" alt="{!! $sec->attr('b17.img6-alt') !!}">
                    <div class="overlay fade-overlay">
                        <div class="text">{!! $sec->text('b17.text12') !!}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter offices">
                <div class="item animated wow fadeIn ">
                    <img src="{!! $sec->url('b17.img7') !!}" alt="{!! $sec->attr('b17.img7-alt') !!}">
                    <div class="overlay fade-overlay">
                        <div class="text">{!! $sec->text('b17.text13') !!}</div>
                    </div>
                </div>
            </div>
			<div class="col-md-3 imagezoom filter parking">
                <div class="item animated wow fadeIn ">
                    <img src="{!! $sec->url('b17.img8') !!}" alt="{!! $sec->attr('b17.img8-alt') !!}">
                    <div class="overlay fade-overlay">
                        <div class="text">{!! $sec->text('b17.text14') !!}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter offices">
                <div class="item animated wow fadeIn ">
                    <img src="{!! $sec->url('b17.img9') !!}" alt="{!! $sec->attr('b17.img9-alt') !!}">
                    <div class="overlay fade-overlay">
                        <div class="text">{!! $sec->text('b17.text15') !!}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter exterior">
                <div class="item animated wow fadeIn ">
                    <img src="{!! $sec->url('b17.img10') !!}" alt="{!! $sec->attr('b17.img10-alt') !!}">
                    <div class="overlay fade-overlay">
                        <div class="text">{!! $sec->text('b17.text16') !!}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter shops">
                <div class="item animated wow fadeIn ">
                    <img src="{!! $sec->url('b17.img11') !!}" alt="{!! $sec->attr('b17.img11-alt') !!}">
                    <div class="overlay fade-overlay">
                        <div class="text">{!! $sec->text('b17.text17') !!}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter shops">
                <div class="item animated wow fadeIn ">
                    <img src="{!! $sec->url('b17.img12') !!}" alt="{!! $sec->attr('b17.img12-alt') !!}">
                    <div class="overlay fade-overlay">
                        <div class="text">{!! $sec->text('b17.text18') !!}</div>
                    </div>
                </div>
            </div>
			<div class="col-md-3 imagezoom filter parking">
                <div class="item animated wow fadeIn ">
                    <img src="{!! $sec->url('b17.img13') !!}" alt="{!! $sec->attr('b17.img13-alt') !!}">
                    <div class="overlay fade-overlay">
                        <div class="text">{!! $sec->text('b17.text19') !!}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- CONNECTIVITY -->
<section class="overviewbg mtb-1 p-3">
    <div class="container">
        <img src="{!! $sec->url('b18.img1') !!}" alt="{!! $sec->attr('b18.img1-alt') !!}">
    </div>
</section>

<!-- SITE PLAN -->
<section class="mtb-1 p-3">
    <div class="d-flex justify-content-center align-center custom-title">
        <div>
            <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8; height: 16px;" xml:space="preserve">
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
        <h3 class="m-01">{!! $sec->text('b19.text1') !!}</h3>
    </div>
    <div class="container">
        <img src="{!! $sec->url('b19.img1') !!}" alt="{!! $sec->attr('b19.img1-alt') !!}">
    </div>
</section>


<!-- ABOUT -->
<section class="overviewbg mtb-1 p-3">
   
    <div class="container text-justify">
        <h3 class="mt-1 mb-1 d-flex text-sm-start"><strong>{!! $sec->text('b20.text1') !!}</strong></h3>

        {!! $sec->text('b20.text2') !!}

            <h3 class="mtb-1"><b>{!! $sec->text('b20.text3') !!} </b></h3>
        {!! $sec->text('b20.text4') !!}
            <h3 class="mtb-1"><b>{!! $sec->text('b20.text5') !!} </b></h3>
        {!! $sec->text('b20.text6') !!}
            <h3 class="mtb-1">
                <b>{!! $sec->text('b20.text7') !!} </b>
            </h3>
        {!! $sec->text('b20.text8') !!}
            <h3 class="mtb-1">
                <b>{!! $sec->text('b20.text9') !!} </b>
            </h3>
        {!! $sec->text('b20.text10') !!}
        <br /><br />
        {!! $sec->text('b20.text11') !!}
    </div>
</section>






































@endsection
