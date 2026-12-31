<?php

namespace Drupal\webshare;

/**
 * Builds the share link of a platform.
 *
 * Every value is URL-encoded here. The shipped platforms gain the X hashtags
 * and via, hashtags in the Bluesky, Mastodon and Threads text, and the summary
 * in the email body, but only when those settings are set; stored templates
 * of custom platforms are left as they are.
 */
final class ShareUrlBuilder {

  /**
   * Builds the share link.
   *
   * @param string $template
   *   The platform's URL template, with [url], [title], [text], [hashtags]
   *   and [via] placeholders. Empty for the copy-link button.
   * @param string $platform_id
   *   The platform id.
   * @param bool $shipped
   *   TRUE for a platform the module ships (not a custom one).
   * @param string $url
   *   The URL of the page, with the UTM parameters when they are on.
   * @param string $title
   *   The share title.
   * @param string $summary
   *   The share summary, or an empty string.
   * @param string $hashtags
   *   Comma-separated hashtags without '#', or an empty string.
   * @param string $via
   *   The X handle without '@', or an empty string.
   *
   * @return string
   *   The link, or the page URL for the copy-link button.
   */
  public static function build(string $template, string $platform_id, bool $shipped, string $url, string $title, string $summary = '', string $hashtags = '', string $via = ''): string {
    if ($template === '') {
      return $url;
    }
    $tags = static::hashtags($hashtags);
    $text_title = $title;
    if ($shipped && $tags && in_array($platform_id, ['bluesky', 'mastodon', 'threads'], TRUE)) {
      $text_title = trim($title . ' ' . implode(' ', array_map(static fn ($tag) => '#' . $tag, $tags)));
    }
    $href = strtr($template, [
      '[url]' => rawurlencode($url),
      '[title]' => rawurlencode($text_title),
      '[text]' => rawurlencode($summary),
      '[hashtags]' => rawurlencode(implode(',', $tags)),
      '[via]' => rawurlencode($via),
    ]);
    if (!$shipped) {
      return $href;
    }
    if ($platform_id === 'x') {
      if ($tags && !str_contains($template, '[hashtags]')) {
        $href .= '&hashtags=' . rawurlencode(implode(',', $tags));
      }
      if ($via !== '' && !str_contains($template, '[via]')) {
        $href .= '&via=' . rawurlencode($via);
      }
    }
    if ($platform_id === 'email' && $summary !== '' && str_contains($template, 'body=[url]')) {
      $href = str_replace('body=' . rawurlencode($url), 'body=' . rawurlencode($summary . "\n\n" . $url), $href);
    }
    return $href;
  }

  /**
   * Adds the UTM parameters to a page URL.
   *
   * @param string $url
   *   The URL, which may have a query and a fragment.
   * @param string $platform_id
   *   The platform id, for the [platform] placeholder.
   * @param array $utm
   *   The source, medium and campaign settings.
   *
   * @return string
   *   The URL with the parameters, before the fragment.
   */
  public static function withUtm(string $url, string $platform_id, array $utm): string {
    $params = [];
    foreach (['source', 'medium', 'campaign'] as $key) {
      $value = str_replace('[platform]', $platform_id, (string) ($utm[$key] ?? ''));
      if ($value !== '') {
        $params['utm_' . $key] = $value;
      }
    }
    if (!$params || str_starts_with($url, 'mailto:')) {
      return $url;
    }
    $fragment = '';
    if (($hash = strpos($url, '#')) !== FALSE) {
      $fragment = substr($url, $hash);
      $url = substr($url, 0, $hash);
    }
    return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($params, '', '&', PHP_QUERY_RFC3986) . $fragment;
  }

  /**
   * Cleans a comma-separated hashtag list.
   *
   * @param string $hashtags
   *   The list, with or without '#'.
   *
   * @return string[]
   *   The tags.
   */
  public static function hashtags(string $hashtags): array {
    $tags = [];
    foreach (explode(',', $hashtags) as $tag) {
      $tag = preg_replace('/[^\p{L}\p{N}_]/u', '', $tag);
      if ($tag !== '') {
        $tags[] = $tag;
      }
    }
    return $tags;
  }
}
