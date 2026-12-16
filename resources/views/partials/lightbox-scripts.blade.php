@verbatim
    <script>
        window.addEventListener('scroll', function() {
    const images = document.querySelectorAll(".gallery-images .imagezoom");
    images.forEach(image => {
        let value = window.pageYOffset / image.offsetTop + 0;
        value = Math.max(value, 0);
        image.style.transform = `scale(${value})`;
    });
});

window.addEventListener('load', function() {
    [...document.querySelectorAll('.floor-plan img')].forEach(e => {
        e.style.cursor = "zoom-in";
        e.addEventListener('click', handleCreateLightbox);
    });

    function handleCreateLightbox(event) {
        event.preventDefault();

        const linkImage = event.target.getAttribute('src');
        const code = `<div class="main-light-box">
                        <div class="lightbox"> 
                            <img src="${linkImage}" alt="" class="lightbox-image"/>
                            <div class="lightbox-content">
                                <div class="zoom-controls">
									<i class="fullscreen-btn fa fa-expand" aria-hidden="true"></i>
                                    <i class="zoom-in-btn fa fa-search-plus fa-xs" aria-hidden="true"></i>
                                    <i class="zoom-out-btn fa fa-search-minus" aria-hidden="true"></i>
                                    <i class="share-btn fa fa-share-alt" aria-hidden="true"></i>
                                    <i class="lightbox-close fa-solid fa-x"></i>
                                </div>
                                <div class="share-options" style="display: none;">
                                    <a href="https://www.facebook.com/sharer/sharer.php?u=${linkImage}" target="_blank" class="share-facebook">
										<i class="fab fa-facebook fb-color"></i>Facebook
									</a>
                                    <a href="https://twitter.com/intent/tweet?url=${linkImage}" target="_blank" class="share-twitter">
										<i class="fab fa-twitter twt-color"></i>Twitter
									</a>
                                    <a href="https://pinterest.com/pin/create/button/?url=${linkImage}" target="_blank" class="share-pinterest">
										<i class="fab fa-pinterest pint-color"></i>Pinterest
									</a>
                                    <a href="${linkImage}" download class="download-image">
										<i class="fa fa-download dld-color" aria-hidden="true"></i>Download image
									</a>
                                </div>
                            </div>
                        </div>
                    </div>`;
        document.body.insertAdjacentHTML('beforeend', code);

        const lightbox = document.querySelector('.main-light-box');
        const zoomInBtn = lightbox.querySelector('.zoom-in-btn');
        const zoomOutBtn = lightbox.querySelector('.zoom-out-btn');
        const lightboxImage = lightbox.querySelector('.lightbox-image');
        const fullscreenBtn = lightbox.querySelector('.fullscreen-btn');
        const shareBtn = lightbox.querySelector('.share-btn');
        const shareOptions = lightbox.querySelector('.share-options');

        zoomInBtn.addEventListener('click', (event) => {
            event.preventDefault();
            zoom(lightboxImage, 1.3);
            toggleZoomButtons(lightboxImage);
        });

        zoomOutBtn.addEventListener('click', (event) => {
            event.preventDefault();
            zoom(lightboxImage, 0.5);
            toggleZoomButtons(lightboxImage);
        });

        fullscreenBtn.addEventListener('click', () => {
            if (!document.fullscreenElement) {
                lightbox.requestFullscreen().catch(err => {
                    alert(`Error attempting to enable full-screen mode: ${err.message} (${err.name})`);
                });
            } else {
                document.exitFullscreen();
            }
        });

        shareBtn.addEventListener('click', () => {
            shareOptions.style.display = shareOptions.style.display === 'none' ? 'block' : 'none';
        });

        document.querySelector('.lightbox-close').addEventListener('click', () => {
            document.body.removeChild(lightbox);
        });

        toggleZoomButtons(lightboxImage);
    }

    function zoom(element, scale) {
        const currentScale = parseFloat(element.style.transform.replace('scale(', '').replace(')', '')) || 1;
        const newScale = currentScale * scale;
        element.style.transform = `scale(${newScale})`;
    }

    function toggleZoomButtons(element) {
        const currentScale = parseFloat(element.style.transform.replace('scale(', '').replace(')', '')) || 1;
        const zoomInBtn = document.querySelector('.zoom-in-btn');
        const zoomOutBtn = document.querySelector('.zoom-out-btn');

        if (currentScale >= 1.3) {
            zoomInBtn.style.display = 'none';
            zoomOutBtn.style.display = 'block';
        } else {
            zoomInBtn.style.display = 'block';
            zoomOutBtn.style.display = 'none';
        }
    }
});
</script>

<script>

        // it-park gallery zoomin img script in light box

        window.addEventListener('load', function() {
            const images = document.querySelectorAll('.overlay');

            images.forEach(image => {
                image.style.cursor = "zoom-in";
                image.addEventListener('click', handleCreateLightbox);
            });

            function handleCreateLightbox(event) {
                event.preventDefault();

                const parentItem = event.target.closest('.item');
                const imageElement = parentItem.querySelector('img');
                const linkImage = imageElement.getAttribute('src');
                const code = `<div class="main-light-box">
                            <div class="lightbox"> 
                                <img src="${linkImage}" alt="" class="lightbox-image"/>
                                <div class="lightbox-content">
                                                   <div class="zoom-controls">
									<i class="fullscreen-btn fa fa-expand" aria-hidden="true"></i>
                                    <i class="zoom-in-btn fa fa-search-plus fa-xs" aria-hidden="true"></i>
                                    <i class="zoom-out-btn fa fa-search-minus" aria-hidden="true"></i>
                                    <i class="share-btn fa fa-share-alt" aria-hidden="true"></i>
                                    <i class="lightbox-close fa-solid fa-x"></i>
                                </div>
                                <div class="share-options" style="display: none;">
                                    <a href="https://www.facebook.com/sharer/sharer.php?u=${linkImage}" target="_blank" class="share-facebook">
										<i class="fab fa-facebook fb-color"></i>Facebook
									</a>
                                    <a href="https://twitter.com/intent/tweet?url=${linkImage}" target="_blank" class="share-twitter">
										<i class="fab fa-twitter twt-color"></i>Twitter
									</a>
                                    <a href="https://pinterest.com/pin/create/button/?url=${linkImage}" target="_blank" class="share-pinterest">
										<i class="fab fa-pinterest pint-color"></i>Pinterest
									</a>
                                    <a href="${linkImage}" download class="download-image">
										<i class="fa fa-download dld-color" aria-hidden="true"></i>Download image
									</a>
                                </div>
                            </div>
                                    </div>
                            </div>
                        </div>`;
                  document.body.insertAdjacentHTML('beforeend', code);

        const lightbox = document.querySelector('.main-light-box');
        const zoomInBtn = lightbox.querySelector('.zoom-in-btn');
        const zoomOutBtn = lightbox.querySelector('.zoom-out-btn');
        const lightboxImage = lightbox.querySelector('.lightbox-image');
        const fullscreenBtn = lightbox.querySelector('.fullscreen-btn');
        const shareBtn = lightbox.querySelector('.share-btn');
        const shareOptions = lightbox.querySelector('.share-options');

        zoomInBtn.addEventListener('click', (event) => {
            event.preventDefault();
            zoom(lightboxImage, 1.3);
            toggleZoomButtons(lightboxImage);
        });

        zoomOutBtn.addEventListener('click', (event) => {
            event.preventDefault();
            zoom(lightboxImage, 0.5);
            toggleZoomButtons(lightboxImage);
        });

        fullscreenBtn.addEventListener('click', () => {
            if (!document.fullscreenElement) {
                lightbox.requestFullscreen().catch(err => {
                    alert(`Error attempting to enable full-screen mode: ${err.message} (${err.name})`);
                });
            } else {
                document.exitFullscreen();
            }
        });

        shareBtn.addEventListener('click', () => {
            shareOptions.style.display = shareOptions.style.display === 'none' ? 'block' : 'none';
        });

        document.querySelector('.lightbox-close').addEventListener('click', () => {
            document.body.removeChild(lightbox);
        });

        toggleZoomButtons(lightboxImage);
    }

    function zoom(element, scale) {
        const currentScale = parseFloat(element.style.transform.replace('scale(', '').replace(')', '')) || 1;
        const newScale = currentScale * scale;
        element.style.transform = `scale(${newScale})`;
    }

    function toggleZoomButtons(element) {
        const currentScale = parseFloat(element.style.transform.replace('scale(', '').replace(')', '')) || 1;
        const zoomInBtn = document.querySelector('.zoom-in-btn');
        const zoomOutBtn = document.querySelector('.zoom-out-btn');

        if (currentScale >= 1.3) {
            zoomInBtn.style.display = 'none';
            zoomOutBtn.style.display = 'block';
        } else {
            zoomInBtn.style.display = 'block';
            zoomOutBtn.style.display = 'none';
        }
    }
});
    </script>
@endverbatim
