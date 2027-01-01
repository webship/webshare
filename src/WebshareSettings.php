<?php

namespace Drupal\webshare;

use Drupal\Core\Config\Config;
use Drupal\Core\Config\ImmutableConfig;

/**
 * The Webshare settings, with a value for every key.
 *
 * Stored values are merged over DEFAULTS, so a missing or NULL key never
 * ends in an error. Settings saved by 1.0 (title, style, alignment, ...) and
 * not moved yet are read through mapLegacy(), so they give the same output.
 */
final class WebshareSettings {

  /**
   * The appearance a new site gets; it equals the 1.0 output.
   */
  public const DEFAULTS = [
    'layout' => 'floating',
    'display' => 'icon',
    'icon_source' => 'image',
    'shape' => 'rounded',
    'size' => 'md',
    'color_mode' => 'brand',
    'spacing' => 'normal',
    'title' => ['text' => 'Share', 'display' => TRUE, 'heading_level' => 2],
    'floating' => [
      'edge' => 'start',
      'offset' => 50,
      'reserve_gutter' => TRUE,
      'hide_on_scroll_down' => FALSE,
    ],
    'inline' => ['align' => 'start', 'wrap' => TRUE],
    'button' => ['label' => 'Share', 'icon' => TRUE, 'native_first' => TRUE, 'no_js' => 'hide'],
    'list' => ['direction' => 'row'],
    'more' => [
      'platforms' => ['facebook_share', 'whatsapp', 'telegram', 'threads'],
      'cutoff' => NULL,
    ],
    'mobile' => [
      'breakpoint' => 'lg',
      'mode' => 'bottom_bar',
      'native_share' => TRUE,
      'networks' => ['linkedin', 'x', 'copy'],
    ],
    'behaviour' => ['open' => 'new_tab'],
    'url' => [
      'source' => 'entity',
      'utm' => [
        'enabled' => FALSE,
        'source' => '[platform]',
        'medium' => 'social',
        'campaign' => 'webshare',
      ],
    ],
    'text' => ['title' => '', 'summary' => ''],
    'a11y' => ['skip_link' => FALSE],
    'x' => ['hashtags' => '', 'via' => ''],
  ];

  /**
   * Which Webshare assets to attach, by default.
   */
  public const ASSETS = ['css' => TRUE, 'js' => TRUE];

  /**
   * The keys 1.0 stored, read only when there is no appearance.
   */
  public const LEGACY_KEYS = [
    'title',
    'display_title',
    'style',
    'include_css',
    'include_js',
    'alignment',
    'native_share',
    'more_platforms',
    'mobile_platforms',
  ];

  /**
   * Constructs a WebshareSettings object.
   *
   * @param array $appearance
   *   The resolved appearance, every key set.
   * @param array $assets
   *   Which assets to attach: css and js, booleans.
   * @param bool $legacy
   *   TRUE when the values come from 1.0 settings.
   */
  public function __construct(
      protected readonly array $appearance,
      protected readonly array $assets,
      protected readonly bool $legacy = FALSE,
  ) {
  }

  /**
   * Builds the settings from the webshare.settings config.
   *
   * @param \Drupal\Core\Config\ImmutableConfig|\Drupal\Core\Config\Config|array $config
   *   The config object, or its raw data.
   *
   * @return static
   *   The settings.
   */
  public static function fromConfig(ImmutableConfig|Config|array $config): static {
    $raw = is_array($config) ? $config : ($config->getRawData() ?? []);
    if (!isset($raw['appearance']) || !is_array($raw['appearance'])) {
      $legacy = static::mapLegacy($raw);
      return new static($legacy['appearance'], $legacy['assets'], TRUE);
    }
    $assets = is_array($raw['assets'] ?? NULL) ? $raw['assets'] : [];
    return new static(
        static::merge(static::DEFAULTS, $raw['appearance']),
        static::merge(static::ASSETS, $assets),
    );
  }

  /**
   * Maps 1.0 settings to the appearance and assets that render the same.
   *
   * @param array $raw
   *   The stored webshare.settings data.
   *
   * @return array
   *   An array with the keys appearance and assets.
   */
  public static function mapLegacy(array $raw): array {
    $custom = ($raw['style'] ?? 'webshare') === 'custom';
    $title = $raw['title'] ?? NULL;

    $appearance = static::merge(static::DEFAULTS, [
      'display' => $custom ? 'label' : 'icon',
      'title' => [
        'text' => is_string($title) && $title !== '' ? $title : 'Share',
        // 1.0 shows the title only when display_title is truthy.
        'display' => !empty($raw['display_title']),
      ],
      'floating' => [
        'edge' => ($raw['alignment'] ?? 'left') === 'right' ? 'end' : 'start',
      ],
      'more' => [
        'platforms' => array_values(array_filter((array) ($raw['more_platforms'] ?? []), 'is_string')),
      ],
      'mobile' => [
        'native_share' => (bool) ($raw['native_share'] ?? 1),
        'networks' => array_values(array_filter((array) ($raw['mobile_platforms'] ?? []), 'is_string')),
      ],
    ]);

    // 1.0 loads its CSS for the Custom style only when include_css is set, and
    // never loads its JavaScript for that style.
    $assets = $custom
      ? ['css' => !empty($raw['include_css']), 'js' => FALSE]
      : static::ASSETS;

    return ['appearance' => $appearance, 'assets' => $assets];
  }

  /**
   * The settings with a placement's override on top.
   *
   * @param array $override
   *   The override of a block, a Views field or a display. Missing, NULL and
   *   empty values inherit the global value.
   *
   * @return static
   *   The settings for that placement.
   */
  public function withOverride(array $override): static {
    $override = AppearanceOverrideForm::flatten($override);
    if (!$override) {
      return $this;
    }
    return new static(static::merge($this->appearance, $override), $this->assets, $this->legacy);
  }

  /**
   * Gets a value of the appearance.
   *
   * @param string $key
   *   The key, with dots between levels, for example 'floating.edge'.
   *
   * @return mixed
   *   The value.
   */
  public function get(string $key): mixed {
    $value = $this->appearance;
    foreach (explode('.', $key) as $part) {
      if (!is_array($value) || !array_key_exists($part, $value)) {
        return NULL;
      }
      $value = $value[$part];
    }
    return $value;
  }

  /**
   * Gets the whole resolved appearance.
   *
   * @return array
   *   The appearance.
   */
  public function getAppearance(): array {
    return $this->appearance;
  }

  /**
   * Whether to attach the Webshare CSS or JavaScript.
   *
   * @param string $type
   *   Either 'css' or 'js'.
   *
   * @return bool
   *   TRUE to attach it.
   */
  public function attaches(string $type): bool {
    return !empty($this->assets[$type]);
  }

  /**
   * Gets the assets flags.
   *
   * @return array
   *   The css and js flags.
   */
  public function getAssets(): array {
    return $this->assets;
  }

  /**
   * Whether the values come from settings saved by 1.0.
   *
   * @return bool
   *   TRUE when the settings were not moved to the new format yet.
   */
  public function isLegacy(): bool {
    return $this->legacy;
  }

  /**
   * Merges stored values over defaults, skipping NULL values.
   *
   * Lists (such as platform ids) replace the default list; mappings merge
   * key by key.
   *
   * @param array $defaults
   *   The defaults.
   * @param array $values
   *   The stored values.
   *
   * @return array
   *   The merged values.
   */
  public static function merge(array $defaults, array $values): array {
    foreach ($values as $key => $value) {
      if ($value === NULL || !array_key_exists($key, $defaults)) {
        continue;
      }
      $mapping = is_array($defaults[$key]) && $defaults[$key] !== [] && !array_is_list($defaults[$key]);
      if ($mapping) {
        // A mapping only takes an array.
        if (is_array($value)) {
          $defaults[$key] = static::merge($defaults[$key], $value);
        }
      } else {
        $defaults[$key] = $value;
      }
    }
    return $defaults;
  }
}
