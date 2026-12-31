<?php

namespace Drupal\webshare\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\webshare\WebshareSettings;

/**
 * Status report entries of the Webshare module.
 */
class WebshareRequirements {

  /**
   * Implements hook_runtime_requirements().
   */
  #[Hook('runtime_requirements')]
  public function runtime(): array {
    return static::check();
  }

  /**
   * Warns when the settings are still in the 1.0 format.
   *
   * That happens when a deploy imports the old exported config after the
   * update. The site still looks the same.
   *
   * @return array
   *   Requirements, keyed by name.
   */
  public static function check(): array {
    $raw = \Drupal::config('webshare.settings')->getRawData();
    if (!WebshareSettings::fromConfig($raw)->isLegacy() || !array_intersect(WebshareSettings::LEGACY_KEYS, array_keys($raw))) {
      return [];
    }
    // The core constant REQUIREMENT_WARNING is 1 on every supported version.
    return [
      'webshare_settings_format' => [
        'title' => new TranslatableMarkup('Webshare settings'),
        'value' => new TranslatableMarkup('Old format'),
        'description' => new TranslatableMarkup('The Webshare settings are still in the 1.0 format, which happens when old exported configuration is imported after the update. The site looks the same. Run <code>drush updb</code>, then <code>drush cex</code> and commit the configuration.'),
        'severity' => 1,
      ],
    ];
  }
}
