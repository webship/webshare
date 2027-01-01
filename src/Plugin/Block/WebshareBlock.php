<?php

namespace Drupal\webshare\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Plugin\Context\ContextDefinition;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\path_alias\AliasManagerInterface;
use Drupal\webshare\AppearanceOverrideForm;
use Drupal\webshare\WebshareServiceInterface;
use Drupal\webshare\WebshareSettings;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a 'Webshare' Block.
 *
 * In Layout Builder, map the optional Entity context to the content, and the
 * block shares that entity. Without a mapping it shares the current page.
 *
 * @Block(
 *   id = "webshare_block",
 *   admin_label = @Translation("Webshare Block"),
 *   context_definitions = {
 *     "entity" = @ContextDefinition("entity", label = @Translation("Entity"), required = FALSE)
 *   }
 * )
 */
#[Block(
    id: 'webshare_block',
    admin_label: new TranslatableMarkup('Webshare Block'),
    context_definitions: [
        'entity' => new ContextDefinition('entity', new TranslatableMarkup('Entity'), FALSE),
    ],
)]
class WebshareBlock extends BlockBase implements ContainerFactoryPluginInterface
{

  /**
   * The WebShare service.
   *
   * @var \Drupal\webshare\WebshareServiceInterface
   */
    protected $shareService;

  /**
   * The path alias manager.
   *
   * @var \Drupal\path_alias\AliasManagerInterface
   */
    protected $aliasManager;

  /**
   * The current route match.
   *
   * @var \Drupal\Core\Routing\RouteMatchInterface|null
   */
    protected $routeMatch;

  /**
   * Constructs an WebshareBlock object.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\webshare\WebshareServiceInterface $share_service
   *   The module manager service.
   * @param \Drupal\path_alias\AliasManagerInterface $alias_manager
   *   The path alias manager.
   * @param \Drupal\Core\Routing\RouteMatchInterface|null $route_match
   *   (optional) The current route match.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, WebshareServiceInterface $share_service, AliasManagerInterface $alias_manager, ?RouteMatchInterface $route_match = null)
  {
      parent::__construct($configuration, $plugin_id, $plugin_definition);
      $this->shareService = $share_service;
      $this->aliasManager = $alias_manager;
      $this->routeMatch = $route_match;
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
          $container->get('webshare.service'),
          $container->get('path_alias.manager'),
          $container->get('current_route_match')
      );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration()
  {
      return ['placement' => 'floating', 'appearance' => []] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state)
  {
      $form['placement'] = [
          '#type' => 'radios',
          '#title' => $this->t('Display'),
          '#options' => [
              'floating' => $this->t('Floating bar: on the edge of the window on wide screens, at the bottom of the screen on phones'),
              'button' => $this->t('Share button: opens a menu of the links, or the device share sheet on phones'),
              'inline' => $this->t('Row of buttons where the block is placed'),
              'bottom_bar' => $this->t('Bar at the bottom of the screen, at every width'),
              'list' => $this->t('Plain list, for a footer or a sidebar'),
          ],
          '#default_value' => $this->configuration['placement'] ?? 'floating',
      ];
      $site = WebshareSettings::fromConfig(\Drupal::config('webshare.settings'));
      $form['appearance'] = (new AppearanceOverrideForm())->build($site, (array) ($this->configuration['appearance'] ?? []));
      return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state)
  {
      $this->configuration['placement'] = $form_state->getValue('placement');
      $this->configuration['appearance'] = (new AppearanceOverrideForm())->extract((array) $form_state->getValue('appearance'));
  }

  /**
   * {@inheritdoc}
   */
  public function build()
  {
      // The share page has its own links; a block there would share the
      // share page itself.
    if ($this->routeMatch && $this->routeMatch->getRouteName() === 'webshare.share') {
        return [];
    }
      $entity = $this->getContextEntity();
    if ($entity) {
        return $this->shareService->build($entity->toUrl()->setAbsolute()->toString(), $entity->getEntityTypeId() . $entity->id(), (string) $entity->label(), [
            'placement' => $this->configuration['placement'] ?? 'floating',
            'appearance' => (array) ($this->configuration['appearance'] ?? []),
            'entity' => $entity,
        ]);
    }
      $url = Url::fromRoute('<current>');
      $id = str_replace('/', '', $this->aliasManager->getPathByAlias($url->toString()));

      return $this->shareService->build($url->setAbsolute()->toString(), $id, $this->getShareTitle(), [
          'placement' => $this->configuration['placement'] ?? 'floating',
          'appearance' => (array) ($this->configuration['appearance'] ?? []),
          'entity' => $this->getRouteEntity(),
      ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheContexts()
  {
      // The share links point at the page being viewed.
      return Cache::mergeContexts(parent::getCacheContexts(), ['url.path', 'url.site']);
  }

  /**
   * The entity of the optional context, when it is mapped and can be shared.
   *
   * @return \Drupal\Core\Entity\EntityInterface|null
   *   The entity, or NULL.
   */
  protected function getContextEntity()
  {
    try {
        $entity = $this->getContextValue('entity');
    } catch (\Exception $e) {
        return null;
    }
      return $entity instanceof EntityInterface && !$entity->isNew() && $entity->hasLinkTemplate('canonical') ? $entity : null;
  }

  /**
   * The title of the entity on the current page, if there is one.
   *
   * @return string
   *   The title, or an empty string.
   */
  protected function getShareTitle()
  {
      $entity = $this->getRouteEntity();
      return $entity ? (string) $entity->label() : '';
  }

  /**
   * The entity of the current route, if there is one.
   *
   * @return \Drupal\Core\Entity\EntityInterface|null
   *   The entity, or NULL.
   */
  protected function getRouteEntity()
  {
    if (!$this->routeMatch) {
        return null;
    }
    foreach ($this->routeMatch->getParameters() as $parameter) {
      if ($parameter instanceof EntityInterface) {
          return $parameter;
      }
    }
      return null;
  }
}
