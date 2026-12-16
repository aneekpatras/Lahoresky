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
                        <h4>LAHORE SKY OVERVIEW</h4>
                    </div>
                </div>
                <div class="linear"></div>
                <p class="overview">Lahore Sky, a name with a 6-Tower Community Living Experience Biggest IT and
                    Technology
                    Park in Lahore
                    with innovation in the Real Estate industry originated in Lahore, Pakistan. A city where the
                    landscape
                    of investment prospects could be changed into visionary transformations. Under the visionary
                    leadership
                    of Hamza Majeed whose expertise navigates the company. We aim to set new benchmarks in the industry
                    by
                    delivering unmatched services to those who seek a comfortable abode. Lahore Sky isn’t just a company
                    but
                    it’s a philosophy that brings forth impressive architectural marvels. With state-of-the-art infrastructure and amenities, Lahore Sky delivers unmatched facilities to investors. The developers of this <b><a href="{{ wp_url('/lahore-sky-project/') }}">high-rise project</a></b> promise the best perks to businesses, startups, tech companies, and residents. The builders behind the project have ensured that Lahore Sky is a standalone location in the city's heart.
                </p>
                <div class="d-flex button-plan desktop-button">

                    <button class="openModal btn-primary">
                        PAYMENT PLAN
                    </button>

                    <a href="{{ url('/wp-content/uploads/2026/04/Lahore-Sky-Brochure-26-1.pdf') }}" class="btn-primary" target="_blank">BROCHURE</a>

                </div>
            </div>

            <div class="w-60">
                <div class="newbanner">
                    <div class="elementor-widget-container">
                        <img src="{{ $themeUri }}/assets/images/overview.webp" alt="Lahore Sky Overview">
                    </div>
                </div>
            </div>
			 <div class="d-flex button-plan mobile-button p-3">

                    <button class="openModal btn-primary">
                        PAYMENT PLAN
                    </button>

                    <a href="{{ url('/wp-content/uploads/2024/10/Lahore-Sky-Brochure.pdf') }}" class="btn-primary" target="_blank">BROCHURE</a>

                </div>
        </div>
    </div>
</section>

<!-- SERVICES CENTER -->
<div class="container">
    <div class="swiper services">
        <div class="swiper-wrapper">
            <div class="swiper-slide">
                <img src="{{ $themeUri }}/assets/images/1-1.png" alt="satisfaction">
            </div>
            <div class="swiper-slide">
                <img src="{{ $themeUri }}/assets/images/2-1.png" alt="outstanding">
            </div>
            <div class="swiper-slide">
                <img src="{{ $themeUri }}/assets/images/3-1.png" alt="reliable">
            </div>
            <div class="swiper-slide">
                <img src="{{ $themeUri }}/assets/images/4-1.png" alt="consttruction">
            </div>
        </div>
        <div class="swiper-pagination"></div>
    </div>
</div>

<!-- VIDEO -->
<div class="container">
    <div class="row">
        <div class="col-12 video-nawa" style="position: relative;">
            <img src="https://img.youtube.com/vi/SB0kxjFWCb4/maxresdefault.jpg" alt="Video Thumbnail" style="width: 100%; height: auto; cursor: pointer;" onclick="loadVideo()">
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
                    <img src="{{ $themeUri }}/assets/images/kanal.png" alt="20kanal">
                </div>
                <div class="swiper-slide details-2">
                    <img src="{{ $themeUri }}/assets/images/car-parking.png" alt="car parking">
                </div>
                <div class="swiper-slide details-2">
                    <img src="{{ $themeUri }}/assets/images/apartments.png" alt="455apartment">
                </div>
                <div class="swiper-slide details-2">
                    <img src="{{ $themeUri }}/assets/images/shops-1.png" alt="436shops">
                </div>
                <div class="swiper-slide details-2">
                    <img src="{{ $themeUri }}/assets/images/offices.png" alt="245offices">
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
                        <img class="swiper-slide" src="{{ $themeUri }}/assets/images/amenities-1.webp" alt="amenities-1">
                        <img class="swiper-slide" src="{{ $themeUri }}/assets/images/amenities-2.webp" alt="amenities-2">
                        <img class="swiper-slide" src="{{ $themeUri }}/assets/images/amenities-3.webp" alt="amenities-3">
                        <img class="swiper-slide" src="{{ $themeUri }}/assets/images/amenities-4.webp" alt="amenities-4">
                        <img class="swiper-slide" src="{{ $themeUri }}/assets/images/amenities-5.webp" alt="amenities-5">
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
                        <h4>LAHORE SKY AMENITIES</h4>
                    </div>
                </div>
                <p class="overview">From the vibrant ground-level plaza to the terraces, private gardens, balconies</p>
                <p class="overview">Lush rooftop work spaces, Lahore Sky offers an array of amenities</p>
                <div class="row">
                    <div class="col-6">
                        <p><i class="fa-light fa-greater-than"></i> Business Services</p>
                        <p><i class="fa-light fa-greater-than"></i> Fitness Facility</p>
                        <p><i class="fa-light fa-greater-than"></i> Dedicated Car Parking</p>
                    </div>
                    <div class="col-6">
                        <p><i class="fa-light fa-greater-than"></i> Swimming Pool</p>
                        <p><i class="fa-light fa-greater-than"></i> Restaurants</p>
                        <p><i class="fa-light fa-greater-than"></i> Community Center</p>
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
                    <img src="{{ $themeUri }}/assets/images/feature1.webp" alt="ADVANCE FIRE SAFETY">
                    <h6>Advance Fire Safety</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{{ $themeUri }}/assets/images/feature2.webp" alt="CLIMATE CONTROL">
                    <h6>Climate Control</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{{ $themeUri }}/assets/images/feature3.webp" alt="CONCIERGE AND VALET PARKING">
                    <h6>CONCIERGE AND VALET PARKING</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{{ $themeUri }}/assets/images/feature5.webp" alt="24/7 security">
                    <h6>24/7 SECURITY</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{{ $themeUri }}/assets/images/feature4.webp" alt="EASE OF ACCESSIBILITY">
                    <h6>EASE OF ACCESSIBILITY</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{{ $themeUri }}/assets/images/feature6.webp" alt="ESCALATORS">
                    <h6>ESCALATORS</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{{ $themeUri }}/assets/images/feature7.webp" alt="EXCELLENT CLEANLINESS">
                    <h6>EXCELLENT CLEANLINESS</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{{ $themeUri }}/assets/images/feature8.webp" alt="MOSQUE">
                    <h6>MOSQUE</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{{ $themeUri }}/assets/images/feature9.webp" alt="PROPERTY MANAGEMENT">
                    <h6>PROPERTY MANAGEMENT</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{{ $themeUri }}/assets/images/feature10.webp" alt="SPEEDY LIFTS">
                    <h6>SPEEDY LIFTS</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{{ $themeUri }}/assets/images/feature12.webp" alt="STATE OF THE ART TOILETS">
                    <h6>STATE OF THE ART TOILETS</h6>
                </div>
                <div class="swiper-slide featuresimg">
                    <img src="{{ $themeUri }}/assets/images/feature11.webp" alt="STANDBY POWER GENERATOR">
                    <h6>STANDBY POWER GENERATOR</h6>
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
        <h3 class="chooseus">WHY CHOOSE US?</h3>
        <div class="w-width">
            <!-- Column for text content -->
            <div class="w-60">
                <div class="newbanner">
                    <div class="elementor-widget-container">
                        <img src="{{ url('/wp-content/uploads/2024/06/1.webp') }}" alt="Why Choose US">
                    </div>
                </div>
            </div>
            <div class="w-40 prl-2">
                <ul class="choosedetails">
                    <li>
                        <strong>24/7 Live Construction
                            Updates:</strong> Now you can stay up to date via the 24/7 Live Construction streamed
                        on our social media channels. For the first time in the history of Pakistan, OZ Developers
                        brings
                        this unique trend into the real estate world!
                    </li>
                    <li>
                        <strong>Transparency and
                            Honesty:</strong> Transparency, honesty, and dedication are the pillars that make us
                        shine in the real estate industry. Our clients value clear communication and a trustworthy
                        experience.
                    </li>
                    <li>
                        <strong>Unmatched Quality:</strong> Over 100%
                        client satisfaction rates over an extensive portfolio of delivered projects make Lahoresky
                        synonymous with uncompromising quality construction for your dream home...
                    </li>
                    <li>
                        <strong>Forward Thinking
                            Solutions:</strong> Lafhoresky will always be at the forefront of innovative living;
                        our latest project shows proof that our smart and automated apartments bring this technology
                        to
                        all
                        upcoming projects.
                    </li>
                    <li>
                        <strong>Expertise You Can Trust:</strong> A wealth
                        of experience and creativite come...
                    </li>
                </ul>
                <div class="d-flex button-plan">
                    <a href="{{ wp_url('/why-choose-us/') }}" target="_blank" class="btn-primary">READ MORE</a>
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
                        <img src="{{ $themeUri }}/assets/images/quality-1.png" alt="a">
                        <h6>RESIDENCE</h6>
                    </div>
                </div>
                <div class="swiper-slide">
                    <div class="qualityimg">
                        <img src="{{ $themeUri }}/assets/images/quality-2.png" alt="a">
                        <h6>ECO LIVING</h6>
                    </div>
                </div>
                <div class="swiper-slide">
                    <div class="qualityimg">
                        <img src="{{ $themeUri }}/assets/images/quality-3.png" alt="a">
                        <h6>QUALITY</h6>
                    </div>
                </div>
                <div class="swiper-slide">
                    <div class="qualityimg">
                        <img src="{{ $themeUri }}/assets/images/quality-4.png" alt="a">
                        <h6>INFO DESK</h6>
                    </div>
                </div>
                <div class="swiper-slide">
                    <div class="qualityimg">
                        <img src="{{ $themeUri }}/assets/images/quality-5.png" alt="a">
                        <h6>RECEPTION</h6>
                    </div>
                </div>
                <div class="swiper-slide">
                    <div class="qualityimg">
                        <img src="{{ $themeUri }}/assets/images/quality-6.png" alt="a">
                        <h6>HELP 24/7</h6>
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
                    c-0.468-1.5-1.167-3.15-2.101-4.95c-0.267-0.533-0.399-0.865-0.399-1c0-0.333,0.2-0.6,0.601-0.8L46.037,14.218z"></path></g></svg><h1 class="testimonial-title">TESTIMONIALS</h1><p class="testimonial-content" data-aos="fade-left">{!! $t->content !!}</p><div class="author-name"><h5>{{ $t->client_name }}</h5><p>{{ $t->designation === '' ? '' : ' - '.$t->designation }}</p></div></div>@endforeach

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
                        <h2>Request a visit</h2>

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

    <h1 class="m-blogs">Lastest Posts</h1>    <div class="col-lg-12 px-3 col-md-12">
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
                                        <a href="{{ $post->url }}" class="btn-color-blog">Read More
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
