<?php

namespace Drupal\Tests\webshare\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The Share button menu and the More list are closed in the markup.
 *
 * @group webshare
 */
#[Group('webshare')]
#[RunTestsInSeparateProcesses]
class ClosedMarkupTest extends KernelTestBase {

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
   * Builds and renders a placement.
   *
   * @param string $placement
   *   The placement.
   *
   * @return array
   *   The build array and an XPath object on the markup.
   */
  protected function renderBar(string $placement): array {
    Html::resetSeenIds();
    $build = $this->container->get('webshare.service')->build('https://example.com/node/1', 'node1', 'Hello', ['placement' => $placement]);
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    return [$build, new \DOMXPath(Html::load($html))];
  }

  /**
   * With the script: closed in the markup, and a no-script style.
   */
  public function testClosed(): void {
    [$build, $xpath] = $this->renderBar('button');
    $this->assertSame('false', $xpath->query('//button[contains(@class, "webshare__toggle")]')->item(0)->getAttribute('aria-expanded'));
    $this->assertTrue($xpath->query('//div[contains(@class, "webshare__panel")]')->item(0)->hasAttribute('hidden'));
    $this->assertTrue($xpath->query('//ul[contains(@class, "webshare__list--more")]')->item(0)->hasAttribute('hidden'));
    $this->assertFalse($xpath->query('//li[contains(@class, "webshare__item--toggle")]')->item(0)->hasAttribute('hidden'));

    $head = $build['#attached']['html_head'][0];
    $this->assertSame('webshare_noscript', $head[1]);
    $this->assertTrue($head[0]['#noscript']);
    $this->assertStringContainsString('.webshare__panel[hidden]{display:block!important}', $head[0]['#value']);
    $rendered = (string) $this->container->get('renderer')->renderInIsolation($head[0]);
    $this->assertStringStartsWith('<noscript><style>', $rendered);

    // Other placements keep their panel open; their More list is closed.
    foreach (['floating', 'inline'] as $placement) {
      [, $xpath] = $this->renderBar($placement);
      $this->assertFalse($xpath->query('//div[contains(@class, "webshare__panel")]')->item(0)->hasAttribute('hidden'), $placement);
      $this->assertTrue($xpath->query('//ul[contains(@class, "webshare__list--more")]')->item(0)->hasAttribute('hidden'), $placement);
    }
  }

  /**
   * Without the module script (the Custom style) every link shows.
   */
  public function testWithoutScript(): void {
    $this->configWithoutScript();
    [$build, $xpath] = $this->renderBar('button');
    $this->assertFalse($xpath->query('//div[contains(@class, "webshare__panel")]')->item(0)->hasAttribute('hidden'));
    $this->assertFalse($xpath->query('//ul[contains(@class, "webshare__list--more")]')->item(0)->hasAttribute('hidden'));
    $this->assertTrue($xpath->query('//li[contains(@class, "webshare__item--toggle")]')->item(0)->hasAttribute('hidden'));
    $this->assertArrayNotHasKey('html_head', $build['#attached'] ?? []);
  }

  /**
   * Sets the settings that attach no module script.
   */
  protected function configWithoutScript(): void {
    $config = $this->config('webshare.settings');
    if ($config->get('appearance') !== NULL) {
      $config->set('appearance.display', 'label')->set('assets.js', FALSE)->save();
    } else {
      $config->set('style', 'custom')->save();
    }
  }
}
