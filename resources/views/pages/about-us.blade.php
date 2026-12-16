@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12 video-about-us">
            <iframe id="videoFrame" src="https://www.youtube.com/embed/xxGXIL-_Tdw?autoplay=1&cc_load_policy=1 playlist=tgbNymZ7vqY&loop=1" allow="autoplay; encrypted-media" title="about-us-video" frameborder="0" allowfullscreen></iframe>
        </div>
    </div>
</div>
<!-- ABOUT OZ DEVELOPERS (PVT) LTD. -->
<section class="about-us-main">
    <div class="container ">
        <div class="row ">
            <div class="col-md-12 col-lg-6 col-sm-12  about-us-text">
                <h4 class="heading-about-us">ABOUT OZ DEVELOPERS (PVT) LTD.</h4>
                <p> Devoted to development is the core slogan of OZ Developers (Pvt) Ltd. Chronological emergence started in Pakistan’s real estate industry with escalating opportunities for the best investment plans and solutions to experience remunerative acquisitions. Under the leadership of Hamza Majeed, Chairman of OZ Developers (Pvt) Ltd., becoming a hallmark venture by qualifying the established standards in the real estate zone. We assist through the profound ideas proficient of carrying the project towards the magnificent architecture. OZ Developers (Pvt) Ltd. is set for service contributions to local and overseas clients with reliable strategies. Our dedicated team assembled with highly professional skills remains on board for the best outcomes to come. We believe in innovation interference for ideological developments in the arcade of real estate. Rendering quality service to raise the lucrative receiving for the client will continue to the edge of excellence. </p>
            </div>
            <div class="col-md-12 col-lg-6 col-sm-12 about-us-iamge">
                <div class="newbanner">
                    <div class="elementor-widget-container">
                    <img src="{{ $themeUri }}/assets/images/about-us.webp" alt="ABOUT OZ DEVELOPERS (PVT) LTD.">
                    </div>
                </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- CHAIRMAN MESSAGE -->
<section class="middle-about-us">
    <div class="container ">
        <div class="row ">
            <div class="col-md-12 col-lg-6 col-sm-12 about-us-iamge">
            <div class="newbanner">
                    <div class="elementor-widget-container">
                    <img src="{{ $themeUri }}/assets/images/About-Us-Chair-Man-Message-1.webp" alt="CHAIRMAN MESSAGE">
                    </div>
                </div>
            </div>
            <div class="col-md-12 col-lg-6 col-sm-12 about-us-text">
                <h4 class="heading-about-us">CHAIRMAN MESSAGE</h4>
                <p>Past attached with a prestigious down-to-work background with multifarious businesses. I came up with the vision to nurture the modern-day <strong>real estate business model</strong> in our developing society. After setting this goal, there was zero tolerance and commitment to plan and lead generating executions for company credibility and customer satisfaction. Our aim is above the barriers and share livelihood opportunities among plenty of families. Thriving struggle with exceptional interpersonal skills and knowledge relevancy of our team is built to build the customer alliance with us. Commercial groups of the country are mostly in the development wave of OZ Developers. We prefer to serve every client with the pure dedication of a paramount strategic map. The company’s surveillance is moving to rectify real estate issues all around Pakistan. Great projects are ahead as a challenge and will prove a gateway towards the prevailing real estate business minds. </p>
            </div>

        </div>
    </div>
</section>
<!-- STRATEGY, MISSION, VISION -->
<section class="about-us-main">
    <div class="container ">
        <div class="row ">
            <div class="col-md-12 col-lg-6 col-sm-12 about-us-iamge">
            <div class="newbanner">
                    <div class="elementor-widget-container">
                    <img src="{{ $themeUri }}/assets/images/about-us-1.webp" alt="STRATEGY MISSION VISION">
                    </div>
                </div>
            </div>
            <div class="col-md-12 col-lg-6 col-sm-12 about-us-text">
                <ul class="last-about-us">
                    <h4 class="heading-about-us">STRATEGY, MISSION, VISION</h4>
                    <li>
                        Driving with the vision of paramount real estate prospects into/towards the phenomenal projects
                    </li>
                    <li>
                        Trust in tireless commitment and dedicated exertion for the customers’ mandate to render lucrative real estate services
                    </li>
                    <li>
                        Exploring the sets of strategies to pave the prime <strong>real estate models</strong> into the vital ventures
                    </li>
                </ul>
            </div>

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
                    c-0.468-1.5-1.167-3.15-2.101-4.95c-0.267-0.533-0.399-0.865-0.399-1c0-0.333,0.2-0.6,0.601-0.8L46.037,14.218z"></path></g></svg><h1 class="testimonial-title">TESTIMONIALS</h1><p class="testimonial-content">{!! $t->content !!}</p><div class="author-name"><h5>{{ $t->client_name }}</h5><p>{{ $t->designation === '' ? '' : ' - '.$t->designation }}</p></div></div>@endforeach

            </div>
            <!-- Add pagination and navigation elements -->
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
</section>
<script>
    var swiper = new Swiper(".mytestimonial", {
        slidesPerView: 1,
        loop: true,
        autoplay: {
            delay: 20000,
            disableOnInteraction: false,
        },
        speed: 1000,
        spaceBetween: 0,

        navigation: {
            nextEl: ".custom-swiper-button-next",
            prevEl: ".custom-swiper-button-prev",
        },
    });
</script>

@endsection
