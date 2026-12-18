<?php

namespace App\Support\Site;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Property;
use App\Support\Wp\Texturize;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The approved comments of a post or property, printed like GeneratePress comments.php + generate_comment() with the
 * child theme's comment_text filter (wp_list_comments: threaded, max depth 5, oldest first, no paging).
 * Only "approved" comments are ever read here: pending, spam and trash stay hidden.
 * Visitor text is escaped (no HTML allowed) and split into paragraphs; WordPress allowed a few inline tags.
 */
class CommentList
{
    public const MAX_DEPTH = 5;

    private int $alt = 0;

    private int $threadAlt = 0;

    public function __construct(private SiteContent $site) {}

    /** @return Collection<int, Comment> approved comments, oldest first */
    public static function approved(Post|Property $model): Collection
    {
        return Comment::where('commentable_type', $model->wpPostType())->where('commentable_id', $model->id)
            ->where('status', 'approved')->orderBy('created_at')->orderBy('id')->get();
    }

    /** The heading + list, or '' when there is no approved comment (the page then stays exactly as before). */
    public function render(Post|Property $model, string $title, bool $open): string
    {
        $comments = self::approved($model);
        if ($comments->isEmpty()) {
            return '';
        }
        $this->alt = $this->threadAlt = 0;
        $children = $comments->groupBy(fn (Comment $c) => (int) $c->parent_id);
        $ids = $comments->pluck('id')->flip();
        // a reply whose parent is not shown (not approved any more) is listed at the top level, as WordPress does
        $top = $comments->filter(fn (Comment $c) => ! $c->parent_id || ! $ids->has($c->parent_id));
        $permalink = $this->site->permalink($model->wp());
        $n = $comments->count();

        $html = "\n\t\t".'<h2 class="comments-title">'.$n.' '.($n === 1 ? 'thought' : 'thoughts').' on &ldquo;'.$title.'&rdquo;</h2>'
            ."\n\n\t\t".'<ol class="comment-list">'."\n\t\t\t";
        foreach ($top as $c) {
            $html .= $this->item($c, 1, $children, $permalink, (int) $model->wp_id, $open);
        }
        $html .= "\t\t</ol><!-- .comment-list -->\n\n\t\t";
        if (! $open) {
            $html .= "\t\t<p class=\"no-comments\">Comments are closed.</p>\n\t\t";
        }

        return $html."\n";
    }

    /** ?replytocom=ID: the approved comment on this item being answered (the no-JavaScript reply form), or null. */
    public static function replyTarget(Post|Property $model, mixed $id): ?Comment
    {
        $id = (int) $id;

        return $id > 0 ? Comment::where('id', $id)->where('commentable_type', $model->wpPostType())
            ->where('commentable_id', $model->id)->where('status', 'approved')->first() : null;
    }

    private function item(Comment $c, int $depth, Collection $children, string $permalink, int $postId, bool $open): string
    {
        $kids = $depth < self::MAX_DEPTH ? ($children[$c->id] ?? collect()) : collect();
        $classes = ['comment', $this->alt++ % 2 ? 'odd alt' : 'even'];
        if ($depth === 1) {
            $classes[] = $this->threadAlt++ % 2 ? 'thread-odd thread-alt' : 'thread-even';
        }
        $classes[] = 'depth-'.$depth;
        if ($kids->isNotEmpty()) {
            $classes[] = 'parent';
        }
        $time = $this->siteTime($c->created_at);
        $name = e($c->author_name);
        $authorLink = preg_match('~^https?://~i', (string) $c->author_url)
            ? '<a href="'.e($c->author_url).'" class="url" rel="ugc external nofollow">'.$name.'</a>' : $name;
        $date = $time->format((string) $this->site->option('date_format', 'F j, Y'));
        $reply = $open && $depth < self::MAX_DEPTH
            ? '<span class="reply"><a rel="nofollow" class="comment-reply-link" href="'.e($permalink.'?replytocom='.$c->id).'#respond"'
                .' data-commentid="'.$c->id.'" data-postid="'.$postId.'" data-belowelement="div-comment-'.$c->id.'"'
                .' data-respondelement="respond" data-replyto="Reply to '.$name.'" aria-label="Reply to '.$name.'">Reply</a></span>'
            : '';

        $html = '<li id="comment-'.$c->id.'" class="'.implode(' ', $classes).'">'."\n"
            ."\t\t\t".'<article class="comment-body" id="div-comment-'.$c->id.'">'."\n"
            ."\t\t\t\t".'<footer class="comment-meta" aria-label="Comment meta">'."\n"
            ."\t\t\t\t\t".$this->avatar($c, 50)."\t\t\t\t\t".'<div class="comment-author-info">'."\n"
            ."\t\t\t\t\t\t".'<div class="comment-author vcard">'."\n"
            ."\t\t\t\t\t\t\t".'<cite itemprop="name" class="fn">'.$authorLink.'</cite>'."\t\t\t\t\t\t</div>\n\n"
            ."\t\t\t\t\t\t\t\t\t\t\t".'<div class="entry-meta comment-metadata">'."\n"
            ."\t\t\t\t\t\t\t\t".'<a href="'.e($permalink.'#comment-'.$c->id).'">'."\t\t\t\t\t\t\t\t\t"
            .'<time datetime="'.$time->format('c').'" itemprop="datePublished">'."\n"
            ."\t\t\t\t\t\t\t\t\t\t".$date.' at '.$time->format((string) $this->site->option('time_format', 'g:i a'))
            ."\t\t\t\t\t\t\t\t\t</time>\n\t\t\t\t\t\t\t\t</a>\t\t\t\t\t\t\t</div>\n\t\t\t\t\t\t\t\t\t</div>\n\n"
            ."\t\t\t\t\t\t\t\t\t</footer>\n\n"
            ."\t\t\t\t".'<div class="comment-content" itemprop="text">'."\n"
            ."\t\t\t\t\t".'<div class="comments">'."\n".'<div class="row">'."\n"
            .'<div class="comments-author-avatar col-2">'.$this->avatar($c, 100, false).'</div>'."\n"
            .'<div class="comments-details col-10">'."\n"
            .'<div class="comments-meta"><span class="comments-date">'.$date.'</span><span class="comments-author-name">'.$name.'</span></div>'."\n"
            .'<div class="comments-comment">'.$this->text((string) $c->content).'</div>'."\n"
            ."</div>\n</div>\n</div>\n".$reply."\t\t\t\t</div>\n\t\t\t</article>\n\t\t\t";
        if ($kids->isNotEmpty()) {
            $html .= '<ul class="children">'."\n\t\t\t";
            foreach ($kids as $k) {
                $html .= $this->item($k, $depth + 1, $children, $permalink, $postId, $open);
            }
            $html .= "</ul><!-- .children -->\n";
        }

        $html .= "</li><!-- #comment-## -->\n";
        // Walker_Comment: at the max depth, deeper replies are listed after the comment at the same level
        if ($depth >= self::MAX_DEPTH) {
            foreach ($children[$c->id] ?? [] as $k) {
                $html .= $this->item($k, $depth, $children, $permalink, $postId, $open);
            }
        }

        return $html;
    }

    /** get_avatar(): Gravatar (WordPress default for show_avatars=1, default image "mystery", rating G). */
    private function avatar(Comment $c, int $size, bool $newline = true): string
    {
        $hash = hash('sha256', strtolower(trim((string) $c->author_email)));
        $src = fn (int $s) => 'https://secure.gravatar.com/avatar/'.$hash.'?s='.$s.'&#038;d=mm&#038;r=g';

        return "<img alt='' src='".$src($size)."' srcset='".$src($size * 2)." 2x' class='avatar avatar-".$size." photo' height='"
            .$size."' width='".$size."' loading='lazy' decoding='async'/>".($newline ? "\n" : '');
    }

    /** Escaped text, wptexturize, paragraphs on blank lines and <br /> on single line breaks (wpautop). */
    private function text(string $raw): string
    {
        $text = Texturize::apply(htmlspecialchars(trim(str_replace(["\r\n", "\r"], "\n", $raw)), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        $paras = preg_split('/\n\s*\n/', $text);
        $paras = array_map(fn ($p) => str_replace("\n", "<br />\n", trim($p)), $paras);

        return count($paras) === 1 ? $paras[0] : '<p>'.implode("</p>\n<p>", $paras).'</p>';
    }

    /** created_at is stored in UTC; WordPress shows comment times in site time (gmt_offset). */
    private function siteTime(?Carbon $at): Carbon
    {
        return ($at ?? now())->copy()->utcOffset((int) round((float) $this->site->option('gmt_offset', 0) * 60));
    }
}
