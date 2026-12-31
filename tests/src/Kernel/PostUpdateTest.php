<?php

namespace Drupal\Tests\webshare\Kernel;

use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\NodeType;
use Drupal\Tests\SchemaCheckTestTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The 1.1 post updates.
 *
 * @group webshare
 */
#[Group('webshare')]
#[RunTestsInSeparateProcesses]
class PostUpdateTest extends KernelTestBase {
  use SchemaCheckTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'node',
    'field',
    'text',
    'filter',
    'path_alias',
    'webshare',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('webshare', ['webshare_platforms']);
    $this->installConfig(['webshare']);
    $this->container->get('module_handler')->loadInclude('webshare', 'php', 'webshare.post_update');
    foreach (['article', 'page'] as $type) {
      NodeType::create(['type' => $type, 'name' => ucfirst($type)])->save();
    }
  }

  /**
   * Runs the display post update to the end.
   */
  protected function runLocationToDisplay(): string {
    $sandbox = [];
    do {
      $message = (string) webshare_post_update_1_1_location_to_display($sandbox);
    } while (isset($sandbox['#finished']) && $sandbox['#finished'] < 1);
    return $message;
  }

  /**
   * Displays that show the legacy field are marked, the others left alone.
   */
  public function testLocationToDisplay(): void {
    $this->config('webshare.settings')
      ->set('location', 'content')
      ->set('content_types', ['article' => 'article', 'page' => '0'])
      ->save();
    // Clear the extra field cache so the Webshare field exists.
    $this->container->get('entity_field.manager')->clearCachedFieldDefinitions();
    foreach (['article', 'page'] as $type) {
      EntityViewDisplay::create([
        'targetEntityType' => 'node',
        'bundle' => $type,
        'mode' => 'default',
        'status' => TRUE,
      ])->setComponent('webshare', ['weight' => 100, 'region' => 'content'])->save();
    }

    $this->runLocationToDisplay();
    $article = EntityViewDisplay::load('node.article.default');
    $this->assertSame('weight', $article->getThirdPartySetting('webshare', 'position'));
    $this->assertSame([], $article->getThirdPartySetting('webshare', 'appearance'));
    $this->assertConfigSchemaByName('core.entity_view_display.node.article.default');
    $this->assertNull(EntityViewDisplay::load('node.page.default')->getThirdPartySetting('webshare', 'position'));

    // Running it again changes nothing.
    $this->runLocationToDisplay();
    $this->assertSame($article->toArray(), EntityViewDisplay::load('node.article.default')->toArray());
  }

  /**
   * Without the legacy placement nothing is touched.
   */
  public function testNoLocation(): void {
    $this->assertStringContainsString('nothing', $this->runLocationToDisplay());
  }

  /**
   * The schema post update completes old settings.
   */
  public function testCompleteSchema(): void {
    $this->config('webshare.settings')
      ->clear('share_icon')
      ->set('collapsible', 1)
      ->set('per_entity', 0)
      ->save();
    webshare_post_update_1_1_complete_schema();
    $config = $this->config('webshare.settings');
    $this->assertSame(['image' => 'share-icon.svg', 'alt' => 'Share icon'], $config->get('share_icon'));
    $this->assertNull($config->get('collapsible'));
    $this->assertStringContainsString('already', (string) webshare_post_update_1_1_complete_schema());
    $this->assertConfigSchemaByName('webshare.settings');
  }
}
