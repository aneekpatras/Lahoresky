@extends('layouts.app')

@section('content')

<main id="primary" class="site-main">
    <div class="container">
        
            <div class="inside-article read-more-title">
                <header class="entry-header-title">
                    <h1 class="entry-title" itemprop="headline">{!! $pageHeading !!}</h1>
                </header>

                <div class="entry-content read-more-content" itemprop="text">
                    {!! $contentHtml !!}
                </div>
            </div>
        
    </div><!-- .container -->
</main><!-- #main -->

@endsection
