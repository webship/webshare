<?php

namespace Drupal\webshare;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Condition\ConditionManager;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Defines a WebshareService service.
 */
class WebshareService implements WebshareServiceInterface {
  use StringTranslationTrait;

  /**
   * The config object.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The condition manager.
   *
   * @var \Drupal\Core\Condition\ConditionManager
   */
  protected $conditionManager;

  /**
   * The extension module list.
   *
   * @var \Drupal\Core\Extension\ModuleExtensionList
   */
  protected $moduleExtensionList;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs an WebshareService object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The Configuration Factory.
   * @param \Drupal\Core\Condition\ConditionManager $condition_manager
   *   The condition manager.
   * @param \Drupal\Core\Extension\ModuleExtensionList $module_extension_list
   *   The extenstion list module.
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(ConfigFactoryInterface $config_factory, ConditionManager $condition_manager, ModuleExtensionList $module_extension_list, Connection $database) {
    $this->configFactory = $config_factory;
    $this->conditionManager = $condition_manager;
    $this->moduleExtensionList = $module_extension_list;
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public function build($url, $id, $title = '', array $options = []) {
    global $base_url;
    $config = $this->configFactory->get('webshare.settings');
    $module_path = $this->moduleExtensionList->getPath('webshare');
    $build = ['#theme' => 'webshare'];
    $buttons = [];
    $library = [];

    // A floating bar sits on the start (left in LTR) or the end (right in LTR)
    // edge of the viewport; a button opens a menu of the links; inline is a
    // row of buttons. The legacy webshare-left / webshare-right classes stay
    // for themes that target them.
    $placement = $options['placement'] ?? 'floating';
    if (!in_array($placement, ['floating', 'button', 'inline'], TRUE)) {
      $placement = 'floating';
    }
    $side = $config->get('alignment') === 'right' ? 'end' : 'start';
    $build['#attributes']['class'] = [
      'webshare-block',
      'webshare--' . $placement,
      'webshare--' . $side,
      $side === 'end' ? 'webshare-right' : 'webshare-left',
      'webshare--' . ($config->get('style') === 'custom' ? 'custom' : 'icons'),
    ];
    $build['#attributes']['aria-label'] = $this->t('Share this page');

    // Get enabled platforms from database (fallback to config if table doesn't exist)
    $platforms = [];
    try {
      if ($this->database->schema()->tableExists('webshare_platforms')) {
        $platforms = $this->database
          ->select('webshare_platforms', 'wp')
          ->fields('wp')
          ->condition('enabled', 1)
          ->orderBy('weight')
          ->orderBy('name')
          ->execute()
          ->fetchAll();
      }
    } catch (\Exception $e) {
      // If database access fails, fall back to empty array
    }

    // Fallback to legacy config if no platforms in database
    if (empty($platforms)) {
      $share_buttons = $config->get('buttons') ?: static::defaultPlatforms();
      if ($share_buttons) {
        uasort($share_buttons, 'Drupal\Component\Utility\SortArray::sortByWeightElement');
        foreach ($share_buttons as $key => $button) {
          if ($key != 'facebook_like' && $button['enabled']) {
            // Create a pseudo-platform object for backward compatibility
            $platform = (object) [
              'platform_id' => $key,
              'name' => $button['name'],
              'title' => $button['title'] ?? $button['name'],
              'enabled' => $button['enabled'],
              'image' => $module_path . '/img/' . $button['image'],
              'weight' => $button['weight'] ?? 0,
              'url_template' => $button['url_template'] ?? $this->getDefaultUrlTemplate($key),
            ];
            $platforms[] = $platform;
          }
        }
      }
    }

    foreach ($platforms as $platform) {
      $key = $platform->platform_id;
      $buttons[$key] = [
        '#theme' => 'webshare_' . $key,
        '#url' => $url,
        '#share_title' => (string) $title,
        '#platform' => $platform,
      ];

      if ($config->get('style') == 'webshare') {
        $image_src = $platform->image;
        // If image path doesn't contain module path, prepend it
        if (!str_contains($image_src, $module_path) && !str_starts_with($image_src, 'http') && !str_starts_with($image_src, '/')) {
          $image_src = $module_path . '/img/' . $image_src;
        }
        // Handle both relative and absolute paths
        if (!str_starts_with($image_src, 'http') && !str_starts_with($image_src, '/')) {
          $image_src = $base_url . '/' . $image_src;
        } elseif (str_starts_with($image_src, '/')) {
          $image_src = $base_url . $image_src;
        }

        $buttons[$key]['#content'] = [
          '#type' => 'html_tag',
          '#tag' => 'img',
          // The link carries the accessible name; the icon is decorative.
          '#attributes' => [
            'src' => $image_src,
            'alt' => '',
            'width' => 24,
            'height' => 24,
          ],
        ];
      } elseif ($config->get('style') == 'custom') {
        $buttons[$key]['#content'] = $this->t($platform->name);
      }
    }
    // Some platforms sit behind a More button.
    $more_keys = $config->get('more_platforms') ?? [];
    $build['#buttons'] = array_diff_key($buttons, array_flip($more_keys));
    $build['#more_buttons'] = array_intersect_key($buttons, array_flip($more_keys));
    $build['#mobile_keys'] = array_values($config->get('mobile_platforms') ?? []);
    $build['#placement'] = $placement;
    // Unique on the page, also for two bars on one page or an empty id.
    $build['#webshare_links_id'] = Html::getUniqueId('webshare-links-' . $id);

    if ($config->get('display_title')) {
      $build['#title'] = $this->t($config->get('title'));
    }

    $build['#share_icon'] = [
      'id' => 'webshare-trigger-' . $id,
      'src' => $base_url . '/' . $module_path . '/img/' . ($config->get('share_icon.image') ?: 'share-icon.svg'),
      'alt' => $this->t($config->get('share_icon.alt') ?: 'Share icon'),
    ];
    $build['#native_share'] = $config->get('native_share') ?? 1;
    $build['#share_url'] = $url;
    $build['#share_title'] = (string) $title;

    // The share links depend on the page being viewed and on the settings
    // and platforms, so never serve one page's links on another page.
    $build['#cache'] = [
      'contexts' => ['url.path', 'url.site'],
      'tags' => Cache::mergeTags($config->getCacheTags(), ['webshare_platforms']),
    ];

    if ($config->get('style') == 'webshare') {
      if ($config->get('collapsible')) {
        $library = [
          'webshare/webshare-styles',
          'webshare/webshare-script',
        ];
      } else {
        $library = [
          'webshare/webshare-styles',
          'webshare/webshare-script',
        ];
      }
    } elseif ($config->get('style') == 'custom') {
      if ($config->get('include_css')) {
        $library = [
          'webshare/webshare-styles',
        ];
      }
    }

    if (!empty($library)) {
      $build['#attached'] = [
        'library' => $library,
      ];
    }

    // With the script, the menu and the More list are closed in the markup and
    // the script opens them. Without JavaScript this style shows every link.
    $build['#scripted'] = in_array('webshare/webshare-script', $library, TRUE);
    if ($build['#scripted']) {
      $build['#attached']['html_head'][] = [
        [
          '#type' => 'html_tag',
          '#tag' => 'style',
          '#noscript' => TRUE,
          '#value' => static::NOSCRIPT_CSS,
        ],
        'webshare_noscript',
      ];
      // In a header the full list would spill over the menu: without
      // JavaScript the Share button display hides itself, or shows one Share
      // link to the share page.
      if ($placement === 'button') {
        $build['#no_js'] = ($options['no_js'] ?? 'hide') === 'link' ? 'link' : 'hide';
        $build['#attributes']['class'][] = 'webshare--no-js-' . $build['#no_js'];
      }
    }

    return $build;
  }

  /**
   * The style that shows every link when JavaScript is off.
   */
  public const NOSCRIPT_CSS = '.webshare-block .webshare__panel[hidden]{display:block!important}'
    . '.webshare-block .webshare__list--more[hidden]{display:flex!important}'
    . '.webshare-block .webshare__toggle,.webshare-block .webshare__item--toggle,.webshare-block .webshare__fab{display:none!important}'
    . '.webshare-block.webshare--mobile-button .webshare__panel{display:block!important}'
    . '.webshare-block.webshare--no-js-hide{display:none!important}'
    . '.webshare-block.webshare--no-js-link .webshare__panel[hidden]{display:none!important}';

  /**
   * {@inheritdoc}
   */
  public function isRestricted($view_mode) {
    $config = $this->configFactory->get('webshare.settings');

    switch ($view_mode) {
      case 'search_result':
      case 'search_index':
      case 'rss':
          return TRUE;
    }

    $restricted_pages = $config->get('restricted_pages.pages');

    if (is_array($restricted_pages) && !empty($restricted_pages)) {
      $restriction_type = $config->get('restricted_pages.type');

      // Replace a single / with <front> so it matches with the front path.
      if (($index = array_search('/', $restricted_pages)) !== FALSE) {
        $restricted_pages[$index] = '<front>';
      }

      /** @var \Drupal\system\Plugin\Condition\RequestPath $request_path_condition */
      $request_path_condition = $this->conditionManager->createInstance('request_path', [
        'pages' => implode("\n", $restricted_pages),
        'negate' => $restriction_type == 'show',
      ]);

      return $request_path_condition->execute();
    }

    return FALSE;
  }

  /**
   * Get default URL template for legacy platforms.
   */
  private function getDefaultUrlTemplate($platform_id) {
    return static::defaultUrlTemplates()[$platform_id] ?? '';
  }

  /**
   * The platforms the module ships, in their default order.
   *
   * This list is the one place to change which networks a new site gets and
   * in what order: hook_install() adds them with these weights, and an update
   * hook adds the ones an existing site does not have yet. Each needs an icon
   * in img/. Which of them sit behind the More button, and which stay next to
   * the Share button on phones, are the more_platforms and mobile_platforms
   * settings. [url] and [title] in a template are replaced with the URL-encoded
   * page URL and title. An empty template is the copy-link button.
   *
   * @return array[]
   *   Platforms keyed by platform id, each with name, title, image,
   *   url_template and enabled.
   */
  public static function defaultPlatforms() {
    return [
      'linkedin' => ['name' => 'LinkedIn', 'title' => 'Share on LinkedIn', 'image' => 'linkedin.svg', 'url_template' => 'https://www.linkedin.com/sharing/share-offsite/?url=[url]', 'enabled' => 1],
      'x' => ['name' => 'X', 'title' => 'Share on X', 'image' => 'x.svg', 'url_template' => 'https://x.com/intent/tweet?text=[title]&url=[url]', 'enabled' => 1],
      'bluesky' => ['name' => 'Bluesky', 'title' => 'Share on Bluesky', 'image' => 'bluesky.svg', 'url_template' => 'https://bsky.app/intent/compose?text=[title]%20[url]', 'enabled' => 1],
      'reddit' => ['name' => 'Reddit', 'title' => 'Share on Reddit', 'image' => 'reddit.svg', 'url_template' => 'https://www.reddit.com/submit?url=[url]&title=[title]', 'enabled' => 1],
      'hackernews' => ['name' => 'Hacker News', 'title' => 'Share on Hacker News', 'image' => 'hackernews.svg', 'url_template' => 'https://news.ycombinator.com/submitlink?u=[url]&t=[title]', 'enabled' => 1],
      'mastodon' => ['name' => 'Mastodon', 'title' => 'Share on Mastodon', 'image' => 'mastodon.svg', 'url_template' => 'https://share.joinmastodon.org/#text=[title]%20[url]', 'enabled' => 1],
      'email' => ['name' => 'Email', 'title' => 'Share by email', 'image' => 'email.svg', 'url_template' => 'mailto:?subject=[title]&body=[url]', 'enabled' => 1],
      'copy' => ['name' => 'Copy link', 'title' => 'Copy link', 'image' => 'copy-url.svg', 'url_template' => '', 'enabled' => 1],
      'facebook_share' => ['name' => 'Facebook', 'title' => 'Share on Facebook', 'image' => 'facebook-share.svg', 'url_template' => 'https://www.facebook.com/sharer/sharer.php?u=[url]', 'enabled' => 1],
      'whatsapp' => ['name' => 'WhatsApp', 'title' => 'Share on WhatsApp', 'image' => 'whatsapp.svg', 'url_template' => 'https://wa.me/?text=[title]%20[url]', 'enabled' => 1],
      'telegram' => ['name' => 'Telegram', 'title' => 'Share on Telegram', 'image' => 'telegram.svg', 'url_template' => 'https://t.me/share/url?url=[url]&text=[title]', 'enabled' => 1],
      'threads' => ['name' => 'Threads', 'title' => 'Share on Threads', 'image' => 'threads.svg', 'url_template' => 'https://www.threads.com/intent/post?text=[title]&url=[url]', 'enabled' => 1],
    ];
  }

  /**
   * The share URL templates of the platforms the module ships.
   *
   * @return string[]
   *   URL templates keyed by platform id.
   */
  public static function defaultUrlTemplates() {
    return array_map(fn ($platform) => $platform['url_template'], static::defaultPlatforms());
  }
}
