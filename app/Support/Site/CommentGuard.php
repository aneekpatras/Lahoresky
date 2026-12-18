<?php

namespace App\Support\Site;

use Illuminate\Http\Request;

/**
 * Spam checks for the comment form, without changing how it looks:
 * - honeypot: an off-screen text field that people never see or fill; bots that fill every field do;
 * - minimum time: the page stores in the visitor's session when it showed the form; a post that comes sooner than
 *   MIN_SECONDS after that (or without the page ever being shown in this session) is refused.
 * The time stays on the server, so the page HTML is the same on every request.
 */
class CommentGuard
{
    public const HONEYPOT = 'ls_website';

    public const MIN_SECONDS = 3;

    /** The markup added at the end of the form: off-screen (no layout change), skipped by keyboard and screen readers. */
    public const HONEYPOT_HTML = '<span class="comment-form-hp" aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;">'
        .'<label for="'.self::HONEYPOT.'">Leave this field empty</label><input type="text" id="'.self::HONEYPOT.'" name="'.self::HONEYPOT.'" value="" tabindex="-1" autocomplete="off" /></span>';

    public static function sessionKey(int $wpId): string
    {
        return 'comment_form.'.$wpId;
    }

    /** Called when a page shows an open comment form. */
    public static function formShown(Request $request, int $wpId): void
    {
        if ($request->hasSession()) {
            $request->session()->put(self::sessionKey($wpId), now()->getTimestamp());
        }
    }

    /** null when the post passes; otherwise 'honeypot', 'no_form' or 'too_fast'. */
    public static function problem(Request $request, int $wpId): ?string
    {
        if (trim((string) $request->input(self::HONEYPOT)) !== '') {
            return 'honeypot';
        }
        $shown = $request->hasSession() ? $request->session()->get(self::sessionKey($wpId)) : null;
        if (! is_int($shown)) {
            return 'no_form';
        }

        return now()->getTimestamp() - $shown < self::MIN_SECONDS ? 'too_fast' : null;
    }
}
