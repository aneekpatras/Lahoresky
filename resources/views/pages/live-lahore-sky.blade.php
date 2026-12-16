@extends('layouts.app')

@section('content')

<section class="main-live main-live1">
    <div class="container">
        <h1>
            LAHORE SKY LIVE
        </h1>
    </div>
</section>

<div class="container live-video">
    <div class="live-text">
        <p>Welcome to our groundbreaking initiative in the real estate industry of Pakistan! Join us for a live stream of the construction progress of our prestigious high-rise project Lahore SKY on Main Ferozpur Road, Lahore. We are excited to offer our existing and potential clients an unprecedented level of transparency and engagement by providing 24/7 access to the construction site.</p>
        <p>
            At OZ Developers, we believe in fostering trust and keeping our clients informed every step of the way. With this live stream, you can witness the transformation of our high-rise from its foundation to its final touches. Explore the meticulous craftsmanship, cutting-edge technology, and stunning architectural design that sets our project apart.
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
        <h2>CONSTRUCTION UPDATE MILESTONES FOR LAHORE SKY</h2>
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
                <h2>In-Progress Milestone</h2>
                <p><i class="fa fa-check" style="color: #fff; background-color: green; padding: 5px;"></i><strong> Groundbreaking Ceremony :</strong> The official start of construction is celebrated with a groundbreaking ceremony attended by esteemed project stakeholders and community members.</p>
                <p><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i><strong> Shoring Process:</strong> Lahore Sky’s construction marches on! The shoring systems guarantee worker safety and lay a solid foundation, while innovative techniques pave the way for its steady, secure rise. Stay tuned for further progress updates!</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> Foundation Pour:</strong> After the initiation of the project, the concrete will be poured for a robust building foundation.</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> Excavation Work:</strong> Pre-excavation work will ensure the preparation of the construction site for further development.</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> Raft and Frame Layout:</strong> Once the excavation is done, the raft foundation and structural framework will be worked on guaranteeing the solid integrity of the building.</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> Retaining Walls:</strong> For the basement levels, retaining walls will be constructed to provide support.</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> Basement Slab:</strong> The basement will be constructed into 3 levels and the slab installation will be conducted from the lowest level (B1) towards the 2nd level and then the 3rd.</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> Foundation Pour:</strong> The beginning of vertical construction will be signaled as concrete is poured for the building’s foundation.</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> Topping Out / Gray Structure:</strong> Soon, the building will ascend to its full height, culminating in a topping-out ceremony where the final piece of the structural puzzle will be locked into place. Each floor will rise sequentially, taking approximately 6-7 weeks each.</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> A towering crane:</strong> will soon stand guard over the construction site, expediting the process and guaranteeing adherence to the timeline for an on-time project delivery.</p>
            </div>
            <div class="col-md-6">
                <h2>Completed Milestone</h2>
                <p>Ground and 1st floors are completed, with construction progress continuing on the higher floors, and The Gray Structure is expected to be completed in 30 – 35 months.</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> Exterior Completion:</strong> The exterior walls, windows, and roofing will be completed, protecting the building’s interior from the elements.</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> Interior Fit-Out Initiation:</strong> Interior construction work will begin, including the installation of utilities, partitions, and HVAC systems.</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> Final Inspection and Code Compliance:</strong> The building will undergo a thorough inspection to ensure it meets all safety and code requirements.</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> Occupancy Permit Granted:</strong> The local authorities will issue an occupancy permit, allowing tenants to move in.</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> Tenant Move-In:</strong> Tenants will start occupying the building’s residential or commercial spaces.</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> Project Completion and Handover:</strong> The construction project will be officially completed, and ownership or management will be handed over to the relevant parties.</p>
                <p><strong><i class="fa fa-recycle" style="color: #fff; background-color: #1431a8; padding: 5px;"></i> Post-Occupancy Evaluation:</strong> Continuous monitoring and evaluation of the building’s performance and any necessary adjustments will be made.</p>
            </div>
        </div>
    </div>
</section>


@endsection
