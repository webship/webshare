<?php

namespace Drupal\Tests\webshare\Functional\Update;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Updates a site that has Webshare 1.0.x at dd35dda4.
 *
 * Core's own update path from the fixture raises deprecations.
 *
 * @group webshare
 * @group legacy
 */
#[Group('webshare')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class Webshare10xUpdatePathTest extends WebshareUpdatePathTestBase {

  /**
   * {@inheritdoc}
   */
  protected const FIXTURE = 'webshare-1.0.x-dd35dda4.php';

  /**
   * The update runs cleanly and the Share button renders as before.
   */
  public function testUpdate(): void {
    $this->runUpdatesIfAny();
    $this->assertNoPendingUpdates();
    $this->assertNoStatusReportProblem();

    $this->assertSame(12, (int) $this->container->get('database')
      ->select('webshare_platforms')
      ->countQuery()
      ->execute()
      ->fetchField());

    $node = $this->createArticle();
    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->elementsCount('css', 'nav.webshare-block', 1);
    $this->assertBarWithClasses('webshare-block webshare--button webshare--end webshare-right webshare--icons webshare--no-js-hide');
    $this->assertSession()->elementNotExists('css', 'nav.webshare-block h2.webshare__title');
    $this->assertSession()->elementExists('css', 'nav.webshare-block button.webshare__toggle');
    $this->assertSession()->elementExists('css', 'nav.webshare-block .webshare__list--more a[href^="https://wa.me/"]');
    $this->assertLinkedInLink($node);

    $this->drupalGet('webshare-test');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->elementExists('css', '.views-row nav.webshare-block.webshare--inline');

    // The settings moved to the appearance format, same values.
    $config = $this->config('webshare.settings');
    $this->assertSame('end', $config->get('appearance.floating.edge'));
    $this->assertFalse($config->get('appearance.title.display'));
    $this->assertSame(['facebook_share', 'whatsapp', 'telegram', 'threads'], $config->get('appearance.more.platforms'));
    $this->assertNull($config->get('more_platforms'));
  }
}
