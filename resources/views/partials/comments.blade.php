{{-- GeneratePress comments.php: approved comments (CommentList, '' when none), then comment_form() when open. Posts to CommentController (moderated). --}}
<div id="comments">
@if (session('comment_pending'))
	<p class="comment-awaiting-moderation">Your comment is awaiting moderation.</p>
@endif
@if ($commentListHtml !== '')
{!! $commentListHtml !!}@endif
@if ($commentsOpen)

		<div id="respond" class="comment-respond">
		<h3 id="reply-title" class="comment-reply-title">{!! $replyTo ? 'Leave a Reply to <a href="#comment-'.$replyTo->id.'">'.e($replyTo->author_name).'</a>' : 'Leave a Comment' !!} <small><a rel="nofollow" id="cancel-comment-reply-link" href="{{ $commentPath }}#respond"{!! $replyTo ? '' : ' style="display:none;"' !!}>Cancel reply</a></small></h3><form action="{{ wp_url('/wp-comments-post.php') }}" method="post" id="commentform" class="comment-form"><p class="comment-notes"><span>Your email address will not be published.</span><span>Required fields are marked </span></p><textarea id="comment" name="comment" cols="4" rows="3" aria-required="true" placeholder="Your Comment *"></textarea><label for="author" class="screen-reader-text">Name</label><input placeholder="Name *" id="author" name="author" type="text" value="" size="30" required />
<label for="email" class="screen-reader-text">Email</label><input placeholder="Email *" id="email" name="email" type="email" value="" size="30" required />
<label for="url" class="screen-reader-text">Website</label><input placeholder="Website" id="url" name="url" type="url" value="" size="30" />
<p class="comment-form-cookies-consent"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes" /> <label for="wp-comment-cookies-consent">Save my name, email, and website in this browser for the next time I comment.</label></p>
<p class="form-submit"><input name="submit" type="submit" id="submit" class="submit" value="Post Comment" /> <input type='hidden' name='comment_post_ID' value='{{ $commentPostId }}' id='comment_post_ID' />
<input type='hidden' name='comment_parent' id='comment_parent' value='{{ $replyTo->id ?? 0 }}' />{!! \App\Support\Site\CommentGuard::HONEYPOT_HTML !!}
</p></form>	</div><!-- #respond -->
@endif
	
</div><!-- #comments -->
