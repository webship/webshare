<?php

namespace Drupal\webshare;

use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * The appearance override elements of a placement (block, Views field).
 *
 * Every element starts with "Site default", which stores nothing, so later
 * changes to the global settings still reach the placement.
 */
class AppearanceOverrideForm {
  use StringTranslationTrait;

  /**
   * The keys a placement can override, with their labels and choices.
   *
   * @return array
   *   Choices keyed by dotted appearance key: a label and the options.
   */
  public function choices(): array {
    return [
      'display' => [$this->t('Buttons show'), [
        'icon' => $this->t('Icons'),
        'icon_label' => $this->t('Icons and names'),
        'label' => $this->t('Names'),
      ]],
      'icon_source' => [$this->t('Icons'), [
        'image' => $this->t('Brand badges (images)'),
        'glyph' => $this->t('Single-colour icons'),
        'icon_pack' => $this->t('An icon pack'),
      ]],
      'color_mode' => [$this->t('Colour'), [
        'brand' => $this->t('Brand colours'),
        'mono' => $this->t('Text colour of the theme'),
        'outline' => $this->t('Outline in the text colour'),
      ]],
      'shape' => [$this->t('Shape'), [
        'square' => $this->t('Square'),
        'rounded' => $this->t('Rounded'),
        'circle' => $this->t('Circle'),
        'pill' => $this->t('Pill'),
      ]],
      'size' => [$this->t('Size'), [
        'sm' => $this->t('Small'),
        'md' => $this->t('Medium'),
        'lg' => $this->t('Large'),
      ]],
      'spacing' => [$this->t('Spacing'), [
        'compact' => $this->t('Compact'),
        'normal' => $this->t('Normal'),
        'loose' => $this->t('Loose'),
      ]],
      'title.display' => [$this->t('Title'), [
        '1' => $this->t('Shown'),
        '0' => $this->t('Hidden'),
      ]],
      'floating.edge' => [$this->t('Floating bar edge'), [
        'start' => $this->t('Start (left in left-to-right languages)'),
        'end' => $this->t('End (right in left-to-right languages)'),
      ]],
      'mobile.breakpoint' => [$this->t('Floating bar: narrow screens are below'), [
        'sm' => '576 px',
        'md' => '768 px',
        'lg' => '992 px',
        'xl' => '1200 px',
      ]],
      'mobile.mode' => [$this->t('Floating bar on narrow screens'), [
        'bottom_bar' => $this->t('A bar at the bottom of the screen'),
        'button' => $this->t('A round Share button at the bottom'),
        'same' => $this->t('The same bar on the edge'),
        'hidden' => $this->t('Hidden'),
      ]],
      'button.no_js' => [$this->t('Share button without JavaScript'), [
        'hide' => $this->t('Hidden (share links elsewhere on the page still work)'),
        'link' => $this->t('One Share link to a page with the share links'),
      ]],
      'behaviour.open' => [$this->t('Share links open'), [
        'new_tab' => $this->t('In a new tab'),
        'popup' => $this->t('In a small window'),
        'same_tab' => $this->t('In the same tab'),
      ]],
      'list.direction' => [$this->t('Plain list direction'), [
        'row' => $this->t('Row'),
        'column' => $this->t('Column'),
      ]],
    ];
  }

  /**
   * Builds the override elements.
   *
   * @param \Drupal\webshare\WebshareSettings $site
   *   The global settings, to name the site defaults.
   * @param array $override
   *   The stored override.
   *
   * @return array
   *   A details element with one select per key.
   */
  public function build(WebshareSettings $site, array $override): array {
    $element = [
      '#type' => 'details',
      '#title' => $this->t('Appearance'),
      '#open' => !empty(static::flatten($override)),
      '#description' => $this->summary($site, $override),
      '#tree' => TRUE,
    ];
    foreach ($this->choices() as $key => [$label, $options]) {
      $site_value = $site->get($key);
      $site_value = is_bool($site_value) ? (string) (int) $site_value : (string) $site_value;
      $stored = static::value($override, $key);
      $element[str_replace('.', '__', $key)] = [
        '#type' => 'select',
        '#title' => $label,
        '#options' => ['' => $this->t('Site default (@value)', ['@value' => $options[$site_value] ?? $site_value])] + $options,
        '#default_value' => $stored === NULL ? '' : (is_bool($stored) ? (string) (int) $stored : (string) $stored),
      ];
    }
    return $element;
  }

  /**
   * Turns submitted values into the override to store.
   *
   * @param array $values
   *   The submitted values of the details element.
   *
   * @return array
   *   The override: only the keys that are not the site default.
   */
  public function extract(array $values): array {
    $override = [];
    foreach (array_keys($this->choices()) as $key) {
      $value = $values[str_replace('.', '__', $key)] ?? '';
      if ($value === '' || $value === NULL) {
        continue;
      }
      if ($key === 'title.display') {
        $value = (bool) $value;
      }
      $parts = explode('.', $key);
      $target = &$override;
      foreach ($parts as $part) {
        $target = &$target[$part];
      }
      $target = $value;
      unset($target);
    }
    return $override;
  }

  /**
   * A one-line summary of the placement's appearance.
   *
   * @param \Drupal\webshare\WebshareSettings $site
   *   The global settings.
   * @param array $override
   *   The stored override.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup
   *   The summary.
   */
  public function summary(WebshareSettings $site, array $override): TranslatableMarkup {
    $changed = [];
    foreach ($this->choices() as $key => [$label, $options]) {
      $value = static::value($override, $key);
      if ($value !== NULL) {
        $value = is_bool($value) ? (string) (int) $value : (string) $value;
        $changed[] = $label . ': ' . ($options[$value] ?? $value);
      }
    }
    return $changed
      ? $this->t('Overrides the site defaults: @list.', ['@list' => implode(', ', $changed)])
      : $this->t('Uses the site defaults. Pick a value to override it for this placement only.');
  }

  /**
   * Gets a dotted key from an override.
   *
   * @param array $override
   *   The override.
   * @param string $key
   *   The dotted key.
   *
   * @return mixed
   *   The value, or NULL when it is not set.
   */
  protected static function value(array $override, string $key): mixed {
    foreach (explode('.', $key) as $part) {
      if (!is_array($override) || !array_key_exists($part, $override)) {
        return NULL;
      }
      $override = $override[$part];
    }
    return $override === '' ? NULL : $override;
  }

  /**
   * Removes empty values from an override.
   *
   * @param array $override
   *   The override.
   *
   * @return array
   *   The override without NULL, empty strings and empty mappings.
   */
  public static function flatten(array $override): array {
    foreach ($override as $key => $value) {
      if (is_array($value) && !array_is_list($value)) {
        $value = static::flatten($value);
      }
      if ($value === NULL || $value === '' || $value === []) {
        unset($override[$key]);
      } else {
        $override[$key] = $value;
      }
    }
    return $override;
  }
}
