<?php

/**
 * @file
 * Webshare 1.0.x at dd35dda4 on a bare Standard site.
 *
 * Settings as that install stored them (right edge, title hidden), the twelve
 * platforms of WebshareService::defaultPlatforms() at that commit, and a block
 * set to the Share button display.
 */

require_once __DIR__ . '/webshare-update-common.inc';

$platform = static fn (string $name, string $title, string $image, int $weight, string $url) => [
  'name' => $name,
  'title' => $title,
  'image' => $image,
  'weight' => $weight,
  'url_template' => $url,
];

webshare_update_fixture(8002, [
  'share_icon' => ['image' => 'share-icon.svg', 'alt' => 'Share icon'],
  'title' => 'Share',
  'display_title' => 0,
  'style' => 'webshare',
  'include_css' => 'include_css',
  'include_js' => 'include_js',
  'alignment' => 'right',
  'native_share' => 1,
  'more_platforms' => ['facebook_share', 'whatsapp', 'telegram', 'threads'],
  'mobile_platforms' => ['linkedin', 'x', 'copy'],
  'content_types' => ['article' => 'article', 'page' => 'page'],
  'view_modes' => ['article' => ['full' => 'full'], 'page' => ['full' => 'full']],
  'product_types' => ['default' => 'default'],
  'product_view_modes' => ['default' => ['full' => 'full']],
  'restricted_pages' => ['pages' => [], 'type' => 'show'],
  'weight' => 10,
], [
  'linkedin' => $platform('LinkedIn', 'Share on LinkedIn', 'linkedin.svg', 1, 'https://www.linkedin.com/sharing/share-offsite/?url=[url]'),
  'x' => $platform('X', 'Share on X', 'x.svg', 2, 'https://x.com/intent/tweet?text=[title]&url=[url]'),
  'bluesky' => $platform('Bluesky', 'Share on Bluesky', 'bluesky.svg', 3, 'https://bsky.app/intent/compose?text=[title]%20[url]'),
  'reddit' => $platform('Reddit', 'Share on Reddit', 'reddit.svg', 4, 'https://www.reddit.com/submit?url=[url]&title=[title]'),
  'hackernews' => $platform('Hacker News', 'Share on Hacker News', 'hackernews.svg', 5, 'https://news.ycombinator.com/submitlink?u=[url]&t=[title]'),
  'mastodon' => $platform('Mastodon', 'Share on Mastodon', 'mastodon.svg', 6, 'https://share.joinmastodon.org/#text=[title]%20[url]'),
  'email' => $platform('Email', 'Share by email', 'email.svg', 7, 'mailto:?subject=[title]&body=[url]'),
  'copy' => $platform('Copy link', 'Copy link', 'copy-url.svg', 8, ''),
  'facebook_share' => $platform('Facebook', 'Share on Facebook', 'facebook-share.svg', 9, 'https://www.facebook.com/sharer/sharer.php?u=[url]'),
  'whatsapp' => $platform('WhatsApp', 'Share on WhatsApp', 'whatsapp.svg', 10, 'https://wa.me/?text=[title]%20[url]'),
  'telegram' => $platform('Telegram', 'Share on Telegram', 'telegram.svg', 11, 'https://t.me/share/url?url=[url]&text=[title]'),
  'threads' => $platform('Threads', 'Share on Threads', 'threads.svg', 12, 'https://www.threads.com/intent/post?text=[title]&url=[url]'),
], ['placement' => 'button']);
