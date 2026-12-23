<?php

declare(strict_types=1);

namespace Drupal\webshare\Hook;

use Drupal\Core\Database\Connection;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Theme hook implementations for Webshare.
 */
class WebshareThemeHooks {

  public function __construct(
      protected Connection $database,
  ) {
  }

  /**
   * Implements hook_theme().
   *
   * Registers the legacy `webshare-platform.html.twig` template so the
   * `vartheme_social` icon pack and similar callers can use these theme
   * hooks. The Share component ships its own SDC template.
   */
  #[Hook('theme')]
  public function theme($existing, $type, $theme, $path): array {
    $template_vars = [
      'url' => NULL,
      'content' => NULL,
      'platform' => NULL,
    ];

    $variables = [];

    try {
      if ($this->database->schema()->tableExists('webshare_platforms')) {
        $platforms = $this->database->select('webshare_platforms', 'wp')
          ->fields('wp', ['platform_id'])
          ->execute()
          ->fetchCol();

        foreach ($platforms as $platform_id) {
          $variables['webshare_' . $platform_id] = [
            'variables' => $template_vars,
            'template' => 'webshare-platform',
          ];
        }
      }
    } catch (\Exception $e) {
      // Bootstrap before the platforms table exists: use the defaults.
    }

    foreach (['facebook_share', 'x', 'linkedin', 'whatsapp', 'copy'] as $platform_id) {
      if (!isset($variables['webshare_' . $platform_id])) {
        $variables['webshare_' . $platform_id] = [
          'variables' => $template_vars,
          'template' => 'webshare-platform',
        ];
      }
    }

    return $variables;
  }
}
