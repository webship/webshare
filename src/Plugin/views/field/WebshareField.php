<?php

namespace Drupal\webshare\Plugin\views\field;

use Drupal\Core\Form\FormStateInterface;
use Drupal\webshare\AppearanceOverrideForm;
use Drupal\webshare\WebshareServiceInterface;
use Drupal\webshare\WebshareSettings;
use Drupal\views\Attribute\ViewsField;
use Drupal\views\Plugin\views\field\FieldPluginBase;
use Drupal\views\ResultRow;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Field handler to display Webshare buttons.
 *
 * @ingroup views_field_handlers
 *
 * @ViewsField("webshare_field")
 */
#[ViewsField('webshare_field')]
class WebshareField extends FieldPluginBase
{

  /**
   * The WebShare service.
   *
   * @var \Drupal\webshare\WebshareService
   */
    protected $shareService;

  /**
   * Constructs a WebshareField object.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\webshare\WebshareServiceInterface $share_service
   *   The module manager service.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, WebshareServiceInterface $share_service)
  {
      parent::__construct($configuration, $plugin_id, $plugin_definition);
      $this->shareService = $share_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition)
  {
      return new static(
          $configuration,
          $plugin_id,
          $plugin_definition,
          $container->get('webshare.service')
      );
  }

  /**
   * {@inheritdoc}
   */
  protected function defineOptions()
  {
      $options = parent::defineOptions();
      $options['placement'] = ['default' => 'inline'];
      $options['appearance'] = ['default' => []];
      return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function buildOptionsForm(&$form, FormStateInterface $form_state)
  {
      $form['placement'] = [
          '#type' => 'select',
          '#title' => $this->t('Display'),
          '#options' => [
              'inline' => $this->t('Row of buttons'),
              'list' => $this->t('Plain list'),
              'button' => $this->t('Share button with a menu'),
          ],
          '#default_value' => $this->options['placement'] ?? 'inline',
      ];
      $site = WebshareSettings::fromConfig(\Drupal::config('webshare.settings'));
      $form['appearance'] = (new AppearanceOverrideForm())->build($site, (array) ($this->options['appearance'] ?? []));
      parent::buildOptionsForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitOptionsForm(&$form, FormStateInterface $form_state)
  {
      $appearance = (array) $form_state->getValue(['options', 'appearance']);
      $form_state->setValue(['options', 'appearance'], (new AppearanceOverrideForm())->extract($appearance));
      parent::submitOptionsForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function query()
  {
      $this->ensureMyTable();
      $this->addAdditionalFields();
  }

  /**
   * {@inheritdoc}
   */
  public function render(ResultRow $values)
  {
      $node = $this->getEntity($values);
    if (!$node || $node->isNew()) {
        return '';
    }
      $url = $node->toUrl()->setAbsolute()->toString();
      $id = $node->getEntityTypeId() . $node->id();

      return $this->shareService->build($url, $id, $node->label(), [
          'placement' => $this->options['placement'] ?? 'inline',
          'appearance' => (array) ($this->options['appearance'] ?? []),
          'entity' => $node,
      ]);
  }
}
