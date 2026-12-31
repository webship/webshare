<?php

namespace Drupal\Tests\webshare\Kernel;

use Drupal\block\Entity\Block;
use Drupal\Component\Utility\Html;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\SchemaCheckTestTrait;
use Drupal\webshare\AppearanceOverrideForm;
use Drupal\webshare\WebshareSettings;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Appearance overrides per placement.
 *
 * @group webshare
 */
#[Group('webshare')]
#[RunTestsInSeparateProcesses]
class OverrideTest extends KernelTestBase {
  use SchemaCheckTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'path_alias', 'block', 'webshare'];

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
   * Renders a placement and returns the share bar classes.
   *
   * @param array $options
   *   The build options.
   *
   * @return string
   *   The class attribute.
   */
  protected function classes(array $options): string {
    Html::resetSeenIds();
    $build = $this->container->get('webshare.service')->build('https://example.com/node/1', 'node1', 'Hello', $options);
    $dom = Html::load((string) $this->container->get('renderer')->renderInIsolation($build));
    return $dom->getElementsByTagName('nav')->item(0)->getAttribute('class');
  }

  /**
   * An override changes only its keys; an empty one changes nothing.
   */
  public function testOverride(): void {
    $site = WebshareSettings::fromConfig($this->config('webshare.settings'));
    $this->assertSame($site, $site->withOverride([]));
    $this->assertSame($site, $site->withOverride(['shape' => '', 'floating' => ['edge' => NULL]]));
    $override = $site->withOverride(['shape' => 'circle', 'floating' => ['edge' => 'end']]);
    $this->assertSame('circle', $override->get('shape'));
    $this->assertSame('end', $override->get('floating.edge'));
    $this->assertSame('md', $override->get('size'));

    $this->assertSame($this->classes(['placement' => 'inline']), $this->classes(['placement' => 'inline', 'appearance' => []]));
    $classes = $this->classes(['placement' => 'inline', 'appearance' => ['shape' => 'circle', 'floating' => ['edge' => 'end']]]);
    $this->assertStringContainsString('webshare--shape-circle', $classes);
    $this->assertStringContainsString('webshare--end', $classes);

    // A later change of the site settings still reaches the placement.
    $this->config('webshare.settings')->set('appearance.size', 'lg')->save();
    $this->assertStringContainsString('webshare--size-lg', $this->classes(['placement' => 'inline', 'appearance' => ['shape' => 'circle']]));
  }

  /**
   * The form stores only the keys that are not the site default.
   */
  public function testForm(): void {
    $form = new AppearanceOverrideForm();
    $site = WebshareSettings::fromConfig($this->config('webshare.settings'));
    $element = $form->build($site, ['shape' => 'pill']);
    $this->assertSame('pill', $element['shape']['#default_value']);
    $this->assertSame('', $element['size']['#default_value']);
    $this->assertStringContainsString('Shape', (string) $element['#description']);

    $this->assertSame([], $form->extract(['shape' => '', 'size' => '']));
    $this->assertSame(
        ['shape' => 'circle', 'title' => ['display' => FALSE], 'mobile' => ['mode' => 'hidden']],
        $form->extract(['shape' => 'circle', 'title__display' => '0', 'mobile__mode' => 'hidden', 'size' => ''])
    );
  }

  /**
   * A block with and without an override passes its schema.
   */
  public function testBlockSchema(): void {
    foreach (['plain' => [], 'override' => ['shape' => 'circle', 'mobile' => ['mode' => 'hidden']]] as $id => $appearance) {
      Block::create([
        'id' => 'webshare_' . $id,
        'theme' => 'stark',
        'region' => 'content',
        'plugin' => 'webshare_block',
        'settings' => ['placement' => 'inline', 'appearance' => $appearance],
      ])->save();
      $this->assertConfigSchemaByName('block.block.webshare_' . $id);
    }
  }
}
