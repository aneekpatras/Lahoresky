@extends('layouts.app')

@section('content')
<section class="main-banner blog-us-main">
    <div class="container">
        <h2>{!! $pageHeading !!}</h2>
            </div>
</section>
<div class="container">
    <div class="row property-main">
        <div class="col-lg-9 col-md-12 col-sm-12">
            <form action="#" method="get">
                <div class="search_container">
                    <div class="row">
                        <div class="col-md-4 col-xs-6">
                            <div class="row">
                                <div class="col-md-4"><label>Type</label></div>
                                <div class="col-md-8 commercial">
                                    <select name="type" class="form-control search_select">
                                        <option value="">Any</option>
                                        <option {!! request()->query('type') !== null && request()->query('type') == "Commercial" ? 'selected="selected"' : '' !!}>Commercial</option>
                                        <option {!! request()->query('type') !== null && request()->query('type') == "Residential" ? 'selected="selected"' : '' !!}>Residential</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-xs-6">
                            <div class="row">
                                <div class="col-md-4 mian-bedroom"><label>Bedroom</label></div>
                                <div class="col-md-8 bedroom">
                                    <select name="bedrooms" class="form-control search_select">
                                        <option value="">Any</option>
                                        <option value="Studio" {!! request()->query('bedrooms') !== null && request()->query('bedrooms') == "Studio" ? 'selected="selected"' : '' !!}>Studio</option>
                                        <option value="1 bed" {!! request()->query('bedrooms') !== null && request()->query('bedrooms') == "1 bed" ? 'selected="selected"' : '' !!}>1 bed</option>
                                        <option value="2 bed" {!! request()->query('bedrooms') !== null && request()->query('bedrooms') == "2 bed" ? 'selected="selected"' : '' !!}>2 bed</option>
                                        <option value="3 bed" {!! request()->query('bedrooms') !== null && request()->query('bedrooms') == "3 bed" ? 'selected="selected"' : '' !!}>3 bed</option>
                                        <option value="Penthouses" {!! request()->query('bedrooms') !== null && request()->query('bedrooms') == "Penthouses" ? 'selected="selected"' : '' !!}>Penthouses</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-xs-12">
                            <div class="row">
                                <div class="col-md-4"><label>Floors</label></div>
                                <div class="col-md-8 floor">
                                    <select name="floors" class="form-control search_select">
                                        <option value="0">Any</option> @for ($i = 1; $i <= 15; $i++)
 <option value="{{ $i }}" {!! request()->query('floors') !== null && request()->query('floors') == $i ? 'selected="selected"' : '' !!}>
                                                {{ $i }}</option> 
@endfor

                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row min-max">
                        <div class="col-md-4 col-xs-6">
                            <div class="row">
                                <div class="col-md-4"><label>Min Price</label></div>
                                <div class="col-md-8">
                                    <input type="text" class="form-control search_select" name="min_price" value="{{ request()->query('min_price', '') }}">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 col-xs-6">
                            <div class="row">
                                <div class="col-md-4"><label>Max Price</label></div>
                                <div class="col-md-8">
                                    <input type="text" class="form-control search_select" name="max_price" value="{{ request()->query('max_price', '') }}">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="search_box mt-10">
                        <input type="submit" name="" class="search_btn" value="Search">
                    </div>
                    <div class="clear"></div>
            </form> 
        </div>
        @foreach ($properties as $p)
            <a href="{{ $p->url }}">
                
            </a>
            <article class="{{ $p->post_class }}">
                <div class="container-bg mt-2 custom-fonts-cards">
                    <div class="custom-row " style="display: flex;">
                        <div class="width-ml">
                            <a class="floor-plan">
								{!! $p->thumbnail !!}
							</a>
                        </div>
                        <div class="custom-call ">
                            <div class="custom-row-mt">
                                <div class="custom-mlp">
                                    <span class="for_sale1"> <i class="fa fa-tag"></i> For Sale </span>&nbsp;&nbsp;<span class="for_map1"> <i class="fa fa-map-marker"></i> Lahore </span>
									<div class="custom-a marcellus-regular">
                                <h3 class="product-title-card"><a class="marcellus-regular" rel="bookmark">{!! $p->title !!}</a></h3>
                                <p class="custom-b marcellus-regular">{!! $p->meta['address'] !!}</p>
                            </div>
                                </div>
                                <div>
                                    <img class='our-logo' src="{!! $p->meta['logo_image_url'] !!}" alt="Logo">
                                </div>
                            </div>
                            
                            <div class=" custom-c">
                                <div class="objects">
                                    <ul class="custom-f">
                                        <li class="custom-g"> <i class="fa-solid fa-bed icon_t custom-m"></i> Bedroom:
                                            {!! $p->meta['bedrooms'] !!}</li>
                                        <li class="custom-g"> <i class="fa-solid fa-image icon_t custom-m"></i> Images</li>
                                        <li class="custom-g">
                                            <i class="custom-m fa-solid fa-building icon_t"></i> Floor:
                                            {!! $p->meta['floors'] !!}
                                        </li>
                                        <li class="custom-g"> <i class=" custom-m   fa-solid fa-video icon_t"></i> Videos
                                        </li>
                                        <li class="custom-g"> <i class=" custom-m   fa-solid fa-paperclip   icon_t"></i>
                                            Unit Size: {!! $p->meta['unit_size'] !!}</li>
                                    </ul>
                                </div>
                                <div class="objects1">
                                    <ul class="custom-k">
                                        <li class="custom-g"> <i class=" custom-m  fa-solid fa-paperclip icon_t"></i>Unit
                                            Size: {!! $p->meta['unit_size'] !!}</li>
                                        <li class="custom-g">
                                            <i class="custom-m fa-solid fa-building icon_t"></i> Floor: {!! ($p->meta['floors'] >= 5 && $p->meta['floors'] <= 11) ? $p->meta['floors'] : '5-11' !!}
                                        </li>
                                    </ul>
                                </div>
                                <div>
                                </div>
                            </div>
                            <div class="btn-l">
									<div style="margin-left: 0.5rem;text-align: center;">
										<p class="prices">PKR {!! $p->meta['price'] !!}</p>
										<span class="down-1" style="font-size: 12px;">Down Payment</span>
									</div>
                                <div>
									<div class="d-flex inventry-popup-button">	
										<div>
                                        <button 
											class="inventrybutton schedule-property" 
											data-bedrooms="{{ $p->meta['bedrooms'] }}"
											data-project="{{ $p->meta['project'] }}">
											Book Now
										</button>
                                    </div>
											<div class="contact_icon">
												<a href="whatsapp://send?abid={{ config('site.contact.phone_primary_tel') }}&amp;text=Hello!"><span class="whatspp_icon1"><i class="fa-brands fa-whatsapp call_i"></i></span></a>
												<a href="tel:{{ config('site.contact.phone_primary_tel') }}"><span class="call_icon1"><i class="fa fa-phone call_i"></i></span></a>&nbsp;&nbsp;
											</div>
									</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </article>
            @if ($p->meta['ads_image_url'] !== '')
                <div class="ad-container">
                    <div class="ad-image">
                        <img src="{{ $p->meta['ads_image_url'] }}" alt="Ads Image">
                        <button class="adsclose" onclick="closeAd(this)">X</button>
                    </div>
                    <div class="container ads_write">
                        <pre>Does the ad relevent to your page?  <i class="fa-regular fa-circle-xmark"></i></pre>
                    </div>
                </div>
            @endif

            <!-- End of ads image code -->
        @endforeach

        <div class="pagination">
            {!! $pagination !!}
        </div>
        
    </div>
    <div class="col-lg-3 col-md-12 sidebar-banner-content">
        <div class="search_card">
            <div class="folow_us">
                <i class="fa fa-check-circle green_color"></i> Follow Us
            </div>
            <div class="d-flex justify-content-between margin-top-20">
                <div>
                    <a href="https://www.facebook.com/lahoreskyofficial" class="shareToFacebook icon-l text-center"><i class="fab fa-facebook-f font-14 color-facebook"></i></a>
                </div>
                <div>
                    <a href="https://www.pinterest.com/lahoresky/" class="shareToTwitter icon-xl text-center"><i class="fab fa-pinterest font-14 color-twitter"></i></a>
                </div>
                <div>
                    <a href="https://WWW.INSTAGRAM.COM/LAHORESKY/" class="shareToWhatsApp icon-xl text-center"><i class="fab fa-instagram font-14 color-instagram"></i></a>
                </div>
                <div>
                    <a href="https://www.youtube.com/@LahoreSky" class="shareToWhatsApp icon-xl text-center"><i class="fab fa-youtube font-14 color-instagram"></i></a>
                </div>
                <div>
                    <a href="https://www.linkedin.com/company/lahore-sky" class="shareToLinkedIn icon-xl text-center"><i class="fab fa-linkedin-in font-14 color-linkedin"></i></a>
                </div>
            </div>
        </div>
        <div class="property-side-banner">

            <div>
                <img src="{{ url('/') }}/wp-content/uploads/2024/05/320x585-post-3.webp" alt="satisfaction">
            </div>

            <div class="swiper mySwiper">
                <div class="swiper-wrapper">
                    <div class="swiper-slide">
                        <img src="{{ $themeUri }}/assets/images/sidebar-1.webp" alt="outstanding">
                    </div>
                    <div class="swiper-slide">
                        <img src="{{ $themeUri }}/assets/images/sidebar-2.webp" alt="side-bar-2">
                    </div>
                </div>
            </div>

        </div>
        <div class="property-small-banner">
            <div>
                <img src="{{ $themeUri }}/assets/images/small-sidebar-1.webp" alt="side-bar-4">

            </div>
            <div class="swiper mySwiper">
                <div class="swiper-wrapper">
                    <div class="swiper-slide">

                        <img src="{{ $themeUri }}/assets/images/small-sidebar-2.webp" alt="side-bar-5">
                    </div>
                    <div class="swiper-slide">
                        <img src="{{ $themeUri }}/assets/images/small-sidebar-3.webp" alt="satisfaction">
                    </div>
                </div>
            </div>
            <div>
                <img src="{{ $themeUri }}/assets/images/small-sidebar-4.webp" alt="outstanding">
            </div>
        </div>
    </div>
</div>

<div class="row p-0 content-row">
    <div class="col-12 content-end p-0">
        <div class="pt-5">
            <div class="text-left">
                <h2>APARTMENTS IN LAHORE</h2>
                Have you saved enough to invest in real estate in Lahore? Lahore
                Sky (a high-rise community living building developed by OZ
                Developers) offers a perfect blend of residential and commercial
                prospects for investors. Whether you are searching for a 1 bed
                apartment, 2 bed apartment, 3 bed apartment, or even a luxurious
                penthouse, this project will not disappoint you! Lahore Sky's
                affordable payment plans and affordable budget aid you in
                securely investing your savings into an affordable residential
                or commercial property in Lahore. As you know, commercial
                property prices in the city have been skyrocketing recently, so
                you can rest assured that at Lahore Sky, you will pay less than
                1% and benefit more than expected.
                <br /><br />
                <h2>1 BED APARTMENTS IN LAHORE</h2>
                For people who love a compact and minimalistic approach, a 1 bed
                apartment at Lahore Sky is an excellent rental/permanent
                residential space. With all the modern amenities, the project
                offers a stylish and trendy ambiance. You, a professional or a
                small family, can enjoy hassle-free luxury living here without
                worrying about the non-availability of anything. To make things
                easier, these apartments in Lahore make your investments easier
                by offering installment plans that you can cater to without any
                worries.
                <br /><br />
                <h2>SPACIOUS 2 BED AND 3 BED APARTMENTS IN LAHORE</h2>
                Are you looking for more comfort or added space? Studio
                apartments in Lahore add 5 stars to the coziness you desire. For
                a spacious approach, 2 bed apartment in Lahore or a 3 bed
                apartment in Lahore offers the right accommodation. These
                high-end apartments are packed with features, amenities, and
                specs that make your family feel comfortable every day. The
                prime location of Lahore Sky makes it an amazing example for
                investors who are looking to gain ample ROI in the future.
                Lahore Sky is one of the projects that offers budget-friendly
                prices for real estate.
                <br /><br />
                <h2>COMMUNITY LIVING AND PRIME LOCATION</h2>
                Lahore Sky is a leading-edge community living project that
                offers affordable apartments with just the right amount of
                luxury and exclusivity. One prime example is the posh penthouses
                in Lahore Sky, which combines premium amenities and a skyline
                view that is never seen in any other high-rise building. Lahore
                Sky is a place to relax and make the most of your lifestyle in a
                6-tower community living space that closely knits the people
                around you. A prestigious and high-end lifestyle is common at
                the penthouses in Lahore Sky, as you get the best of the best in
                the city of Lahore at an unbelievable price range.
                <br /><br />
                <h2>COMMERCIAL PROPERTIES IN LAHORE SKY</h2>
                Counting out the 1 bed apartment in Lahore Sky, 2 bed apartment
                in Lahore Sky, and 3 bed apartment in Lahore Sky, you get
                numerous chances to invest in commercial real estate. This
                high-rise project not only has a residential section but is also
                a business hub for startups and IT businesses. If you are not
                here for apartments in installments, then why not have a look at
                the commercial properties that cater to various sizes of
                companies? Lahore Sky is in the middle of an economic network
                that spans across the city, which makes it an ideal project to
                invest in!
                <br /><br />
                For people trying to find a place to call home, the 1 bed
                apartment in Lahore, slightly larger 2 bed apartment in Lahore,
                spacious 3 bed apartment in Lahore, or even the top-tier
                penthouses in Lahore are an investment worthwhile! Lahore Sky is
                a high-rise project that has something for everyone and an
                easy-to-find installment plan. To get your hands on apartments
                in installments and this prime location in the heart of the
                city, you do not need any second thoughts. Lahore Sky has
                reasonable apartments in Lahore that offer long-term growth on
                your residential and commercial investments. Contact us now and
                secure your savings for the future!
            </div>
        </div>
    </div>
</div>
</div>
</div>

<script>
    function closeAd(button) {
        var adContainer = button.parentElement.parentElement;
        var adImage = adContainer.querySelector('.ad-image');
        var adText = adContainer.querySelector('.ads_write');

        // Hide the image
        adImage.style.display = 'none';

        // Display the text
        adText.style.display = 'block';
    }
</script>

</div><!-- .wrap --> @endsection
