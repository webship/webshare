<?php

namespace Drupal\Tests\webshare\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\user\Entity\Role;
use Drupal\user\RoleInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The Share button display without JavaScript, and the share page.
 *
 * The 1.0.x block plugin still uses the @Block annotation, deprecated in
 * Drupal 11.
 *
 * @group webshare
 * @group legacy
 */
#[Group('webshare')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class NoJsFallbackTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['node', 'block', 'webshare'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * A published article.
   *
   * @var \Drupal\node\NodeInterface
   */
  protected $node;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->drupalCreateContentType(['type' => 'article']);
    $this->node = $this->drupalCreateNode(['type' => 'article', 'title' => 'Shared article']);
    Role::load(RoleInterface::ANONYMOUS_ID)->grantPermission('access content')->save();
  }

  /**
   * By default the Share button display hides itself without JavaScript.
   */
  public function testHiddenByDefault(): void {
    $this->drupalPlaceBlock('webshare_block', ['region' => 'header', 'placement' => 'button']);
    $this->drupalPlaceBlock('webshare_block', ['region' => 'content', 'placement' => 'inline']);
    $this->drupalGet($this->node->toUrl());
    $html = $this->getSession()->getPage()->getContent();
    $this->assertSame(1, substr_count($html, ' webshare--no-js-hide"'));
    $this->assertStringContainsString('.webshare-block.webshare--no-js-hide{display:none!important}', $html);
    $this->assertStringNotContainsString('class="webshare__no-js-link"', $html);
    // The row in the content keeps its full no-script list.
    $this->assertStringContainsString('.webshare-block .webshare__list--more[hidden]{display:flex!important}', $html);
  }

  /**
   * The link setting shows one Share link to the share page.
   */
  public function testShareLink(): void {
    $this->drupalPlaceBlock('webshare_block', ['region' => 'header', 'placement' => 'button'] + ['no_js' => 'link']);
    $this->drupalGet($this->node->toUrl());
    $html = $this->getSession()->getPage()->getContent();
    $this->assertStringContainsString('webshare--no-js-link', $html);
    $this->assertMatchesRegularExpression('#<noscript><a class="webshare__no-js-link" href="([^"]+)">#', $html);
    preg_match('#<noscript><a class="webshare__no-js-link" href="([^"]+)">#', $html, $match);
    $href = html_entity_decode($match[1]);
    $this->assertStringContainsString('webshare/share?url=', $href);

    $this->drupalGet($this->getAbsoluteUrl($href));
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->linkExists('Back to Shared article');
    // Only the page's own links: the block does not share the share page.
    $this->assertSession()->elementsCount('css', 'nav.webshare-block', 1);
    $this->assertSession()->responseContains('<meta name="robots" content="noindex" />');
    $node_url = $this->node->toUrl()->setAbsolute()->toString();
    // The share links carry the shared page's address.
    $this->assertSession()->elementExists('css', 'nav.webshare--inline a[href*="' . rawurlencode($node_url) . '"]');
  }

  /**
   * The share page only offers pages of this site the visitor can open.
   */
  public function testSharePageRefusesOtherPages(): void {
    $this->drupalGet('webshare/share');
    $this->assertSession()->statusCodeEquals(404);
    $this->drupalGet('webshare/share', ['query' => ['url' => 'https://example.com/node/1']]);
    $this->assertSession()->statusCodeEquals(404);
    $this->drupalGet('webshare/share', ['query' => ['url' => $this->baseUrl . '/no/such/page']]);
    $this->assertSession()->statusCodeEquals(404);

    $private = $this->drupalCreateNode(['type' => 'article', 'status' => 0]);
    $this->drupalGet('webshare/share', ['query' => ['url' => $private->toUrl()->setAbsolute()->toString()]]);
    $this->assertSession()->statusCodeEquals(404);

    $this->drupalGet('webshare/share', ['query' => ['url' => $this->node->toUrl()->setAbsolute()->toString()]]);
    $this->assertSession()->statusCodeEquals(200);
  }
}
