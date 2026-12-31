<?php

namespace Drupal\Tests\webshare\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\SchemaCheckTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Checks webshare.settings against its schema, new and from older releases.
 *
 * @group webshare
 */
#[Group('webshare')]
#[RunTestsInSeparateProcesses]
class ConfigSchemaTest extends KernelTestBase {
  use SchemaCheckTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'path_alias', 'webshare'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installSchema('webshare', ['webshare_platforms']);
    $this->installConfig(['webshare']);
  }

  /**
   * The settings a new site gets are valid.
   */
  public function testInstallConfig(): void {
    $this->assertConfigSchemaByName('webshare.settings');
  }

  /**
   * Settings saved by older releases are valid.
   *
   * @param array $data
   *   The stored settings.
   *
   * @dataProvider legacyConfigProvider
   */
  #[DataProvider('legacyConfigProvider')]
  public function testLegacyConfig(array $data): void {
    $this->config('webshare.settings')->setData($data)->save();
    $this->assertConfigSchemaByName('webshare.settings');
  }

  /**
   * Settings as older releases and real sites store them.
   *
   * @return array
   *   Test cases.
   */
  public static function legacyConfigProvider(): array {
    $button = static fn (string $name, string $image, int $weight) => [
      'name' => $name,
      'title' => 'Share on ' . $name,
      'enabled' => 1,
      'image' => $image,
      'weight' => $weight,
    ];
    $release_1_0_0 = [
      'buttons' => [
        'facebook_share' => $button('Facebook share', 'facebook-share.svg', 0),
        'x' => $button('X', 'x.svg', 1),
        'linkedin' => $button('LinkedIn', 'linkedin.svg', 2),
        'whatsapp' => $button('WhatsApp', 'whatsapp.svg', 5),
        'copy' => $button('Copy URL', 'copy-url.svg', 6),
      ],
      'share_icon' => ['image' => 'share-icon.svg', 'alt' => 'Share icon'],
      'title' => 'Share',
      'display_title' => 1,
      'style' => 'webshare',
      'include_css' => 'include_css',
      'include_js' => 'include_js',
      'alignment' => 'left',
      'content_types' => ['article' => 'article', 'page' => 'page'],
      'view_modes' => [
        'article' => ['full' => 'full'],
        'page' => ['full' => 'full'],
      ],
      'product_types' => ['default' => 'default'],
      'product_view_modes' => ['default' => ['full' => 'full']],
      'restricted_pages' => ['pages' => [], 'type' => 'show'],
      'weight' => 10,
    ];
    $site_export = [
      'display_title' => 0,
      'alignment' => 'right',
      'per_entity' => 0,
      'content_types' => ['product' => '0', 'webblog' => '0'],
      'view_modes' => ['webblog' => ['full' => 'full', 'teaser' => '0']],
      'location' => NULL,
    ] + $release_1_0_0;
    $extra_button = $release_1_0_0;
    $extra_button['buttons']['mastodon'] = $button('Mastodon', 'mastodon.svg', 7);
    return [
      '1.0.0 install' => [$release_1_0_0],
      'site export with location null' => [$site_export],
      'location content and collapsible' => [['location' => 'content', 'collapsible' => 1] + $release_1_0_0],
      'legacy buttons with another key' => [$extra_button],
      'custom style' => [['style' => 'custom', 'include_css' => '0', 'include_js' => '0'] + $release_1_0_0],
      'empty' => [[]],
    ];
  }
}
