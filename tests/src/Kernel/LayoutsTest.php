<?php

namespace Drupal\Tests\webshare\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The bottom bar and list layouts, the offset, breakpoints and mobile modes.
 *
 * @group webshare
 */
#[Group('webshare')]
#[RunTestsInSeparateProcesses]
class LayoutsTest extends KernelTestBase {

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
   *   The layout.
   *
   * @return array
   *   The build array, the share bar element and an XPath object.
   */
  protected function renderBar(string $placement): array {
    Html::resetSeenIds();
    $build = $this->container->get('webshare.service')->build('https://example.com/node/1', 'node1', 'Hello', ['placement' => $placement]);
    $dom = Html::load((string) $this->container->get('renderer')->renderInIsolation($build));
    return [$build, $dom->getElementsByTagName('nav')->item(0), new \DOMXPath($dom)];
  }

  /**
   * The bottom bar layout has its own class and library.
   */
  public function testBottomBar(): void {
    [$build, $nav] = $this->renderBar('bottom_bar');
    $this->assertStringContainsString('webshare--bottom-bar', $nav->getAttribute('class'));
    $this->assertSame(['webshare/bottom-bar', 'webshare/behaviors'], $build['#attached']['library']);
  }

  /**
   * The list has every link, no More button and no native Share button.
   */
  public function testList(): void {
    [$build, $nav, $xpath] = $this->renderBar('list');
    $this->assertStringContainsString('webshare--list', $nav->getAttribute('class'));
    $this->assertSame(['webshare/list', 'webshare/behaviors'], $build['#attached']['library']);
    $this->assertSame(0, $xpath->query('//*[contains(@class, "webshare__more")]')->length);
    $this->assertSame(0, $xpath->query('//*[contains(@class, "webshare-native")]')->length);
    $this->assertSame(12, $xpath->query('//li[contains(@class, "webshare__item")]')->length);

    $this->config('webshare.settings')->set('appearance.list.direction', 'column')->save();
    [, $nav] = $this->renderBar('list');
    $this->assertStringContainsString('webshare--list-column', $nav->getAttribute('class'));
  }

  /**
   * The default floating bar has no offset, breakpoint or mode markup.
   */
  public function testFloatingDefaults(): void {
    [$build, $nav, $xpath] = $this->renderBar('floating');
    $this->assertFalse($nav->hasAttribute('style'));
    $this->assertFalse($nav->hasAttribute('data-webshare-breakpoint'));
    $this->assertSame(0, $xpath->query('//*[contains(@class, "webshare__fab")]')->length);
    $this->assertNotContains('webshare/breakpoints', $build['#attached']['library']);
  }

  /**
   * The offset, the breakpoint and the mobile modes.
   */
  public function testFloatingOptions(): void {
    $config = $this->config('webshare.settings');
    $config->set('appearance.floating.offset', 30)->set('appearance.mobile.breakpoint', 'md')->save();
    [$build, $nav] = $this->renderBar('floating');
    $this->assertSame('--webshare-offset: 30%', $nav->getAttribute('style'));
    $this->assertSame('768', $nav->getAttribute('data-webshare-breakpoint'));
    $this->assertStringContainsString('webshare--bp-md', $nav->getAttribute('class'));
    $this->assertContains('webshare/breakpoints', $build['#attached']['library']);

    foreach (['same', 'hidden', 'button'] as $mode) {
      $config->set('appearance.mobile.mode', $mode)->save();
      [$build, $nav, $xpath] = $this->renderBar('floating');
      $this->assertStringContainsString('webshare--mobile-' . $mode, $nav->getAttribute('class'));
      $this->assertSame($mode === 'button' ? 1 : 0, $xpath->query('//button[contains(@class, "webshare__fab")][@aria-controls]')->length, $mode);
    }

    // The options only apply to the floating bar.
    [$build, $nav] = $this->renderBar('inline');
    $this->assertFalse($nav->hasAttribute('style'));
    $this->assertStringNotContainsString('webshare--bp-', $nav->getAttribute('class'));
    $this->assertNotContains('webshare/breakpoints', $build['#attached']['library']);
  }
}
