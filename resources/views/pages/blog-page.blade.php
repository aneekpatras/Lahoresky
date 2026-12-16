@extends('layouts.app')

@section('content')

<section class="main-live blogbg">
    <div class="container">
        <h1 class="blog-banner-title">
            BLOGS
        </h1>
		    </div>
</section>

<!-- LATEST BLOGS -->
<div class="container pt-5">
    <div class="col-lg-12 px-3 col-md-12 padding-blog ">
        <div class="row">
            <div class="col-12 col-lg-9">
                <div class="row">

                    

                    @if ($posts->isNotEmpty())
                        @foreach ($posts as $post)
                            <div class="col-12 col-lg-6 pt-4 pb-4">
                                <div class="card">
                                    <div class="blog-card">
                                        <a href="{{ $post->url }}">{!! $post->thumbnail !!}</a>
                                        <div class="blog-date">
                                            <p class="text-secondary date-size">{{ $post->date_card }}</p>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <h2 class="card-title-custom pt-3">
                                            <a href="{{ $post->url }}">
                                                {!! $post->title !!}
                                            </a>
                                        </h2>
                                        <p>{!! $post->excerpt_html !!}</p>
                                        <div class="row d-flex items-justified-space-between mt-4">
                                            <div class="text-end col-3">
                                                <a href="{{ $post->url }}">
                                                    <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" x="0px" y="0px" width="74px" height="40px" viewBox="0 0 74 40" enable-background="new 0 0 74 40" xml:space="preserve">
                                                        <g>
                                                            <circle opacity="0.5" fill="none" stroke="#C28562" cx="71%" cy="50%" r="24%" style=""></circle>
                                                            <circle fill="none" stroke="#C28562" cx="71%" cy="50%" r="24%">
                                                            </circle>
                                                        </g>
                                                        <polygon fill="#C28562" points="49.525,14.265 48.898,15.044 54.481,19.541 6.444,19.541 6.444,20.541 54.464,20.541 48.901,24.954 49.522,25.737 56.7,20.044 ">
                                                        </polygon>
                                                    </svg>
                                                </a>
                                            </div>
                                            <div class="sbuttons col-9">
    <a href="https://www.pinterest.com/pin/create/button/?url={{ urlencode($post->url) }}&description={{ urlencode($post->title) }}&media={{ urlencode($post->thumbnail_url) }}" target="_blank" class="sbutton whatsapp"><i class="fab fa-pinterest-p"></i></a>

    <a href="https://www.linkedin.com/uas/login?session_redirect={{ urlencode('https://www.linkedin.com/shareArticle?mini=true&url='.$post->url.'&title='.$post->title) }}" target="_blank" class="sbutton fb"><i class="fab fa-linkedin"></i></a>

    <a href="https://www.facebook.com/login.php?skip_api_login=1&api_key={{ config('site.share.facebook_app_id') }}&signed_next=1&next={{ urlencode('https://www.facebook.com/sharer.php?u='.$post->url) }}" target="_blank" class="sbutton pinteres"><i class="fab fa-facebook"></i></a>

    <a target="_blank" class="sbutton mainsbutton" tooltip="Share"><i class="fas fa-share-alt"></i></a>
</div>

                                        </div>
                                    </div>
                                </div>
                            </div>

                        @endforeach
                        

                        <!-- Pagination -->
                        <div class="col-12 pagination">
                            {!! $pagination !!}
                        </div>
                        <!-- /Pagination -->

                    @else
                        <p></p>
                    @endif
                </div>
            </div>



            <!-- CATEGORIES -->
            <div class="col-12 col-lg-3 padding-cat">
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
<!-- 
                <div class="blogcategories">
                    <h3>Categories</h3>
                    <ul>
                        {!! $categoryListHtml !!}
                    </ul>
                </div> -->

                <div class="latest-posts-blog">
                    <h3>LATEST POSTS</h3>
                    @foreach ($sidebarPosts as $lp)
<div class="latest-post-blog">@if ($lp->thumbnail_small !== '')<a href="{{ $lp->url }}" class="thumbnail-wrapper"><div class="post-thumbnail-blog">{!! $lp->thumbnail_small !!}</div></a>@endif<div class="post-details"><a href="{{ $lp->url }}" class="post-title-blog">{!! $lp->title !!}</a><span class="post-date-blog">{{ $lp->date_display }}</span></div></div>
@endforeach
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
