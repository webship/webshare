<?php

namespace Drupal\Tests\webshare\Kernel;

use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The Webshare field per bundle and view mode, and the block entity context.
 *
 * @group webshare
 */
#[Group('webshare')]
#[RunTestsInSeparateProcesses]
class PseudoFieldTest extends KernelTestBase {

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
    'block',
    'webshare',
  ];

  /**
   * The article.
   *
   * @var \Drupal\node\NodeInterface
   */
  protected $node;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('path_alias');
    $this->installSchema('webshare', ['webshare_platforms']);
    $this->installConfig(['system', 'node', 'filter', 'webshare']);
    $this->container->get('module_handler')->loadInclude('webshare', 'install');
    _webshare_migrate_default_platforms();
    NodeType::create(['type' => 'article', 'name' => 'Article'])->save();
    $this->container->get('router.builder')->rebuild();
    $this->node = Node::create(['type' => 'article', 'title' => 'Share me', 'status' => 1]);
    $this->node->save();
  }

  /**
   * Builds the full view of the article.
   *
   * @return array
   *   The build array.
   */
  protected function view(): array {
    $this->container->get('entity_type.manager')->getStorage('node')->resetCache();
    $builder = $this->container->get('entity_type.manager')->getViewBuilder('node');
    $node = Node::load($this->node->id());
    return $builder->build($builder->view($node, 'default'));
  }

  /**
   * Saves the article display with the field and these settings.
   *
   * @param array|null $settings
   *   The Webshare third-party settings, or NULL for none.
   */
  protected function display(?array $settings): void {
    $display = EntityViewDisplay::load('node.article.default') ?? EntityViewDisplay::create([
      'targetEntityType' => 'node',
      'bundle' => 'article',
      'mode' => 'default',
      'status' => TRUE,
    ]);
    $display->setComponent('webshare', ['weight' => 7, 'region' => 'content']);
    foreach (['position', 'appearance'] as $key) {
      $display->unsetThirdPartySetting('webshare', $key);
    }
    foreach ($settings ?? [] as $key => $value) {
      $display->setThirdPartySetting('webshare', $key, $value);
    }
    $display->save();
  }

  /**
   * The field exists for every node bundle and is hidden by default.
   */
  public function testExtraField(): void {
    $extra = $this->container->get('entity_field.manager')->getExtraFields('node', 'article');
    $this->assertArrayHasKey('webshare', $extra['display']);
    $this->assertFalse($extra['display']['webshare']['visible']);
  }

  /**
   * The field renders only with its settings, at its position.
   */
  public function testRender(): void {
    // A field left in a display by an older release renders nothing new.
    $this->display(NULL);
    $this->assertArrayNotHasKey('webshare', $this->view());

    $this->display(['position' => 'weight', 'appearance' => []]);
    $build = $this->view();
    $this->assertSame(7, $build['webshare']['#weight']);
    // Without a layout override the field uses the site layout.
    $this->assertSame('floating', $build['webshare']['#placement']);
    $this->assertSame($this->node->toUrl()->setAbsolute()->toString(), $build['webshare']['#share_url']);
    $this->assertSame('Share me', $build['webshare']['#share_title']);

    $this->display(['position' => 'top', 'appearance' => ['layout' => 'list', 'shape' => 'circle']]);
    $build = $this->view();
    $this->assertSame(-1000, $build['webshare']['#weight']);
    $this->assertSame('list', $build['webshare']['#placement']);
    $this->assertContains('webshare--shape-circle', $build['webshare']['#attributes']['class']);

    $this->display(['position' => 'bottom', 'appearance' => []]);
    $this->assertSame(1000, $this->view()['webshare']['#weight']);
  }

  /**
   * With the legacy automatic placement the new field stays out of the way.
   */
  public function testLegacyLocation(): void {
    $this->display(['position' => 'top', 'appearance' => []]);
    $this->config('webshare.settings')
      ->set('location', 'content')
      ->set('content_types', ['article' => '0'])
      ->save();
    $this->assertArrayNotHasKey('webshare', $this->view());
  }

  /**
   * The block shares the entity of its context, when it is mapped.
   */
  public function testBlockContext(): void {
    $block = $this->container->get('plugin.manager.block')->createInstance('webshare_block', ['placement' => 'inline']);
    $block->setContextValue('entity', $this->node);
    $build = $block->build();
    $this->assertSame($this->node->toUrl()->setAbsolute()->toString(), $build['#share_url']);
    $this->assertSame('Share me', $build['#share_title']);
    $this->assertSame('inline', $build['#placement']);
  }
}
