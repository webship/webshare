<?php

namespace Drupal\Tests\webshare\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Each layout attaches its own library and nothing else.
 *
 * @group webshare
 */
#[Group('webshare')]
#[RunTestsInSeparateProcesses]
class LibrariesTest extends KernelTestBase {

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
   * Gets the libraries a placement attaches.
   *
   * @param string $placement
   *   The placement.
   *
   * @return string[]
   *   The library names.
   */
  protected function libraries(string $placement): array {
    $build = $this->container->get('webshare.service')->build('https://example.com/node/1', 'node1', 'Hello', ['placement' => $placement]);
    return $build['#attached']['library'] ?? [];
  }

  /**
   * Icons: the layout library and the behaviours.
   */
  public function testLayouts(): void {
    foreach (['floating', 'button', 'inline'] as $placement) {
      $this->assertSame(['webshare/' . $placement, 'webshare/behaviors'], $this->libraries($placement), $placement);
    }
    $discovery = $this->container->get('library.discovery');
    foreach (['floating', 'button', 'inline'] as $layout) {
      $library = $discovery->getLibraryByName('webshare', $layout);
      $this->assertSame(['webshare/base'], $library['dependencies'], $layout);
      $this->assertStringEndsWith('/css/' . $layout . '.css', $library['css'][0]['data']);
    }
  }

  /**
   * Text buttons keep the 1.0 Custom style assets.
   */
  public function testCustomStyle(): void {
    $config = $this->config('webshare.settings');
    $config->set('appearance.display', 'label')->set('assets.css', FALSE)->set('assets.js', FALSE)->save();
    $this->assertSame([], $this->libraries('floating'));
    $config->set('assets.css', TRUE)->save();
    $this->assertSame(['webshare/floating'], $this->libraries('floating'));
  }

  /**
   * The 1.0 library names stay as aliases of the new ones.
   *
   * Loading them raises their deprecation notice.
   *
   * @group legacy
   */
  #[IgnoreDeprecations]
  public function testLegacyAliases(): void {
    $discovery = $this->container->get('library.discovery');
    $styles = $discovery->getLibraryByName('webshare', 'webshare-styles');
    $this->assertSame(['webshare/base', 'webshare/floating', 'webshare/inline', 'webshare/button'], $styles['dependencies']);
    $this->assertNotEmpty($styles['deprecated']);
    $script = $discovery->getLibraryByName('webshare', 'webshare-script');
    $this->assertSame(['webshare/behaviors'], $script['dependencies']);
  }
}
