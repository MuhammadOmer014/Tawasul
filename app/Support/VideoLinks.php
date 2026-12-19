<?php

namespace App\Support;

/**
 * Video links an owner can paste: YouTube and Vimeo, turned into the player
 * address a page can embed.
 */
final class VideoLinks
{
    /**
     * The embeddable player for a YouTube or Vimeo link, or null if the link
     * is neither.
     *
     * YouTube plays from its no-cookie domain, so watching a product video
     * does not set tracking cookies until the visitor presses play.
     */
    public static function embed(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $url = trim($url);

        $youtube = '~^(?:https?://)?(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~';

        if (preg_match($youtube, $url, $match) === 1) {
            return 'https://www.youtube-nocookie.com/embed/'.$match[1];
        }

        if (preg_match('~^(?:https?://)?(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d+)~', $url, $match) === 1) {
            return 'https://player.vimeo.com/video/'.$match[1];
        }

        return null;
    }
}
