<?php

namespace Drupal\Tests\webshare\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\webshare\Form\WebshareConfigForm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Display, icon, shape, size, colour and spacing styles.
 *
 * @group webshare
 */
#[Group('webshare')]
#[RunTestsInSeparateProcesses]
class StylesTest extends KernelTestBase {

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
    $this->container->get('theme.registry')->reset();
  }

  /**
   * Builds and renders the floating bar.
   *
   * @return array
   *   The build array and the parsed markup.
   */
  protected function renderBar(): array {
    Html::resetSeenIds();
    $build = $this->container->get('webshare.service')->build('https://example.com/node/1', 'node1', 'Hello', ['placement' => 'floating']);
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    return [$build, Html::load($html)];
  }

  /**
   * The class attribute of the share bar.
   *
   * @param \DOMDocument $dom
   *   The markup.
   *
   * @return string[]
   *   The classes.
   */
  protected function classes(\DOMDocument $dom): array {
    return explode(' ', $dom->getElementsByTagName('nav')->item(0)->getAttribute('class'));
  }

  /**
   * The defaults add no class and no library.
   */
  public function testDefaults(): void {
    [$build, $dom] = $this->renderBar();
    $this->assertSame(['webshare-block', 'webshare--floating', 'webshare--start', 'webshare-left', 'webshare--icons'], $this->classes($dom));
    $this->assertSame(['webshare/floating', 'webshare/behaviors'], $build['#attached']['library']);
  }

  /**
   * Each style other than the default adds its class and the styles library.
   *
   * @param string $key
   *   The appearance key.
   * @param string $value
   *   The value.
   * @param string $class
   *   The expected class.
   *
   * @dataProvider modifierProvider
   */
  #[DataProvider('modifierProvider')]
  public function testModifiers(string $key, string $value, string $class): void {
    $this->config('webshare.settings')->set('appearance.' . $key, $value)->save();
    [$build, $dom] = $this->renderBar();
    $this->assertContains($class, $this->classes($dom));
    $this->assertContains('webshare/styles', $build['#attached']['library']);
  }

  /**
   * Style values and their classes.
   *
   * @return array
   *   Test cases.
   */
  public static function modifierProvider(): array {
    return [
      ['display', 'icon_label', 'webshare--display-icon-label'],
      ['icon_source', 'glyph', 'webshare--icons-glyph'],
      ['shape', 'square', 'webshare--shape-square'],
      ['shape', 'circle', 'webshare--shape-circle'],
      ['shape', 'pill', 'webshare--shape-pill'],
      ['size', 'sm', 'webshare--size-sm'],
      ['size', 'lg', 'webshare--size-lg'],
      ['color_mode', 'mono', 'webshare--color-mono'],
      ['color_mode', 'outline', 'webshare--color-outline'],
      ['spacing', 'compact', 'webshare--spacing-compact'],
      ['spacing', 'loose', 'webshare--spacing-loose'],
    ];
  }

  /**
   * Glyphs are inline single-colour SVGs; every button keeps its name.
   */
  public function testGlyphs(): void {
    $this->container->get('database')->insert('webshare_platforms')->fields([
      'platform_id' => 'custom_one',
      'name' => 'Custom one',
      'title' => 'Share on Custom one',
      'image' => 'share-icon.svg',
      'weight' => 99,
      'url_template' => 'https://example.org/share?u=[url]',
      'is_custom' => 1,
    ])->execute();
    $this->container->get('theme.registry')->reset();
    $this->config('webshare.settings')->set('appearance.icon_source', 'glyph')->save();
    [, $dom] = $this->renderBar();
    $xpath = new \DOMXPath($dom);
    foreach (['linkedin', 'x', 'bluesky', 'reddit', 'hackernews', 'mastodon', 'email', 'copy', 'facebook-share', 'whatsapp', 'telegram', 'threads'] as $platform) {
      $item = $xpath->query("//li[contains(concat(' ', @class, ' '), ' $platform ')]")->item(0);
      $this->assertNotNull($item, $platform);
      $this->assertSame(1, $xpath->query('.//svg[@fill="currentColor" or @stroke="currentColor"]', $item)->length, $platform);
      $this->assertSame(0, $xpath->query('.//img', $item)->length, $platform);
      $this->assertNotSame('', trim($xpath->query('.//*[contains(@class, "webshare__label")]', $item)->item(0)->textContent), $platform);
    }
    // A custom platform without a glyph keeps its image.
    $custom = $xpath->query("//li[contains(concat(' ', @class, ' '), ' custom-one ')]")->item(0);
    $this->assertSame(1, $xpath->query('.//img', $custom)->length);
    // The native Share button uses the share glyph.
    $this->assertSame(1, $xpath->query('//li[contains(@class, "webshare-native")]//svg')->length);
    // No external resource.
    $this->assertSame(0, $xpath->query('//*[@src[starts-with(., "http") and not(contains(., "/img/"))]]')->length);
  }

  /**
   * The settings form saves the styles.
   */
  public function testForm(): void {
    $form_state = (new FormState())->setValues([
      'title_text' => 'Share',
      'display_title' => 1,
      'libraries' => ['include_css' => 'include_css', 'include_js' => 'include_js'],
      'alignment' => 'right',
      'native_share' => 1,
      'more_platforms' => ['facebook_share' => 'facebook_share'],
      'mobile_platforms' => ['linkedin' => 'linkedin'],
      'style_display' => 'icon_label',
      'style_icon_source' => 'glyph',
      'style_color_mode' => 'outline',
      'style_shape' => 'pill',
      'style_size' => 'lg',
      'style_spacing' => 'loose',
    ]);
    $this->container->get('form_builder')->submitForm(WebshareConfigForm::class, $form_state);
    $this->assertSame([], $form_state->getErrors());
    $config = $this->config('webshare.settings');
    $this->assertSame('icon_label', $config->get('appearance.display'));
    $this->assertSame('glyph', $config->get('appearance.icon_source'));
    $this->assertSame('outline', $config->get('appearance.color_mode'));
    $this->assertSame('pill', $config->get('appearance.shape'));
    $this->assertSame('lg', $config->get('appearance.size'));
    $this->assertSame('loose', $config->get('appearance.spacing'));
    $this->assertSame('end', $config->get('appearance.floating.edge'));
  }
}
