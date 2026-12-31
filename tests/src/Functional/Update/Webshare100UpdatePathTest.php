<?php

namespace Drupal\Tests\webshare\Functional\Update;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Updates a site that has Webshare 1.0.0.
 *
 * Core's own update path from the fixture raises deprecations.
 *
 * @group webshare
 * @group legacy
 */
#[Group('webshare')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class Webshare100UpdatePathTest extends WebshareUpdatePathTestBase {

  /**
   * {@inheritdoc}
   */
  protected const FIXTURE = 'webshare-1.0.0.php';

  /**
   * The update runs cleanly and the share bars render as before.
   */
  public function testUpdate(): void {
    $this->runUpdatesIfAny();
    $this->assertNoPendingUpdates();
    $this->assertNoStatusReportProblem();

    $platforms = $this->container->get('database')
      ->select('webshare_platforms', 'wp')
      ->fields('wp', ['platform_id', 'weight'])
      ->execute()
      ->fetchAllKeyed();
    $this->assertCount(12, $platforms);
    // The 1.0.0 rows keep their weights.
    $this->assertSame(['facebook_share' => 0, 'x' => 1, 'linkedin' => 2, 'whatsapp' => 5, 'copy' => 6], array_map('intval', array_intersect_key($platforms, array_flip(['facebook_share', 'x', 'linkedin', 'whatsapp', 'copy']))));

    // The block and the legacy automatic placement on the article.
    $node = $this->createArticle();
    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->elementsCount('css', 'nav.webshare-block', 2);
    $this->assertBarWithClasses('webshare-block webshare--floating webshare--start webshare-left webshare--icons');
    $this->assertSession()->elementTextEquals('css', 'nav.webshare-block h2.webshare__title', 'Share');
    $this->assertLinkedInLink($node);
    $this->assertSession()->elementExists('css', 'nav.webshare-block a[href^="https://x.com/intent/tweet?"]');

    // The Views field renders an inline row.
    $this->drupalGet('webshare-test');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->elementExists('css', '.views-row nav.webshare-block.webshare--inline');

    // The settings moved to the appearance format.
    $config = $this->config('webshare.settings');
    $this->assertSame('start', $config->get('appearance.floating.edge'));
    $this->assertTrue($config->get('appearance.title.display'));
    $this->assertNull($config->get('style'));
    $this->assertNull($config->get('alignment'));
    $this->assertSame('weight', $this->config('core.entity_view_display.node.article.default')->get('third_party_settings.webshare.position'));

    // A deploy that imports the old exported settings after the update: the
    // page is the same and the status report says what to do.
    $this->drupalGet($node->toUrl());
    $after = $this->getSession()->getPage()->find('css', 'nav.webshare-block')->getOuterHtml();
    $legacy = $this->config('webshare.settings')->getRawData();
    unset($legacy['appearance'], $legacy['assets']);
    $this->config('webshare.settings')->setData($legacy + [
      'title' => 'Share',
      'display_title' => 1,
      'style' => 'webshare',
      'include_css' => 'include_css',
      'include_js' => 'include_js',
      'alignment' => 'left',
      'native_share' => 1,
      'more_platforms' => ['facebook_share', 'whatsapp', 'telegram', 'threads'],
      'mobile_platforms' => ['linkedin', 'x', 'copy'],
    ])->save();
    $this->drupalGet($node->toUrl());
    $this->assertSame($after, $this->getSession()->getPage()->find('css', 'nav.webshare-block')->getOuterHtml());
    $this->drupalLogin($this->rootUser);
    $this->drupalGet('admin/reports/status');
    $this->assertSession()->pageTextContains('The Webshare settings are still in the 1.0 format');
  }
}
