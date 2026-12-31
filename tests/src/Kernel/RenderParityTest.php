<?php

namespace Drupal\Tests\webshare\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\SchemaCheckTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The share bar renders the same before and after the settings move.
 *
 * @group webshare
 */
#[Group('webshare')]
#[RunTestsInSeparateProcesses]
class RenderParityTest extends KernelTestBase {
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
    $this->installConfig(['system', 'webshare']);
    $this->container->get('theme_installer')->install(['stark']);
    $this->config('system.theme')->set('default', 'stark')->save();
    $this->container->get('module_handler')->loadInclude('webshare', 'install');
    _webshare_migrate_default_platforms();
    $this->container->get('module_handler')->loadInclude('webshare', 'php', 'webshare.post_update');
    $this->container->get('theme.registry')->reset();
  }

  /**
   * Renders the share bar.
   *
   * @param string $placement
   *   The placement option.
   *
   * @return array
   *   The markup and the attached libraries.
   */
  protected function renderBar(string $placement): array {
    Html::resetSeenIds();
    $build = $this->container->get('webshare.service')->build('https://example.com/node/1', 'node1', 'Hello world', ['placement' => $placement]);
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    return [
      'html' => preg_replace('/\s+/', ' ', $html),
      'libraries' => $build['#attached']['library'] ?? [],
    ];
  }

  /**
   * Same markup and libraries for each placement, before and after.
   *
   * @param array $legacy
   *   Settings as 1.0 stored them.
   *
   * @dataProvider legacyProvider
   */
  #[DataProvider('legacyProvider')]
  public function testParity(array $legacy): void {
    $base = $this->config('webshare.settings')->getRawData();
    $data = $legacy + array_diff_key($base, ['appearance' => TRUE, 'assets' => TRUE]);
    $this->config('webshare.settings')->setData($data)->save();

    $placements = ['floating', 'button', 'inline'];
    $before = [];
    foreach ($placements as $placement) {
      $before[$placement] = $this->renderBar($placement);
    }

    $sandbox = [];
    webshare_post_update_1_1_complete_schema();
    webshare_post_update_1_1_appearance();
    webshare_post_update_1_1_location_to_display($sandbox);
    $config = $this->config('webshare.settings');
    $this->assertIsArray($config->get('appearance'));
    foreach (['title', 'style', 'alignment', 'display_title', 'include_css', 'include_js'] as $key) {
      $this->assertNull($config->get($key), $key);
    }
    $this->assertConfigSchemaByName('webshare.settings');

    foreach ($placements as $placement) {
      $this->assertSame($before[$placement], $this->renderBar($placement), $placement);
    }

    // Running the updates again changes nothing.
    $this->assertStringContainsString('already', (string) webshare_post_update_1_1_appearance());
    $this->assertStringContainsString('already', (string) webshare_post_update_1_1_complete_schema());
    foreach ($placements as $placement) {
      $this->assertSame($before[$placement], $this->renderBar($placement), $placement);
    }
  }

  /**
   * Settings as older releases and real sites store them.
   *
   * @return array
   *   Test cases.
   */
  public static function legacyProvider(): array {
    $release_1_0_0 = [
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
    return [
      '1.0.0 install' => [$release_1_0_0],
      '1.0.x HEAD install' => [$head],
      'site export' => [['display_title' => 0, 'alignment' => 'right', 'per_entity' => 0, 'location' => NULL] + $release_1_0_0],
      'custom with include_css' => [['style' => 'custom', 'include_css' => 'include_css', 'include_js' => 'include_js'] + $head],
      'custom with neither' => [['style' => 'custom', 'include_css' => '0', 'include_js' => '0'] + $release_1_0_0],
      'native share off' => [['native_share' => 0, 'collapsible' => 1] + $head],
    ];
  }

  /**
   * A new site renders the same as a 1.0.x HEAD site.
   */
  public function testNewInstallMatchesHead(): void {
    $new = [];
    foreach (['floating', 'button', 'inline'] as $placement) {
      $new[$placement] = $this->renderBar($placement);
    }
    $base = $this->config('webshare.settings')->getRawData();
    $this->config('webshare.settings')->setData([
      'title' => 'Share',
      'display_title' => 1,
      'style' => 'webshare',
      'include_css' => 'include_css',
      'include_js' => 'include_js',
      'alignment' => 'left',
      'native_share' => 1,
      'more_platforms' => ['facebook_share', 'whatsapp', 'telegram', 'threads'],
      'mobile_platforms' => ['linkedin', 'x', 'copy'],
    ] + array_diff_key($base, ['appearance' => TRUE, 'assets' => TRUE, 'entity_types' => TRUE]))->save();
    foreach (['floating', 'button', 'inline'] as $placement) {
      $this->assertSame($this->renderBar($placement), $new[$placement], $placement);
    }
  }
}
