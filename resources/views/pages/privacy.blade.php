@extends('layouts.app')

@section('content')
<section class="main-banner blog-us-main">
    <div class="container">
        <h2>{!! $pageHeading !!}</h2>
            </div>
</section>
<main id="primary" class="site-main">
    <div class="container">
                    <div class="inside-article read-more-title">
                <div class="entry-content read-more-content" itemprop="text">
                    
<p><strong>{!! $sec->text('b02.text1') !!}</strong></p>



<p>{!! $sec->text('b02.text2') !!}</p>



<p><strong>{!! $sec->text('b02.text3') !!}</strong></p>



<p>{!! $sec->text('b02.text4') !!}</p>



<p><strong>{!! $sec->text('b02.text5') !!}</strong></p>



<p>{!! $sec->text('b02.text6') !!}</p>



<p><strong>{!! $sec->text('b02.text7') !!}</strong></p>



<p>{!! $sec->text('b02.text8') !!}</p>



<ul class="wp-block-list">
<li>{!! $sec->text('b02.text9') !!}</li>



<li>{!! $sec->text('b02.text10') !!}</li>



<li>{!! $sec->text('b02.text11') !!}</li>
</ul>



<p><strong>{!! $sec->text('b02.text12') !!}</strong></p>



<p>{!! $sec->text('b02.text13') !!}</p>



<p><strong>{!! $sec->text('b02.text14') !!}</strong></p>



<p>{!! $sec->text('b02.text15') !!}</p>



<p><strong>{!! $sec->text('b02.text16') !!}</strong></p>



<p>{!! $sec->text('b02.text17') !!}</p>



<p><strong>{!! $sec->text('b02.text18') !!}</strong></p>



<p>{!! $sec->text('b02.text19') !!}</p>



<p><strong>{!! $sec->text('b02.text20') !!}</strong></p>



<p>For any questions, queries, or information regarding this Privacy Policy/Practices, please contact us at {{ config('site.contact.privacy_email') }}.</p>



<p>{!! $sec->text('b02.text21') !!}</p>



<p></p>
                </div>
            </div>
            </div><!-- .container -->
</main>

@endsection
