<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Property;
use App\Support\Site\CommentGuard;
use App\Support\Site\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;

/**
 * POST /wp-comments-post.php (the form's action is unchanged). Follows wp_handle_comment_submission():
 * comments must be open, name + email + text required (require_name_email), same length limits, duplicate and
 * 15-second flood checks, plus a honeypot field and a minimum time (CommentGuard). Every new comment is stored as "pending" (moderation), never published directly.
 */
class CommentController extends Controller
{
    public function store(Request $request, SiteContent $site): RedirectResponse|Response
    {
        // replaces the CSRF token for this plain HTML form: a browser always sends Origin or Referer on a form POST
        $source = $request->headers->get('origin') ?: $request->headers->get('referer');
        abort_unless($source && parse_url($source, PHP_URL_HOST) === $request->getHost(), 403);

        $wpId = (int) $request->input('comment_post_ID');
        $target = Post::published()->where('wp_id', $wpId)->first() ?? Property::published()->where('wp_id', $wpId)->first();
        abort_unless($target, 404);
        if ($target->comment_status !== 'open') {
            return $this->fail('Sorry, comments are closed for this item.', 403);
        }
        // honeypot and minimum time (CommentGuard). A filled honeypot gets the normal "pending" answer, nothing stored.
        $problem = CommentGuard::problem($request, $wpId);
        if ($problem === 'honeypot') {
            return redirect()->to($site->permalink($target->wp()).'#respond')->with('comment_pending', true);
        }
        if ($problem === 'no_form') {
            return $this->fail('<strong>Error:</strong> Your session expired. Please reload the page and post your comment again.', 419);
        }
        if ($problem === 'too_fast') {
            return $this->fail('<strong>Error:</strong> Please take a moment before posting your comment.', 429);
        }

        $author = trim(strip_tags((string) $request->input('author')));
        $email = trim((string) $request->input('email'));
        $url = trim((string) $request->input('url'));
        $text = trim((string) $request->input('comment'));
        if ($author === '' || $email === '') {
            return $this->fail('<strong>Error:</strong> Please fill the required fields.', 422);
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->fail('<strong>Error:</strong> Please enter a valid email address.', 422);
        }
        if ($text === '') {
            return $this->fail('<strong>Error:</strong> Please type your comment text.', 422);
        }
        if (mb_strlen($author) > 245 || mb_strlen($email) > 100 || mb_strlen($url) > 200 || mb_strlen($text) > 65525) {
            return $this->fail('<strong>Error:</strong> Your comment is too long.', 422);
        }
        if ($url !== '' && ! preg_match('~^https?://~i', $url)) {
            $url = 'http://'.$url; // esc_url() adds the scheme
        }

        $parentId = null;
        if ($p = (int) $request->input('comment_parent')) {
            $parentId = Comment::where('id', $p)->where('commentable_type', $target->wpPostType())
                ->where('commentable_id', $target->id)->where('status', 'approved')->value('id');
        }

        $duplicate = Comment::where('commentable_type', $target->wpPostType())->where('commentable_id', $target->id)
            ->where('content', $text)->where(fn ($q) => $q->where('author_name', $author)->orWhere('author_email', $email))->exists();
        if ($duplicate) {
            return $this->fail('Duplicate comment detected; it looks as though you&#8217;ve already said that!', 409);
        }
        $flood = 'comment-flood:'.$request->ip();
        if (RateLimiter::tooManyAttempts($flood, 1)) {
            return $this->fail('You are posting comments too quickly. Slow down.', 429);
        }
        RateLimiter::hit($flood, 15);

        Comment::create([
            'commentable_type' => $target->wpPostType(),
            'commentable_id' => $target->id,
            'parent_id' => $parentId,
            'author_name' => $author,
            'author_email' => $email,
            'author_url' => $url,
            'content' => $text,
            'status' => 'pending',
            'ip' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);

        return redirect()->to($site->permalink($target->wp()).'#respond')->with('comment_pending', true);
    }

    /** wp_die() style error page with a back link. */
    private function fail(string $message, int $status): Response
    {
        return response()->view('errors.comment', ['message' => $message], $status);
    }
}
