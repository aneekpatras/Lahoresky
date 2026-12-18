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
                <p> {!! $sec->text('b02.text2') !!} </p>
            </div>
            <p> {!! $sec->text('b02.text3') !!} </p>
			<p> {!! $sec->rich('b02.text4') !!} </p>
			<p> {!! $sec->text('b02.text5') !!} </p>
		</div>
	</div>
</section>

<section class="overviewbg">
    <div class="container">
        <div class="w-width p-5">
            <!-- Column for text content -->
            <div class="w-40 pr-2">
                <div class="row">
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
                <h2> {!! $sec->text('b03.text1') !!} </h2>
					   <br>
					   <br>
            </div>
                </div>
               <div class="col-md-12">
				   <p>
					    {!! $sec->rich('b03.text2') !!} </p>
				   <p>
					   {!! $sec->rich('b03.text3') !!}
				   </p>
				   <p>
					  {!! $sec->rich('b03.text4') !!} 
				   </p>
				   <p>
					  {!! $sec->rich('b03.text5') !!} 
				   </p>
				   <p>
					 {!! $sec->rich('b03.text6') !!}  
				   </p>
				  
            </div>
            </div>

            <div class="w-60">
                <div class="newbanner">
                    <div class="elementor-widget-container">
                        <img src="{!! $sec->url('b03.img1') !!}" alt="{!! $sec->attr('b03.img1-alt') !!}">
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section>
<div class="container">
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
                <h2> <a href="tel:{{ config('site.contact.phone_primary_tel') }}">{!! $sec->text('b04.text1') !!}</a></h2>
					   <br>
					   <br>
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
                        <img src="{!! $sec->url('b05.img1') !!}" alt="{!! $sec->attr('b05.img1-alt') !!}">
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
                <h2> {!! $sec->text('b05.text1') !!} </h2>
					   <br>
					   <br>
            </div>
                <ul class="choosedetails">
                    <li>
                        {!! $sec->text('b05.text2') !!}
                    </li>
					<br>
                    <li>
                        {!! $sec->text('b05.text3') !!}
                    </li>
					<br>
                    <li>
                        {!! $sec->text('b05.text4') !!}
                    </li>
					<br>
                    <li>
                        {!! $sec->text('b05.text5') !!}
                    </li>
					<br>
                    <li>
                        {!! $sec->text('b05.text6') !!}
                    </li>
					<br>
					 <li>
                        {!! $sec->text('b05.text7') !!}
                    </li>
					<br>
					<li>
                        {!! $sec->text('b05.text8') !!}
                    </li>
                </ul>
				<div>
					<div class="d-flex button-plan p-3 dfo-button">

                    <button class="openModal btn-primary text-light">
                        {!! $sec->text('b05.text9') !!}
                    </button>

                    <button class="openModal btn-primary text-light">{!! $sec->text('b05.text10') !!}</button>

                </div>
        </div>
				</div>
            </div>
        </div>
    </div>
</section>

<section>
    <div class="container sky-heading">
        <div class="row">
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
                <h2><a href="{!! $sec->url('b06.link1') !!}">{!! $sec->text('b06.text1') !!}</a> </h2>
            </div>
                <p>{!! $sec->text('b06.text2') !!}</p>
            </div>
		</div>
	</div>
</section>

<section>
    <div class="container sky-heading">
        <div class="row">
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
                <h2>{!! $sec->text('b07.text1') !!}</h2>
            </div>
                <p>{!! $sec->text('b07.text2') !!}
</p>
				     <p>{!! $sec->text('b07.text3') !!} 
</p>
				     <p>{!! $sec->text('b07.text4') !!} 
</p>
 <p>{!! $sec->text('b07.text5') !!}</p>
            </div>
		</div>
	</div>
</section>

<section>
    <div class="container sky-heading">
        <div class="row">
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
                <h2>{!! $sec->text('b08.text1') !!}</h2>
            </div>
                <p>{!! $sec->rich('b08.text2') !!}
</p>
				<p>
					{!! $sec->text('b08.text3') !!}
				</p>
				
            </div>
		</div>
	</div>
</section>

<section>
    <div class="container sky-heading">
        <div class="row">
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
                <h2><a href="#">{!! $sec->text('b09.text1') !!}</a></h2>
            </div>
				<p>{!! $sec->text('b09.text2') !!}</p>
				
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
                <h2> {!! $sec->text('b10.text1') !!} </h2>
            </div>
            
				<div class="col-12 col-md-12 col-lg-12 p-3">
					<div class="swiper amenities-slider">
						<div class="swiper-wrapper">
							<img class="swiper-slide p-3" src="{!! $sec->url('b10.img1') !!}" alt="{!! $sec->attr('b10.img1-alt') !!}">
							<img class="swiper-slide p-3" src="{!! $sec->url('b10.img2') !!}" alt="{!! $sec->attr('b10.img2-alt') !!}">
							<img class="swiper-slide p-3" src="{!! $sec->url('b10.img3') !!}" alt="{!! $sec->attr('b10.img3-alt') !!}">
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
			<h3>{!! $sec->rich('b11.text1') !!}</h3>
			<div class=" signing-btn">
				<div class="signing-btn book-btn">
					<div class="row">
						<div class="signing-btn">

							<button class="openModal btn-primary text-light">
							{!! $sec->text('b11.text2') !!}
						</button>

							<div id="myModalbook" class="modal">
								<div class="modal-content">
									<span class="closebook">{!! $sec->text('b11.text3') !!}</span>
									<h2>{!! $sec->text('b11.text4') !!}</h2>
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

<!-- GALLERY OF IT-PARK -->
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
            <h2>{!! $sec->text('b12.text1') !!}</h2>
        </div>
		
        <div class="gallery-images">
            <div class="row">
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
						<img class="" src="{!! $sec->url('b12.img1') !!}" alt="{!! $sec->attr('b12.img1-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b12.text2') !!}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn">
                       <img class="" src="{!! $sec->url('b12.img2') !!}" alt="{!! $sec->attr('b12.img2-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b12.text3') !!}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
                        <img class="" src="{!! $sec->url('b12.img3') !!}" alt="{!! $sec->attr('b12.img3-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b12.text4') !!}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
                        <img class="" src="{!! $sec->url('b12.img4') !!}" alt="{!! $sec->attr('b12.img4-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b12.text5') !!}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
                        <img class="" src="{!! $sec->url('b12.img5') !!}" alt="{!! $sec->attr('b12.img5-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b12.text6') !!}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
                        <img class="" src="{!! $sec->url('b12.img6') !!}" alt="{!! $sec->attr('b12.img6-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b12.text7') !!}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
                        <img class="" src="{!! $sec->url('b12.img7') !!}" alt="{!! $sec->attr('b12.img7-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b12.text8') !!}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
                       <img class="" src="{!! $sec->url('b12.img8') !!}" alt="{!! $sec->attr('b12.img8-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b12.text9') !!}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 imagezoom">
                    <div class="item animated wow fadeIn ">
                        <img class="" src="{!! $sec->url('b12.img9') !!}" alt="{!! $sec->attr('b12.img9-alt') !!}">
                        <div class="overlay fade-overlay">
                            <div class="text">{!! $sec->text('b12.text10') !!}</div>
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
            <h3 class="m-01 text-light">{!! $sec->text('b13.text1') !!}</h3>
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
                        {!! $sec->text('b13.text2') !!}
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="mtb-1">
                        <button class="accordion-button">
                            {!! $sec->text('b13.text3') !!}
                            <i class="fas fa-caret-right icon"></i>
                        </button>
                    </h2>
                    <div class="accordion-body">
                        {!! $sec->text('b13.text4') !!}
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="mtb-1">
                        <button class="accordion-button">
                              {!! $sec->text('b13.text5') !!}
                            <i class="fas fa-caret-right icon"></i>
                        </button>
                    </h2>
                    <div class="accordion-body">
                        {!! $sec->text('b13.text6') !!}
                    </div>
                </div>
				<div class="accordion-item">
                    <h2 class="mtb-1">
                        <button class="accordion-button">
                              {!! $sec->text('b13.text7') !!}
                            <i class="fas fa-caret-right icon"></i>
                        </button>
                    </h2>
                    <div class="accordion-body">
                         {!! $sec->text('b13.text8') !!}
                    </div>
                </div>
				<div class="accordion-item">
                    <h2 class="mtb-1">
                        <button class="accordion-button">
                              {!! $sec->text('b13.text9') !!} 
                            <i class="fas fa-caret-right icon"></i>
                        </button>
                    </h2>
                    <div class="accordion-body">
                        {!! $sec->text('b13.text10') !!}
                    </div>
                </div>
            </div>
            <div class="col-md-8 neighborbg">
                <img class="" src="{!! $sec->url('b13.img1') !!}" alt="{!! $sec->attr('b13.img1-alt') !!}">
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
