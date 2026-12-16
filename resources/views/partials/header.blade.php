

    @include('partials.tracking.gtm-noscript')

    <header class="header">
        <div class="container-fluid desktop-header">
            <div class="row">
                <div class="col-md-12 left-right-side">
                    <div class="row">
                        <div class="col-md-4 left-side">
                            {!! $menus['left-side'] !!}
                        </div>
                        <div class="col-md-1 logo">
                            <div>
                                {!! $customLogo !!}
                            </div>
                        </div>
                        <div class="col-md-5 right-side">
                            {!! $menus['right-side'] !!}
                    </div>
						<div class="col-md-2 schedule-visit">
								<div class="schedule-btn p-3">
                    <button id="schedule">
                        Schedule a visit
                    </button>
                </div>
						</div>	
                        </div>
                </div>
            </div>

        </div>


        <div class="container-fluid mobile-header">
            <div class="mobile-header-menu">
                <div class="close-image-btn">
                    <button class="close-btn" style="display: none;"><svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" width="27px" height="27px" viewBox="0 0 27 27" enable-background="new 0 0 27 27" xml:space="preserve">
                            <line fill="none" stroke="#FFFFFF" stroke-miterlimit="10" x1="4.719" y1="5.005" x2="22.785" y2="21.989"></line>
                            <line fill="none" stroke="#FFFFFF" stroke-miterlimit="10" x1="4.719" y1="5.005" x2="22.785" y2="21.989"></line>
                            <line fill="none" stroke="#FFFFFF" stroke-miterlimit="10" x1="22.785" y1="5.005" x2="4.719" y2="21.989"></line>
                            <line fill="none" stroke="#FFFFFF" stroke-miterlimit="10" x1="22.785" y1="5.005" x2="4.719" y2="21.989"></line>
                        </svg></button>
                    <div class="toggle-img">
                        <svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" width="64.584px" height="21.75px" viewBox="0 0 64.584 21.75" enable-background="new 0 0 64.584 21.75" xml:space="preserve">
                            <rect x="8.453" y="6.731" fill="#000000" width="50" height="1"></rect>
                            <rect x="8.453" y="14.73" fill="#000000" width="50" height="1"></rect>
                        </svg>
                    </div>
                </div>
                <div class="logo-mobile">
                    {!! $customLogo !!}
					
                </div>
            </div>
            {!! $menus['mobile-menu'] !!}
        </div>
		

        <script>
            jQuery(document).ready(function($) {
                // Function to toggle submenus
                $('.custom-menu-class li').click(function() {
                    $(this).children('.sub-menu').toggle();
                });
            });
        </script>
    </header>