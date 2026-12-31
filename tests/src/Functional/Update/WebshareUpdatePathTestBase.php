<?php

namespace Drupal\Tests\webshare\Functional\Update;

use Drupal\FunctionalTests\Update\UpdatePathTestBase;
use Drupal\node\NodeInterface;

/**
 * Shared steps of the Webshare update path tests.
 */
abstract class WebshareUpdatePathTestBase extends UpdatePathTestBase {

  /**
   * The Webshare fixture on top of the core fixture.
   */
  protected const FIXTURE = '';

  /**
   * {@inheritdoc}
   */
  protected function setDatabaseDumpFiles() {
    $core = DRUPAL_ROOT . '/core/modules/system/tests/fixtures/update/';
    foreach (['drupal-11.3.0.bare.standard.php.gz', 'drupal-10.3.0.bare.standard.php.gz'] as $file) {
      if (file_exists($core . $file)) {
        $this->databaseDumpFiles = [
          $core . $file,
          __DIR__ . '/../../../fixtures/update/' . static::FIXTURE,
        ];
        return;
      }
    }
    $this->markTestSkipped('No core update fixture of a bare Standard site.');
  }

  /**
   * Runs the pending updates, or rebuilds the caches when there are none.
   */
  protected function runUpdatesIfAny(): void {
    require_once $this->root . '/core/includes/update.inc';
    drupal_load_updates();
    $pending = FALSE;
    foreach (update_get_update_list() as $updates) {
      $pending = $pending || !empty($updates['pending']);
    }
    foreach ($this->container->get('update.post_update_registry')->getPendingUpdateInformation() as $updates) {
      $pending = $pending || !empty($updates['pending']);
    }
    if ($pending) {
      $this->runUpdates();
      return;
    }
    drupal_flush_all_caches();
    $this->rebuildContainer();
  }

  /**
   * Checks that update.php has nothing left to do.
   */
  protected function assertNoPendingUpdates(): void {
    $this->writeSettings([
      'settings' => [
        'update_free_access' => (object) ['value' => TRUE, 'required' => TRUE],
      ],
    ]);
    $this->drupalGet($this->updateUrl);
    $this->updateRequirementsProblem();
    $this->clickLink('Continue');
    $this->assertSession()->pageTextContains('No pending updates.');
  }

  /**
   * Checks that the status report has no Webshare warning or error.
   */
  protected function assertNoStatusReportProblem(): void {
    $this->drupalLogin($this->rootUser);
    $this->drupalGet('admin/reports/status');
    $this->assertSession()->statusCodeEquals(200);
    foreach ($this->cssSelect('.system-status-report__entry--warning, .system-status-report__entry--error, .color-warning, .color-error') as $entry) {
      $this->assertStringNotContainsStringIgnoringCase('webshare', $entry->getText());
    }
    $this->drupalLogout();
  }

  /**
   * Creates a published article.
   *
   * @return \Drupal\node\NodeInterface
   *   The article.
   */
  protected function createArticle(): NodeInterface {
    return $this->drupalCreateNode([
      'type' => 'article',
      'title' => 'Share this article',
      'status' => 1,
    ]);
  }

  /**
   * Checks that one share bar on the page has exactly these classes.
   *
   * @param string $classes
   *   The value of the class attribute.
   */
  protected function assertBarWithClasses(string $classes): void {
    $found = [];
    foreach ($this->cssSelect('nav.webshare-block') as $bar) {
      $found[] = $bar->getAttribute('class');
    }
    $this->assertContains($classes, $found, 'Share bars found: ' . implode(' | ', $found));
  }

  /**
   * Checks that the page links to LinkedIn with the URL of the entity.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The shared entity.
   */
  protected function assertLinkedInLink(NodeInterface $node): void {
    $url = $node->toUrl()->setAbsolute()->toString();
    $this->assertSession()->elementExists('css', 'nav.webshare-block a[href="https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($url) . '"]');
  }
}
