<?php

namespace Drupal\Tests\webshare\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Checks the per-entity setting on the node form.
 *
 * @group webshare
 */
#[Group('webshare')]
#[RunTestsInSeparateProcesses]
class EntityFormAlterTest extends KernelTestBase {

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
    NodeType::create(['type' => 'article', 'name' => 'Article'])->save();
  }

  /**
   * Builds the Webshare part of the node form for a new article.
   *
   * @return array
   *   The altered form.
   */
  protected function alterForm(): array {
    $node = Node::create(['type' => 'article', 'title' => 'Hello']);
    $form_object = $this->container->get('entity_type.manager')
      ->getFormObject('node', 'default')
      ->setEntity($node);
    $form_state = (new FormState())->setFormObject($form_object);
    $form = [];
    webshare_inject_into_entity_forms($form, $form_state);
    return $form;
  }

  /**
   * Per-entity on with no content types set gives no error and no element.
   */
  public function testMissingContentTypes(): void {
    $this->config('webshare.settings')
      ->set('per_entity', 1)
      ->clear('content_types')
      ->save();
    $this->assertArrayNotHasKey('webshare', $this->alterForm());
  }

  /**
   * Per-entity on for an enabled content type adds the element.
   */
  public function testEnabledContentType(): void {
    $this->config('webshare.settings')
      ->set('per_entity', 1)
      ->set('content_types', ['article' => 'article'])
      ->save();
    $this->assertArrayHasKey('webshare', $this->alterForm());
  }
}
