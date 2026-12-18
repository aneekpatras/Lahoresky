@extends('layouts.app')

@if ($blockVariationCss !== '')
@push('block_supports')
			<style id="block-style-variation-styles-inline-css">
{!! $blockVariationCss !!}
/*# sourceURL=block-style-variation-styles-inline-css */
</style>
@endpush
@endif
@if ($blockSupportCss !== '')
@push('block_supports')
{!! $blockVariationCss === '' ? "			" : '' !!}<style id="core-block-supports-inline-css">
{!! $blockSupportCss !!}
/*# sourceURL=core-block-supports-inline-css */
</style>
@endpush
@endif

@section('content')
<div class="container blog-post">
    <div class="blog-post-thumbnail">
        {!! $single->thumbnail !!}
    </div>
    <div class="blog-post-full-content row">
        <div class="col-12 col-lg-9 blog-post-padding">
            <div class="blog-single-title">
                <h1>
                    <strong>
                        {!! $single->title !!}
                    </strong>
                </h1>
            </div>

            <div class="blog-post-content">
                
                <div class="post-content">
                    {!! $contentHtml !!}
                </div>
            </div>
            <div class="row">
                <div class="col-12 col-md-8 col-lg-8">
                    <div class="blogtags">
                        <ul>
                            {!! $tagsHtml !!}
                        </ul>
                    </div>
                </div>

                <div class="col-12 col-md-4 col-lg-4">
                    <div class="ssbuttons">
                        <a href="https://www.pinterest.com/pin/create/button/?url=https%3A%2F%2Flahoresky.com.pk%2Fapartments-in-lahore%2F&description=Apartments+in+Lahore&media=https%3A%2F%2Flahoresky.com.pk%2Fwp-content%2Fuploads%2F2024%2F04%2FApartments-in-Lahore-1-1.webp" target="_blank" class="ssbutton"><i class="fab fa-pinterest-p"></i></a>

                        <a href="https://www.linkedin.com/uas/login?session_redirect=https%3A%2F%2Fwww.linkedin.com%2FshareArticle%3Fmini%3Dtrue%26url%3Dhttps%253A%252F%252Flahoresky.com.pk%252Fapartments-in-lahore%252F%26title%3DApartments%2Bin%2BLahore" target="_blank" class="ssbutton fb"><i class="fab fa-linkedin"></i></a>

                        <a href="https://twitter.com/intent/tweet?text=In+Lahore%2C+it+is+not+just+the+residential+properties+that+are+gaining+the+hype+in+the+real++via+%40QodeInteractivehttps://lahoresky.com.pk/invest-in-commercial-property/" target="_blank" class="ssbutton twitt"><i class="fab fa-twitter"></i></a>

                        <a href="https://www.facebook.com/login.php?skip_api_login=1&api_key={{ config('site.share.facebook_app_id') }}&signed_next=1&next=https%3A%2F%2Fwww.facebook.com%2Fsharer.php%3Fu%3Dhttps%253A%252F%252Flahoresky.com.pk%252Finvest-in-commercial-property%252F&cancel_url=https%3A%2F%2Fwww.facebook.com%2Fdialog%2Fclose_window%2F%3Fapp_id%3D966242223397117%26connect%3D0%23_%3D_&display=popup&locale=en_GB" target="_blank" class="ssbutton pinteres"><i class="fab fa-facebook"></i></a>
                    </div>
                </div>


                <!-- NEXT PREV POST -->

                <div class="d-flex justify-content-between navigation-thumbnails">

                    @if ($prev)
                        <div class="thumbnail-post previous-post">
                            <a href="{{ $prev->url }}">
                                <div class="custom-thumbnail">{!! $prev->thumb !!}</div>
                            </a>
                            <a class="post-prev-button" href="{{ $prev->url }}">Prev
                                Post</a>
                        </div>
                    @endif
@if ($next)
                        <div class="thumbnail-post next-post">
                            <a class="post-next-button" href="{{ $next->url }}">Next
                                Post</a>
                            <a href="{{ $next->url }}">
                                <div class="custom-thumbnail">{!! $next->thumb !!}</div>
                            </a>
                        </div>
                    @endif
                </div>

                <!-- COMMENT FORM -->
                @if ($commentsOpen || $commentListHtml !== '')
@include('partials.comments')
@endif
            </div>
        </div>

        <div class="col-12 col-lg-3 blog-post-padding">
            <form role="search" method="get" class="search-form" action="{{ wp_url('/') }}">
                <input type="search" class="search-field" placeholder="Search" value="{{ request('s', '') }}" name="s" />
                <button type="submit" class="search-submit">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 34 34" width="30px" height="30px">
                        <path d="M26.323,25.885l-3.286-3.554c1.42-1.644,2.285-3.779,2.285-6.118c0-5.171-4.207-9.377-9.378-9.377
                            c-5.17,0-9.377,4.207-9.377,9.377c0,5.171,4.207,9.378,9.377,9.378c2.473,0,4.719-0.97,6.396-2.539l3.248,3.512L26.323,25.885z
                            M15.944,24.592c-4.619,0-8.377-3.759-8.377-8.378c0-4.619,3.758-8.377,8.377-8.377s8.378,3.758,8.378,8.377
                            C24.322,20.833,20.563,24.592,15.944,24.592z"></path>
                    </svg>
                </button>
            </form>

            <div class="blogcategories">
                <h3>Categories</h3>
                <ul>
                    {!! $categoryListHtml !!}
                </ul>
            </div>

            <div class="latest-posts-blog">
                <h3>LATEST POSTS</h3>
                {!! $latestPerCategoryHtml !!}
            </div>

        </div>
    </div>
</div>
@endsection
