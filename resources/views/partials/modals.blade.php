    <div id="myModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>REGISTER YOUR INTEREST</h2>
            <form id="myForm" method="post">
                <label>
                    <b>Full Name</b>
                    <input size="40" type="text" name="name" aria-required="true">
                </label>
                <label>
                    <b>Your email</b>
                    <input size="40" type="email" name="email" aria-required="true">
                </label>
                <label>
                    <b>Phone</b>
                    <input size="40" type="text" name="phone">
                </label>
                <label>
                    <b>Your message</b>
                    <textarea cols="40" rows="2" placeholder="Hello, I am interested in Lahore Sky" name="message" aria-required="true"></textarea>
                </label>
				<div class="g-recaptcha" data-sitekey="{{ config('site.recaptcha.site_key') }}" style="margin-bottom:10px"></div>

                <div class="d-flex">
                    <div class="line-btn">
                        <button class="custom-btn" type="submit">Submit</button>
                    </div>
                    <div id="loadingSpinner" class="prl-2" style="display:none;">
                        <i class="fas fa-spinner fa-spin"></i>
                    </div>
                </div>
            </form>
        </div>
    </div>

<div id="modal-visit" class="modal">
        <div class="modal-content">
            <span class="closebtn">&times;</span>
            <h2>SCHEDULE A VISIT</h2>
            <div class="row">
                <form id="schedule-form" method="post" data-aos="fade-up" class="aos-init aos-animate">
                    <div class="schedule-form">
                        <div class="row">
                            <div class="col-md-6 col-sm-12 pb-4">
                                <input type="text" class="form-control" id="inputName" placeholder="Your Name" name="name">
                                <div class="invalid-feedback" style="display: none; color: #dc3232;">
                                    Name field is required.
                                </div>
                            </div>
                            <div class="col-md-6 col-sm-12 pb-4">
								<input type="text" class="form-control" id="inputEmail" placeholder="Your Email" name="email">
								<div class="invalid-feedback" style="display: none; color: #dc3232;">
									Email field is required.
								</div>
							</div>
                            <div class="col-md-6 col-sm-12 pb-4">
                                <input type="date" class="form-control" id="inputDate" placeholder="Select a Date">
                                <div class="invalid-feedback" style="display: none; color: #dc3232;">
                                    Date field is required.
                                </div>
                            </div>
                            <div class="col-md-6 col-sm-12 pb-4">
                                <input type="tel" class="form-control" id="inputPhone" placeholder="" name="phone">
                                <div class="invalid-feedback" style="display: none; color: #dc3232;">
                                   Phone number is invalid.
                                </div>
                            </div>
                            <div class="col-md-12 col-sm-12 pb-4">
                                <textarea cols="20" rows="5" class="form-control textarea-footer" aria-invalid="false" placeholder="Your Message" name="message"></textarea>
                            </div>

                            <div class="reponse bg-success"></div>

                            <div class="col-md-12 col-sm-12 pb-4">
								<div class="schedule-btn">
									<button id="submit" type="submit" class="submit spin">
										Submit
									</button>
									<div id="message-container" style="display:none;"></div>
									<img class="fa-spinner" src="https://ozdevelopers.com/wp-content/uploads/2024/07/spinner.gif" alt="spinner" style="display:none">
								</div>
							</div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

<!-- inventry modal -->
 <div  id="modal-property" class="modal" >
        <div class="modal-content">
            <span id="close-btn" class="closebtn">&times;</span>
            <h2>REGISTER YOUR INTEREST</h2>
            <form id="custom-footer-form-property" method="post">
				<div class="contact-form">
					<div class="row">
						<div class="col-md-6 col-sm-12">
							<label>
								<b>Full Name</b>
								<input type="text" id="inputName" placeholder="Your Name" name="name">
							</label>
							<div class="invalid-feedback" style="display: none; color: #dc3232;">
                                    Name field is required.
                            </div>
						</div>
						<div class="col-md-6 col-sm-12">
							<label>
								<b>Email</b>
								<input type="text" id="inputEmail" placeholder="Your Email" name="email">
							</label>
							<div class="invalid-feedback" style="display: none; color: #dc3232;">
                                    Email field is required.
                            </div>
						</div>
						<div class="col-md-6 col-sm-12">
							<label>
								<b>Phone</b>
								<input type="number" placeholder="Your Phone" name="phone">
							</label>
							<div class="invalid-feedback" style="display: none; color: #dc3232;">
									Phone number field is required.
							</div>
						</div>
						<div class="col-md-6 col-sm-12">
							<label>
								<b>Bedrooms</b>
								<input type="text"  id="modalBedrooms" placeholder="" name="bedrooms" readonly>
							</label>
						</div>
						<div class="col-md-6 col-sm-12">
							<label>
								<b>Project</b>
								<input type="text" class="form-control" id="modalProject" placeholder="" name="project" readonly>
							</label>
						</div>
						<div class="col-md-6 col-sm-12">
							<label>
								<b>Your Budget</b>
								<input type="text" placeholder="Your Budget" name="budget">
							</label>
						</div>
						<div class="col-md-6 col-sm-12">
							<label>
								<b>Call Time</b>
                            	<input type="text" placeholder="Call Time" name="calltime">
							</label>
						</div>
<!-- 				<div class="g-recaptcha" data-sitekey="{{ config('site.recaptcha.site_key') }}" style="margin-bottom:10px"></div> -->

                <div class="d-flex">
                    <div class="line-btn">
                        <button id="submit" type="submit" class="submit spin">
                                    Submit
                                </button>
                    </div>
                    <div id="loadingSpinner" class="prl-2" style="display:none;">
                        <i class="fas fa-spinner fa-spin"></i>
                    </div>
                </div>
						</div>
					</div>
            </form>
        </div>
    </div>
