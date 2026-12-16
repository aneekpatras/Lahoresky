@extends('layouts.app')

@section('content')
<section class="breadbg p-5">
	<div class="container">
			</div>
</section>
<div class="container">
	<div class="entry-content read-more-content" itemprop="text">
		<b><h1 class="text-center mtb-1">Our Location</h1></b>
		<div class="mtb-1">
		<iframe
			src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d13631.134069743495!2d74.3805165!3d31.3373512!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3919a959069ccbfd%3A0x9a440d3da0804ea7!2sLahore%20Sky%20Mall!5e0!3m2!1sen!2s!4v1725024224430!5m2!1sen!2s"
			width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"
			referrerpolicy="no-referrer-when-downgrade"></iframe>
		<p></p>
		</div>
	</div>
</div>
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
@endsection
