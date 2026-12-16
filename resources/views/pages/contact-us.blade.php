@extends('layouts.app')

@section('content')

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

<div class="container">
    <div class="row">
        <div class="last-contact-us">
            <div class="col-lg-4 col-md-4 col-sm-12 contact-us">
                <div class="phone">
                    <div>
                        <i aria-hidden="true" class="fas fa-phone-alt"></i>
                    </div>
                    <div class="phone-number">
                        <div>
                            <strong>Phone 1:</strong>
                        </div>
                        <div class="list-unstyled">
                            <a href="tel:{{ config('site.contact.phone_primary_tel') }}">{{ config('site.contact.phone_primary') }}</a>
                            <br>
                        </div>

                        <div>
                            <strong>Phone 2:</strong>
                            <div class="list-unstyled">
                            <a href="tel:{{ config('site.contact.phone_secondary_tel') }}">  {{ config('site.contact.phone_secondary') }}</a>
                        </div>
                        </div>
                    </div>
                </div>



                <div class="email">
                    <div>
                        <i aria-hidden="true" class="far fa-envelope"></i>
                    </div>
                    <div class="email-contact">
                        <div>
                            <strong>Email:</strong>
                        </div>
                        <div class="list-unstyled">
                            <p>
                                <a href="mailto:{{ config('site.contact.email') }}">{{ config('site.contact.email') }}
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-4 col-sm-12 contact-us middle">
                <div>
                    <i aria-hidden="true" class="fas fa-map-marker-alt"></i>
                </div>

                <div>
                    <h5>OFFICES IN PAKISTAN</h5>
                </div>
                <div>
                    <div class="main-address">
                        <strong>HEAD OFFICE:</strong>
                        <img style="margin-top: 5px" src="{{ $themeUri }}/assets/images/pk (1).png" alt="pk" />
                    </div>
                    <div class="adress">
                        <a href="https://www.google.com/maps/place/OZ+Developers+pvt+ltd/@31.3700336,74.1864944,17z/data=!3m1!4b1!4m6!3m5!1s0x3918ffd8ed11f1eb:0x9727bc06adf35c07!8m2!3d31.3700336!4d74.1864944!16s%2Fg%2F11q9hpwh_3?entry=ttu" target="_blank" rel="noopener">Bahria Sky, 3-G2, Bahria Orchard Phase 4, Lahore</a>
                    </div>
                </div>
                <div class="main-address">
                    <strong>Lahore Sky SITE OFFICE:</strong>
                    <img style="margin-top: 5px" src="{{ $themeUri }}/assets/images/pk (1).png" alt="pk" />
                </div>
                <div class="adress">
                    <a href="#">27 Ferozpur Rd, Lahore, 54600</a>
                </div>
                <div class="main-address">
                    <strong>FEROZPUR ROAD OFFICE:</strong>
                    <img style="margin-top: 5px" src="{{ $themeUri }}/assets/images/pk (1).png" alt="pk" />
                </div>
                <div class="adress">
                    <a href="#">Main Ferozpur Road, Opposite Balqis sarwar Hospital, Lahore</a>
                </div>
            </div>

            <div class="col-lg-4 col-md-4 col-sm-12 contact-us">
                <div>
                    <i aria-hidden="true" class="fas fa-map-marker-alt"></i>
                </div>
                <div>
                    <h5>OVERSEAS OFFICES</h5>
                </div>
<!--                 <div class="main-address">
                    <strong>AUSTRALIA OFFICE:</strong>
                    <img style="margin-top: 5px" src="{{ $themeUri }}/assets/images/au (1).png" alt="au" />
                </div>
                <div class="adress">
                    <a href="#">463 Hume Hwy Yagoona, Nsw 2199 Sydney, Australia</a>
                </div>
                <div class="main-address">
                    <strong>NEW ZEALAND OFFICE:</strong>
                    <img style="margin-top: 5px" src="{{ $themeUri }}/assets/images/au (1).png" alt="nz" />
                </div>
                <div class="adress">
                    <a href="#">741F Te Atatu, Penilsula 0610
                        Auckland, New Zealand</a>
                </div> -->
                <div class="main-address">
                    <strong>UAE OFFICE:</strong>
                    <img style="margin-top: 5px" src="{{ $themeUri }}/assets/images/ae (1).png" alt="ae" />
                </div>
                <div class="adress">
                    <a href="#">office no 2304, Al Moosa tower 2, Sheikh Zayed Road,Trade Centre 1, Dubai</a>
                </div>
<!--                 <div class="main-address">
                    <strong>KUWAIT OFFICE:</strong>
                    <img style="margin-top: 5px" src="{{ $themeUri }}/assets/images/kw (1).png" alt="kw" />
                </div>
                <div class="adress">
                    <a href="#">Sharq, Al-Shuhada St Sawaber, 93 St, Al Sadeeq Tower, Mezzanine Floor, Kuwait City, Kuwait</a>
                </div>
                <div class="main-address">
                    <strong>USA & CANADA OFFICES:</strong>
                    <img style="margin-top: 5px" src="{{ $themeUri }}/assets/images/us (1).png" alt="usa" />
                </div>
                <div class="adress">
                    <a href="#">Coming Soon</a>
                </div> -->
            </div>
        </div>
    </div>
</div>
</div>
<div class="container p-3">
	<iframe src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d1703.3040700249658!2d74.187009!3d31.369791000000003!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3918ffd8ed11f1eb%3A0x9727bc06adf35c07!2sOZ%20Developers%20pvt%20ltd%20(Head%20Office)!5e0!3m2!1sen!2sus!4v1716376445354!5m2!1sen!2sus" width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
</div>
@endsection
