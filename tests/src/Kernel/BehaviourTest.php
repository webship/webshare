<?php

namespace Drupal\Tests\webshare\Kernel;

use Drupal\Component\Utility\Html;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Popup and same-tab links, UTM, share text tokens, X hashtags and via.
 *
 * @group webshare
 */
#[Group('webshare')]
#[RunTestsInSeparateProcesses]
class BehaviourTest extends KernelTestBase {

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
    $this->config('system.site')->set('name', 'Webship')->save();
    $this->container->get('theme_installer')->install(['stark']);
    $this->config('system.theme')->set('default', 'stark')->save();
    $this->container->get('module_handler')->loadInclude('webshare', 'install');
    _webshare_migrate_default_platforms();
    $this->container->get('theme.registry')->reset();
  }

  /**
   * Renders the row and returns an XPath object.
   *
   * @return \DOMXPath
   *   The markup.
   */
  protected function renderRow(): \DOMXPath {
    Html::resetSeenIds();
    $build = $this->container->get('webshare.service')->build('https://example.com/node/1', 'node1', 'Hello', ['placement' => 'inline']);
    return new \DOMXPath(Html::load((string) $this->container->get('renderer')->renderInIsolation($build)));
  }

  /**
   * The link of a platform.
   *
   * @param \DOMXPath $xpath
   *   The markup.
   * @param string $class
   *   The item class.
   *
   * @return \DOMElement
   *   The link.
   */
  protected function link(\DOMXPath $xpath, string $class): \DOMElement {
    return $xpath->query("//li[contains(concat(' ', @class, ' '), ' $class ')]/a")->item(0);
  }

  /**
   * New tab by default, a small window or the same tab when chosen.
   */
  public function testOpen(): void {
    $link = $this->link($this->renderRow(), 'reddit');
    $this->assertSame('_blank', $link->getAttribute('target'));
    $this->assertFalse($link->hasAttribute('data-webshare-popup'));
    $this->assertStringContainsString('(opens in a new tab)', $link->textContent);

    $this->config('webshare.settings')->set('appearance.behaviour.open', 'popup')->save();
    $xpath = $this->renderRow();
    $link = $this->link($xpath, 'reddit');
    $this->assertTrue($link->hasAttribute('data-webshare-popup'));
    $this->assertStringContainsString('(opens in a new window)', $link->textContent);
    // Email is never a popup.
    $this->assertFalse($this->link($xpath, 'email')->hasAttribute('data-webshare-popup'));

    $this->config('webshare.settings')->set('appearance.behaviour.open', 'same_tab')->save();
    $link = $this->link($this->renderRow(), 'reddit');
    $this->assertFalse($link->hasAttribute('target'));
    $this->assertStringNotContainsString('opens in a new', $link->textContent);
  }

  /**
   * UTM parameters, tokens, hashtags and via.
   */
  public function testLinks(): void {
    $this->config('webshare.settings')
      ->set('appearance.url.utm.enabled', TRUE)
      ->set('appearance.text.title', '[site:name] shares')
      ->set('appearance.text.summary', 'Read it')
      ->set('appearance.x.hashtags', 'drupal')
      ->set('appearance.x.via', 'webshipco')
      ->save();
    $xpath = $this->renderRow();
    $page = 'https://example.com/node/1?utm_source=x&utm_medium=social&utm_campaign=webshare';
    $this->assertSame('https://x.com/intent/tweet?text=' . rawurlencode('Webship shares') . '&url=' . rawurlencode($page) . '&hashtags=drupal&via=webshipco', $this->link($xpath, 'x')->getAttribute('href'));
    $copy = $xpath->query('//button[contains(@class, "webshare-copy-url")]')->item(0);
    $this->assertStringContainsString('utm_source=copy', $copy->getAttribute('data-clipboard'));
    $nav = $xpath->query('//nav')->item(0);
    $this->assertSame('Read it', $nav->getAttribute('data-webshare-text'));
    $this->assertSame('Webship shares', $nav->getAttribute('data-webshare-title'));
  }

  /**
   * Without the settings the links and attributes are as before.
   */
  public function testDefaults(): void {
    $xpath = $this->renderRow();
    $this->assertSame('https://x.com/intent/tweet?text=Hello&url=' . rawurlencode('https://example.com/node/1'), $this->link($xpath, 'x')->getAttribute('href'));
    $this->assertFalse($xpath->query('//nav')->item(0)->hasAttribute('data-webshare-text'));
  }
}
