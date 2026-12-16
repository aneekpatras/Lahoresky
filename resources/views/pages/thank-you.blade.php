@extends('layouts.app')

@section('content')
@include('partials.tracking.ads-conversion')

<section class="main-live thankubg">
    <div class="container">
        <h1 class="thanku-title">
            Thank you
        </h1>
    </div>
</section>

<div class="container">
    <div class="thanku-padding">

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
                <h3 class="m-01">LAHORE SKY GALLERY</h3>
            </div>
        </div>
        <div class="d-flex flex-wrap justify-content-center mtb-1">
            <button class="filter-button" data-filter="all">All</button>
            <button class="filter-button" data-filter="exterior">Exterior</button>
            <button class="filter-button" data-filter="shops">Shops</button>
            <button class="filter-button" data-filter="parking">Car Parking</button>
            <button class="filter-button" data-filter="offices">Offices</button>
        </div>
        <div class="row">
            <div class="col-md-3 imagezoom filter shops">
                <div class="item animated wow fadeIn ">
                    <img src="{{ $themeUri }}/assets/images/gallery-1.webp" alt="LAHORE SKY GALLERY 1">
                    <div class="overlay fade-overlay">
                        <div class="text">+</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter offices">
                <div class="item animated wow fadeIn ">
                    <img src="{{ $themeUri }}/assets/images/gallery-2.webp" alt="LAHORE SKY GALLERY 2">
                    <div class="overlay fade-overlay">
                        <div class="text">+</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter shops">
                <div class="item animated wow fadeIn ">
                    <img src="{{ $themeUri }}/assets/images/gallery-3.webp" alt="LAHORE SKY GALLERY 3">
                    <div class="overlay fade-overlay">
                        <div class="text">+</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter exterior">
                <div class="item animated wow fadeIn ">
                    <img src="{{ $themeUri }}/assets/images/gallery-4.webp" alt="LAHORE SKY GALLERY 4">
                    <div class="overlay fade-overlay">
                        <div class="text">+</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter exterior">
                <div class="item animated wow fadeIn ">
                    <img src="{{ $themeUri }}/assets/images/gallery-5.webp" alt="LAHORE SKY GALLERY 5">
                    <div class="overlay fade-overlay">
                        <div class="text">+</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter exterior">
                <div class="item animated wow fadeIn ">
                    <img src="{{ $themeUri }}/assets/images/gallery-6.webp" alt="LAHORE SKY GALLERY 6">
                    <div class="overlay fade-overlay">
                        <div class="text">+</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter offices">
                <div class="item animated wow fadeIn ">
                    <img src="{{ $themeUri }}/assets/images/gallery-7.webp" alt="LAHORE SKY GALLERY 7">
                    <div class="overlay fade-overlay">
                        <div class="text">+</div>
                    </div>
                </div>
            </div>
			<div class="col-md-3 imagezoom filter parking">
                <div class="item animated wow fadeIn ">
                    <img src="{{ url('/wp-content/uploads/2024/06/LAHORE-SKY_INTERIOR-1-copy-scaled.webp') }}" alt="LAHORE SKY GALLERY 12">
                    <div class="overlay fade-overlay">
                        <div class="text">+</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter offices">
                <div class="item animated wow fadeIn ">
                    <img src="{{ $themeUri }}/assets/images/gallery-8.webp" alt="LAHORE SKY GALLERY 8">
                    <div class="overlay fade-overlay">
                        <div class="text">+</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter exterior">
                <div class="item animated wow fadeIn ">
                    <img src="{{ $themeUri }}/assets/images/gallery-9.webp" alt="LAHORE SKY GALLERY 9">
                    <div class="overlay fade-overlay">
                        <div class="text">+</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter shops">
                <div class="item animated wow fadeIn ">
                    <img src="{{ $themeUri }}/assets/images/gallery-10.webp" alt="LAHORE SKY GALLERY 10">
                    <div class="overlay fade-overlay">
                        <div class="text">+</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 imagezoom filter shops">
                <div class="item animated wow fadeIn ">
                    <img src="{{ $themeUri }}/assets/images/gallery-11.webp" alt="LAHORE SKY GALLERY 11">
                    <div class="overlay fade-overlay">
                        <div class="text">+</div>
                    </div>
                </div>
            </div>
			<div class="col-md-3 imagezoom filter parking">
                <div class="item animated wow fadeIn ">
                    <img src="{{ url('/wp-content/uploads/2024/06/LAHORE-SKY_INTERIOR-28-copy-scaled.webp') }}" alt="LAHORE SKY GALLERY 12">
                    <div class="overlay fade-overlay">
                        <div class="text">+</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>


        <div class="p-3">
            <p>Thanks for contacting and submitting your query to Lahore Sky! We appreciate your interest and are happy to answer any questions you have. At Lahore Sky, we're committed to providing exceptional service and creating a lifestyle experience that soars above the rest. We will get back to you shortly!</p>
        </div>
    </div>
</div>

@endsection
