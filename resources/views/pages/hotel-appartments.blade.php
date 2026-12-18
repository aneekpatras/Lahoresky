@extends('layouts.app')

@section('content')

<section class="mian-itpark">
    <picture>
        <source media="(max-width:650px)" srcset="{!! $sec->url('b01.img1') !!}">
        <img src="{!! $sec->url('b01.img2') !!}" alt="{!! $sec->attr('b01.img2-alt') !!}">
    </picture>
</section>

<section>
    <div class="container sky-heading">
        <div class="row">
            <div class="col-md-12">
               <div class="d-flex itpark-text">
                <svg width="30" height="40" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8;" xml:space="preserve">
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
                <h2> {!! $sec->text('b02.text1') !!} </h2>
            </div>
                <p> {!! $sec->text('b02.text2') !!}   </p>
            </div>
            <p>{!! $sec->rich('b02.text3') !!} </p>
			<p>{!! $sec->text('b02.text4') !!}<a href="{!! $sec->url('b02.link1') !!}"><b> {!! $sec->text('b02.text5') !!}</b></a>{!! $sec->text('b02.text6') !!} </p>
		</div>
	</div>
</section>

<section class="choosebg">
    <div class="container p-3">
        <div class="w-width">
            <!-- Column for text content -->
            <div class="w-60">
                <div class="newbanner">
                    <div class="elementor-widget-container">
                        <img src="{!! $sec->url('b03.img1') !!}" alt="{!! $sec->attr('b03.img1-alt') !!}">
                    </div>
                </div>
            </div>
            <div class="w-40 prl-2">
				<div class="d-flex itpark-text dfo-text">
                <svg width="30" height="40" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8;" xml:space="preserve">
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
                <h2>{!! $sec->text('b03.text1') !!}</h2>
					   <br>
					   <br>
            </div>
                <div class="col-md-12">
					<p>
						{!! $sec->text('b03.text2') !!} 
					</p>
					<p>
						<b>{!! $sec->text('b03.text3') !!}</b>
					</p>
				   <p>
					    {!! $sec->rich('b03.text4') !!}</p>
				   <p>
					   <strong>{!! $sec->text('b03.text5') !!} </strong> {!! $sec->text('b03.text6') !!} <a href="{!! $sec->url('b03.link1') !!}"><b>{!! $sec->text('b03.text7') !!}</b></a>{!! $sec->text('b03.text8') !!}
				   </p>
				   <p>
					  {!! $sec->rich('b03.text9') !!}
				   </p>
				   <p>
					  {!! $sec->rich('b03.text10') !!}
				   </p>	
            </div>
            </div>
        </div>
		<br>
		<br>
		<p>
			{!! $sec->text('b03.text11') !!}
		</p>
		<p>
			<b>{!! $sec->text('b03.text12') !!}</b>
		</p>
		<p>
			{!! $sec->text('b03.text13') !!} 
		</p>
    </div>
</section>

<section>

</section>

<section class="overviewbg">
    <div class="container">
        <div class="w-width p-5">
            <!-- Column for text content -->
            <div class="w-40 pr-2">
               <div class="col-md-12">
               <div class="d-flex itpark-text dfo-text">
                <svg width="30" height="40" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8;" xml:space="preserve">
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
                <h2> {!! $sec->text('b05.text1') !!}</h2>
				   <br>
            </div>
				   <br>
                <p>
					    {!! $sec->rich('b05.text2') !!}</p>
				   <p>
					   {!! $sec->rich('b05.text3') !!}
				   </p>
				   <p>
					  <strong>•	Housekeeping & Maintenance – </strong>Hassle-free living with dedicated services.
				   </p>
				   <br>
				   <p>
					  {!! $sec->rich('b05.text4') !!}
				   </p>	
				   
		</div>
            </div>

            <div class="w-60">
                <div class="newbanner">
                    <div class="elementor-widget-container">
                        <img src="{!! $sec->url('b05.img1') !!}" alt="{!! $sec->attr('b05.img1-alt') !!}">
                    </div>
                </div>
            </div>
        </div>
		<div class="d-flex itpark-text dfo-text">
                <svg width="30" height="40" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8;" xml:space="preserve">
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
                <h2>{!! $sec->text('b05.text5') !!}</h2>
				   <br>
            </div>
				   <p>
					 {!! $sec->text('b05.text6') !!}
				   </p>	
				   <p>
					  {!! $sec->rich('b05.text7') !!}
				   </p>	
				   <p>
					  {!! $sec->rich('b05.text8') !!}
				   </p>	
				   <p>
					  <strong>•	Leisure & Recreation – </strong>Ideal for social gatherings, fitness activities, and relaxation.
				   </p>	
		<p>
			{!! $sec->text('b05.text9') !!}
		</p>
		<p>
			{!! $sec->rich('b05.text10') !!}
		</p>
    </div>
</section>

<section class="choosebg">
    <div class="container p-3">
        <div class="w-width">
            <!-- Column for text content -->
            <div class="w-60">
                <div class="newbanner">
                    <div class="elementor-widget-container">
                        <img src="{!! $sec->url('b06.img1') !!}" alt="{!! $sec->attr('b06.img1-alt') !!}">
                    </div>
                </div>
            </div>
            <div class="w-40 prl-2">
				<div class="d-flex itpark-text dfo-text">
                <svg width="30" height="40" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8;" xml:space="preserve">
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
                <h2>Diverse Apartment Options – 1, 2, & 3 Bedroom Units</h2>
					   <br>
					   <br>
            </div>
                <div class="col-md-12">
					<p>
						{!! $sec->text('b06.text1') !!}
					</p>
					<p>
						<strong>{!! $sec->text('b06.text2') !!}</strong>
					</p>
				   <p>{!! $sec->text('b06.text3') !!}</p>
				   <p>
					   {!! $sec->text('b06.text4') !!}
				   </p>
				   <p>
						<strong>{!! $sec->text('b06.text5') !!}</strong>
					</p>
				   <p>{!! $sec->text('b06.text6') !!}</p>
				   <p>
					   {!! $sec->text('b06.text7') !!}
				   </p>
					<p>
						<strong>{!! $sec->text('b06.text8') !!}</strong>
					</p>
				   <p>{!! $sec->text('b06.text9') !!}</p>
				   <p>
					   {!! $sec->text('b06.text10') !!}
				   </p>
            </div>
            </div>
        </div>
		<p>
			{!! $sec->text('b06.text11') !!}
		</p>
    </div>
</section>

<section>
    <div class="container sky-heading">
        <div class="row">
            <div class="col-md-12">
                <div class="d-flex itpark-text dfo-text">
                    <svg width="30" height="40" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8;" xml:space="preserve">
                        <style type="text/css">
                            .st0 { fill: #5DAED3; }
                        </style>
                        <g><rect x="2" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="2" y="5" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="6" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="6" y="5" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="10" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="14" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="10" y="5" class="st0" width="3" height="3"></rect></g>
                    </svg>
                    <h2>{!! $sec->text('b07.text1') !!}</h2>
                </div>
                <p>{!! $sec->text('b07.text2') !!}</p>
                <p>{!! $sec->rich('b07.text3') !!}</p>
                <p>{!! $sec->rich('b07.text4') !!}</p>
                <p>{!! $sec->rich('b07.text5') !!}</p>
                <p>{!! $sec->text('b07.text6') !!}</p>
                 <div class="d-flex itpark-text dfo-text">
                    <svg width="30" height="40" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8;" xml:space="preserve">
                        <style type="text/css">
                            .st0 { fill: #5DAED3; }
                        </style>
                        <g><rect x="2" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="2" y="5" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="6" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="6" y="5" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="10" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="14" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="10" y="5" class="st0" width="3" height="3"></rect></g>
                    </svg>
                    <h2>{!! $sec->text('b07.text7') !!}</h2>
                </div>
                <p>{!! $sec->rich('b07.text8') !!}</p>
                <p><strong>• Food Court & Restaurants –</strong> A Culinary Delight.</p>
                <p>{!! $sec->rich('b07.text9') !!}</p>
                <p><strong>• Swimming Pool & Gym –</strong> Fitness and Wellness.</p>
                <p><strong>• Mosque & School –</strong> A Community-Centered Approach.</p>
                <p>{!! $sec->rich('b07.text10') !!}</p>
                 <div class="d-flex itpark-text dfo-text">
                    <svg width="30" height="40" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8;" xml:space="preserve">
                        <style type="text/css">
                            .st0 { fill: #5DAED3; }
                        </style>
                        <g><rect x="2" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="2" y="5" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="6" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="6" y="5" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="10" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="14" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="10" y="5" class="st0" width="3" height="3"></rect></g>
                    </svg>
                    <h2>{!! $sec->text('b07.text11') !!}</h2>
                </div>
                <p><strong>• High Rental Yields & ROI </strong><br> With the growing demand for luxury apartments and hotel residences, Lahore Sky promises attractive rental income and property appreciation.</p>
                <p><strong>• Secure & Gated Community </strong><br> The highly secure and gated environment ensures peace of mind for both investors and residents.</p>
                <p><strong>• Modern Infrastructure & Urban Planning </strong><br> Developed by OZ Developers, Lahore Sky adheres to international construction standards, ensuring a high-quality living experience.</p>
                <div class="d-flex itpark-text dfo-text">
                    <svg width="30" height="40" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8;" xml:space="preserve">
                        <style type="text/css">
                            .st0 { fill: #5DAED3; }
                        </style>
                        <g><rect x="2" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="2" y="5" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="6" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="6" y="5" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="10" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="14" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="10" y="5" class="st0" width="3" height="3"></rect></g>
                    </svg>
                    <h2>{!! $sec->text('b07.text12') !!}</h2>
                </div>
                <p>{!! $sec->text('b07.text13') !!}</p>
                <p>{!! $sec->text('b07.text14') !!}</p>
                 <div class="d-flex itpark-text dfo-text">
                    <svg width="30" height="40" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8;" xml:space="preserve">
                        <style type="text/css">
                            .st0 { fill: #5DAED3; }
                        </style>
                        <g><rect x="2" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="2" y="5" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="6" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="6" y="5" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="10" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="14" y="1" class="st0" width="3" height="3"></rect></g>
                        <g><rect x="10" y="5" class="st0" width="3" height="3"></rect></g>
                    </svg>
                    <h2>{!! $sec->text('b07.text15') !!}</h2>
                </div>
                <p>{!! $sec->rich('b07.text16') !!}</p>
                <p>{!! $sec->rich('b07.text17') !!}</p>
                <p>{!! $sec->rich('b07.text18') !!}</p>
                <p>{!! $sec->rich('b07.text19') !!}</p>
                <p>{!! $sec->rich('b07.text20') !!}</p>
            </div>
        </div>
    </div>
</section>


<section class="itpark-main-text">
    <div class="container">
        <div>
            <div class="d-flex itpark-text">
                <svg width="30" height="40" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8;" xml:space="preserve">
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
                <h2>{!! $sec->text('b08.text1') !!}</h2>
            </div>
            
				<div class="col-12 col-md-12 col-lg-12 p-3">
					<div class="swiper amenities-slider">
						<div class="swiper-wrapper">
							<img class="swiper-slide" src="{!! $sec->url('b08.img1') !!}" alt="{!! $sec->attr('b08.img1-alt') !!}">
						</div>
						<div class="swiper-button-prev"></div>
						<div class="swiper-button-next"></div>
					</div>
				</div>
        </div>
        </div>
		
</section>

<section class="immediate">
    <div class="container">
        <h3>{!! $sec->rich('b09.text1') !!}</h3>
        <div class=" signing-btn">
            <div class="signing-btn book-btn">
                <div class="row">
                    <div class="signing-btn">

						<button class="openModal btn-primary text-light">
                        {!! $sec->text('b09.text2') !!}
                    </button>

                        <div id="myModalbook" class="modal">
                            <div class="modal-content">
                                <span class="closebook">{!! $sec->text('b09.text3') !!}</span>
                                <h2>{!! $sec->text('b09.text4') !!}</h2>
                                <form id="footer-form" method="post">
									<label>
										<b>Full Name</b>
										<input size="40" aria-required="true" aria-invalid="false" value="" type="text" name="name">
										<div class="invalid-feedback" style="display: none; color: #dc3232;">
											This field is required.
										</div>
									</label>
									
									<label>
										<b>Your email</b>
										<input size="40" type="email" name="email" aria-required="true">
										<div class="invalid-feedback" style="display: none; color: #dc3232;">
											This field is required.
										</div>
									</label>

									<label>
										<b>Whatsapp number</b>
										<input size="40" aria-required="true" aria-invalid="false" value="" type="text" name="phone">
										<div class="invalid-feedback" style="display: none; color: #dc3232;">
											This field is required.
										</div>
									</label>
									
									
									<label>
										<b>Your message (optional)</b>
										<textarea cols="40" rows="2" aria-invalid="false" name="message"></textarea>
									</label>

									<label>
										<b>City</b>
										<input size="40" aria-invalid="false" value="" type="text" name="city">
									</label>

									<div class="line-btn">
										<button type="submit" name="submit" class="custom-btn">Submit</button>
									</div>
								</form>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<section class="itpark-main-text">
    <div class="container gallery">
        <div class="d-flex itpark-text">
            <svg width="30" height="40" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" id="Layer_1" x="0px" y="0px" viewBox="0 0 18 8" style="enable-background:new 0 0 18 8;" xml:space="preserve">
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
            <h2>{!! $sec->text('b10.text1') !!}</h2>
        </div>
		
        <div class="gallery-images">
            <div class="row">
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
						<img class="" src="{!! $sec->url('b10.img1') !!}" alt="{!! $sec->attr('b10.img1-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b10.text2') !!}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn">
                       <img class="" src="{!! $sec->url('b10.img2') !!}" alt="{!! $sec->attr('b10.img2-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b10.text3') !!}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
                        <img class="" src="{!! $sec->url('b10.img3') !!}" alt="{!! $sec->attr('b10.img3-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b10.text4') !!}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
                        <img class="" src="{!! $sec->url('b10.img4') !!}" alt="{!! $sec->attr('b10.img4-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b10.text5') !!}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
                        <img class="" src="{!! $sec->url('b10.img5') !!}" alt="{!! $sec->attr('b10.img5-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b10.text6') !!}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
                        <img class="" src="{!! $sec->url('b10.img6') !!}" alt="{!! $sec->attr('b10.img6-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b10.text7') !!}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
                        <img class="" src="{!! $sec->url('b10.img7') !!}" alt="{!! $sec->attr('b10.img7-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b10.text8') !!}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
                       <img class="" src="{!! $sec->url('b10.img8') !!}" alt="{!! $sec->attr('b10.img8-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b10.text9') !!}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
                        <img class="" src="{!! $sec->url('b10.img9') !!}" alt="{!! $sec->attr('b10.img9-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b10.text10') !!}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!--IT-park Map -->
<section class="last-itpark">
    <div class="container-fluid">
        <div class="d-flex align-center custom-title mtb-1">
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
            <h3 class="m-01 text-light">{!! $sec->text('b11.text1') !!}</h3>
        </div>
        <div class="row">
            <div class="col-md-4 last-dropdown">
                <div class="accordion-item">
                    <h2 class="mtb-1">
                        <button class="accordion-button">
                            DHA PHASE 10 & Grand Avenue
                            <i class="fas fa-caret-right icon"></i>
                        </button>
                    </h2>
                    <div class="accordion-body">
                        Lahore sky Opposite DHA PHASE 10 & Grand Avenue.
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="mtb-1">
                        <button class="accordion-button">
                            CENTRAL PARK & PLAM CITY
                            <i class="fas fa-caret-right icon"></i>
                        </button>
                    </h2>
                    <div class="accordion-body">
                        {!! $sec->text('b11.text2') !!}
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="mtb-1">
                        <button class="accordion-button">
                            {!! $sec->text('b11.text3') !!}
                            <i class="fas fa-caret-right icon"></i>
                        </button>
                    </h2>
                    <div class="accordion-body">
                        {!! $sec->text('b11.text4') !!}
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="mtb-1">
                        <button class="accordion-button">
                              {!! $sec->text('b11.text5') !!}
                            <i class="fas fa-caret-right icon"></i>
                        </button>
                    </h2>
                    <div class="accordion-body">
                        {!! $sec->text('b11.text6') !!}
                    </div>
                </div>
				<div class="accordion-item">
                    <h2 class="mtb-1">
                        <button class="accordion-button">
                              {!! $sec->text('b11.text7') !!}
                            <i class="fas fa-caret-right icon"></i>
                        </button>
                    </h2>
                    <div class="accordion-body">
                         {!! $sec->text('b11.text8') !!}
                    </div>
                </div>
				<div class="accordion-item">
                    <h2 class="mtb-1">
                        <button class="accordion-button">
                              {!! $sec->text('b11.text9') !!} 
                            <i class="fas fa-caret-right icon"></i>
                        </button>
                    </h2>
                    <div class="accordion-body">
                        {!! $sec->text('b11.text10') !!}
                    </div>
                </div>
            </div>
            <div class="col-md-8 neighborbg">
                <img class="" src="{!! $sec->url('b11.img1') !!}" alt="{!! $sec->attr('b11.img1-alt') !!}">
            </div>
        </div>
    </div>
</section>

<!-- // Dropdown accordion -->
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const accordionButtons = document.querySelectorAll(".accordion-button");

        accordionButtons.forEach(function(button) {
            button.addEventListener("click", function() {
                const accordionBody = this.parentElement.nextElementSibling;
                const icon = this.querySelector(".icon");

                this.classList.toggle("open");

                document.querySelectorAll('.accordion-body').forEach(function(body) {
                    if (body !== accordionBody && body.style.display === 'block') {
                        body.style.maxHeight = null;
                        body.style.display = 'none';
                        body.parentElement.querySelector('.accordion-button').classList.remove("open");
                        body.parentElement.querySelector('.icon').classList.remove('fa-caret-down');
                        body.parentElement.querySelector('.icon').classList.add('fa-caret-right');
                    }
                });

                if (accordionBody.style.display === "none" || !accordionBody.style.display) {
                    accordionBody.style.display = "block";
                    setTimeout(function() {
                        accordionBody.style.maxHeight = accordionBody.scrollHeight + "px";
                    }, 10);
                    icon.classList.remove('fa-caret-right');
                    icon.classList.add('fa-caret-down');
                } else {
                    accordionBody.style.maxHeight = null;
                    setTimeout(function() {
                        accordionBody.style.display = "none";
                    }, 300);
                    icon.classList.remove('fa-caret-down');
                    icon.classList.add('fa-caret-right');
                }
            });
        });
    });
</script>
@endsection
