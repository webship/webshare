<?php

namespace Drupal\Tests\webshare\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\webshare\WebshareSettings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Maps the 1.0 Webshare settings to the appearance format.
 *
 * @coversDefaultClass \Drupal\webshare\WebshareSettings
 * @group webshare
 */
#[CoversClass(WebshareSettings::class)]
#[Group('webshare')]
class WebshareSettingsTest extends UnitTestCase {

  /**
   * Legacy settings map to the expected appearance, with no warning.
   *
   * @param array $raw
   *   The stored settings.
   * @param array $expected
   *   Expected values, keyed by dotted appearance key; 'assets.css' and
   *   'assets.js' check the assets.
   *
   * @dataProvider legacyProvider
   */
  #[DataProvider('legacyProvider')]
  public function testMapLegacy(array $raw, array $expected): void {
    set_error_handler(static function (int $errno, string $message): bool {
      throw new \ErrorException($message, 0, $errno);
    });
    try {
      $settings = WebshareSettings::fromConfig($raw);
    } finally {
      restore_error_handler();
    }
    $this->assertTrue($settings->isLegacy());
    foreach ($expected as $key => $value) {
      $actual = str_starts_with($key, 'assets.')
        ? $settings->attaches(substr($key, 7))
        : $settings->get($key);
      $this->assertSame($value, $actual, $key);
    }
    // Every default key is there.
    $this->assertSame(array_keys(WebshareSettings::DEFAULTS), array_keys($settings->getAppearance()));
  }

  /**
   * Legacy settings cases.
   *
   * @return array
   *   Test cases.
   */
  public static function legacyProvider(): array {
    $release_1_0_0 = [
      'buttons' => ['x' => ['name' => 'X', 'title' => 'Share on X', 'enabled' => 1, 'image' => 'x.svg', 'weight' => 1]],
      'share_icon' => ['image' => 'share-icon.svg', 'alt' => 'Share icon'],
      'title' => 'Share',
      'display_title' => 1,
      'style' => 'webshare',
      'include_css' => 'include_css',
      'include_js' => 'include_js',
      'alignment' => 'left',
    ];
    $head = [
      'native_share' => 1,
      'more_platforms' => ['facebook_share', 'whatsapp', 'telegram', 'threads'],
      'mobile_platforms' => ['linkedin', 'x', 'copy'],
    ] + $release_1_0_0;
    $site_export = [
      'display_title' => 0,
      'alignment' => 'right',
      'per_entity' => 0,
      'location' => NULL,
    ] + $release_1_0_0;
    $icons = [
      'display' => 'icon',
      'icon_source' => 'image',
      'color_mode' => 'brand',
      'layout' => 'floating',
      'shape' => 'rounded',
      'size' => 'md',
      'spacing' => 'normal',
      'title.heading_level' => 2,
      'assets.css' => TRUE,
      'assets.js' => TRUE,
    ];
    return [
      '1.0.0 install' => [$release_1_0_0, $icons + [
        'title.text' => 'Share',
        'title.display' => TRUE,
        'floating.edge' => 'start',
        'mobile.native_share' => TRUE,
        'more.platforms' => [],
        'mobile.networks' => [],
      ]],
      '1.0.x HEAD install' => [$head, $icons + [
        'title.display' => TRUE,
        'more.platforms' => ['facebook_share', 'whatsapp', 'telegram', 'threads'],
        'mobile.networks' => ['linkedin', 'x', 'copy'],
      ]],
      'site export' => [$site_export, $icons + [
        'title.display' => FALSE,
        'floating.edge' => 'end',
      ]],
      'custom with include_css only' => [['style' => 'custom', 'include_css' => 'include_css', 'include_js' => 0] + $release_1_0_0, [
        'display' => 'label',
        'assets.css' => TRUE,
        'assets.js' => FALSE,
      ]],
      'custom with neither' => [['style' => 'custom', 'include_css' => 0, 'include_js' => 0] + $release_1_0_0, [
        'display' => 'label',
        'assets.css' => FALSE,
        'assets.js' => FALSE,
      ]],
      'custom with include_js only' => [['style' => 'custom', 'include_css' => 0, 'include_js' => 'include_js'] + $release_1_0_0, [
        'assets.css' => FALSE,
        'assets.js' => FALSE,
      ]],
      'alignment right' => [['alignment' => 'right'] + $release_1_0_0, ['floating.edge' => 'end']],
      'display_title as a string' => [['display_title' => '0'] + $release_1_0_0, ['title.display' => FALSE]],
      'native_share 0' => [['native_share' => 0] + $release_1_0_0, ['mobile.native_share' => FALSE]],
      'collapsible' => [['collapsible' => 1] + $release_1_0_0, ['layout' => 'floating']],
      'empty' => [[], $icons + [
        'title.text' => 'Share',
        'title.display' => FALSE,
        'floating.edge' => 'start',
        'more.platforms' => [],
      ]],
      'NULL values' => [[
        'title' => NULL,
        'display_title' => NULL,
        'style' => NULL,
        'alignment' => NULL,
        'native_share' => NULL,
        'more_platforms' => NULL,
        'mobile_platforms' => NULL,
      ], $icons + [
        'title.text' => 'Share',
        'title.display' => FALSE,
        'mobile.native_share' => TRUE,
        'more.platforms' => [],
        'mobile.networks' => [],
      ]],
    ];
  }

  /**
   * Stored appearance values merge over the defaults.
   */
  public function testAppearanceMerge(): void {
    $settings = WebshareSettings::fromConfig([
      'appearance' => [
        'floating' => ['edge' => 'end', 'offset' => NULL],
        'more' => ['platforms' => []],
        'title' => 'not a mapping',
        'unknown' => 'ignored',
      ],
    ]);
    $this->assertFalse($settings->isLegacy());
    $this->assertSame('end', $settings->get('floating.edge'));
    $this->assertSame(50, $settings->get('floating.offset'));
    $this->assertSame([], $settings->get('more.platforms'));
    $this->assertSame('Share', $settings->get('title.text'));
    $this->assertNull($settings->get('unknown'));
    $this->assertTrue($settings->attaches('css'));
    $this->assertTrue($settings->attaches('js'));
  }
}
