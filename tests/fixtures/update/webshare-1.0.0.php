<?php

/**
 * @file
 * Webshare 1.0.0 on a bare Standard site.
 *
 * Settings as the 1.0.0 install stored them, with the legacy automatic
 * placement on articles, the five 1.0.0 platforms, a block saved before the
 * Placement setting existed, and a view with the Webshare field.
 */

require_once __DIR__ . '/webshare-update-common.inc';

$button = static fn (string $name, string $title, string $image, int $weight) => [
  'name' => $name,
  'title' => $title,
  'enabled' => 1,
  'image' => $image,
  'weight' => $weight,
];

webshare_update_fixture(8001, [
  'buttons' => [
    'facebook_share' => $button('Facebook share', 'Share on Facebook', 'facebook-share.svg', 0),
    'x' => $button('X', 'Share on X', 'x.svg', 1),
    'linkedin' => $button('LinkedIn', 'Share on LinkedIn', 'linkedin.svg', 2),
    'whatsapp' => $button('WhatsApp', 'Share via WhatsApp', 'whatsapp.svg', 5),
    'copy' => $button('Copy URL', 'Copy site URL', 'copy-url.svg', 6),
  ],
  'share_icon' => ['image' => 'share-icon.svg', 'alt' => 'Share icon'],
  'title' => 'Share',
  'display_title' => 1,
  'style' => 'webshare',
  'include_css' => 'include_css',
  'include_js' => 'include_js',
  'alignment' => 'left',
  'location' => 'content',
  'content_types' => ['article' => 'article', 'page' => '0'],
  'view_modes' => ['article' => ['full' => 'full']],
  'product_types' => ['default' => 'default'],
  'product_view_modes' => ['default' => ['full' => 'full']],
  'restricted_pages' => ['pages' => [], 'type' => 'show'],
  'weight' => 10,
], [
  'facebook_share' => ['name' => 'Facebook share', 'title' => 'Share on Facebook', 'image' => 'facebook-share.svg', 'weight' => 0, 'url_template' => 'https://www.facebook.com/sharer/sharer.php?u=[url]'],
  'x' => ['name' => 'X', 'title' => 'Share on X', 'image' => 'x.svg', 'weight' => 1, 'url_template' => 'https://twitter.com/intent/tweet?url=[url]&text=[title]'],
  'linkedin' => ['name' => 'LinkedIn', 'title' => 'Share on LinkedIn', 'image' => 'linkedin.svg', 'weight' => 2, 'url_template' => 'https://www.linkedin.com/sharing/share-offsite/?url=[url]'],
  'whatsapp' => ['name' => 'WhatsApp', 'title' => 'Share via WhatsApp', 'image' => 'whatsapp.svg', 'weight' => 5, 'url_template' => 'https://api.whatsapp.com/send?text=[title]%20[url]'],
  'copy' => ['name' => 'Copy URL', 'title' => 'Copy site URL', 'image' => 'copy-url.svg', 'weight' => 6, 'url_template' => ''],
], []);
