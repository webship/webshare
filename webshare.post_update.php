<?php

/**
 * @file
 * Post update functions for the Webshare module.
 *
 * The 1.x branches add no more hook_update_N(): 2.x uses the same numbers for
 * other changes. Config changes go here, named webshare_post_update_1_1_*().
 */

use Drupal\Core\Config\Entity\ConfigEntityUpdater;
use Drupal\Core\Database\Database;
use Drupal\Core\Entity\Display\EntityViewDisplayInterface;
use Drupal\webshare\WebshareSettings;

/**
 * Completes the stored Webshare settings and the platforms table.
 */
function webshare_post_update_1_1_complete_schema() {
  $config = \Drupal::configFactory()->getEditable('webshare.settings');
  $changes = [];

  if (!is_array($config->get('share_icon'))) {
    $config->set('share_icon', ['image' => 'share-icon.svg', 'alt' => 'Share icon']);
    $changes[] = 'share icon added';
  }
  foreach (['display_title', 'native_share', 'per_entity'] as $key) {
    $value = $config->get($key);
    if (is_string($value) || is_bool($value)) {
      $config->set($key, (int) $value);
      $changes[] = $key . ' stored as a number';
    }
  }
  if ($config->get('collapsible') !== NULL) {
    $config->clear('collapsible');
    $changes[] = 'unused collapsible removed';
  }
  if ($changes) {
    $config->save();
  }

  // A site where webshare_update_8001() stopped half-way has no table.
  if (!Database::getConnection()->schema()->tableExists('webshare_platforms')) {
    \Drupal::moduleHandler()->loadInclude('webshare', 'install');
    webshare_update_8001();
    $changes[] = 'platforms table created';
  }

  return $changes
    ? t('Webshare settings completed: @changes.', ['@changes' => implode(', ', $changes)])
    : t('Webshare settings were already complete.');
}

/**
 * Moves the 1.0 Webshare settings to the appearance format, same look.
 */
function webshare_post_update_1_1_appearance() {
  $config = \Drupal::configFactory()->getEditable('webshare.settings');
  if (is_array($config->get('appearance'))) {
    return t('Webshare settings already use the appearance format.');
  }

  $raw = $config->getRawData();
  $mapped = WebshareSettings::mapLegacy($raw);
  $config->set('appearance', $mapped['appearance']);
  $config->set('assets', $mapped['assets']);
  foreach (WebshareSettings::LEGACY_KEYS as $key) {
    $config->clear($key);
  }
  $config->save();

  $appearance = $mapped['appearance'];
  $message = t('Webshare: floating bar on the @edge, @display, title @title; old settings moved to the new format.', [
    '@edge' => $appearance['floating']['edge'] === 'end' ? t('end (right) side') : t('start (left) side'),
    '@display' => $appearance['display'] === 'label' ? t('text buttons') : t('icons'),
    '@title' => $appearance['title']['display'] ? t('shown') : t('hidden'),
  ]);
  if (($raw['style'] ?? NULL) === 'custom' && !empty($raw['include_js'])) {
    $message .= ' ' . t('The Custom style never loaded the Webshare JavaScript; choose "Include default JavaScript" in the Webshare settings to turn it on.');
  }
  return $message;
}

/**
 * Marks the displays that show Webshare through the legacy placement.
 */
function webshare_post_update_1_1_location_to_display(&$sandbox) {
  $config = \Drupal::config('webshare.settings');
  if ($config->get('location') !== 'content') {
    return t('Webshare is not placed in content displays; nothing to mark.');
  }
  $bundles = [
    'node' => array_keys(array_filter((array) $config->get('content_types'), static fn ($value, $key) => $value === $key, ARRAY_FILTER_USE_BOTH)),
    'commerce_product' => array_keys(array_filter((array) $config->get('product_types'), static fn ($value, $key) => $value === $key, ARRAY_FILTER_USE_BOTH)),
  ];

  \Drupal::classResolver(ConfigEntityUpdater::class)->update($sandbox, 'entity_view_display', static function (EntityViewDisplayInterface $display) use ($bundles): bool {
    if (!in_array($display->getTargetBundle(), $bundles[$display->getTargetEntityTypeId()] ?? [], TRUE)) {
      return FALSE;
    }
    if (!$display->getComponent('webshare') || $display->getThirdPartySetting('webshare', 'position') !== NULL) {
      return FALSE;
    }
    $display->setThirdPartySetting('webshare', 'position', 'weight');
    $display->setThirdPartySetting('webshare', 'appearance', []);
    return TRUE;
  });

  return t('Webshare: displays that show the Webshare field are marked.');
}
