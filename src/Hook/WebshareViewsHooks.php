<?php

declare(strict_types=1);

namespace Drupal\webshare\Hook;

use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Views hook implementations for Webshare.
 */
class WebshareViewsHooks {
  use StringTranslationTrait;

  public function __construct(
      protected ModuleHandlerInterface $moduleHandler,
  ) {
  }

  /**
   * Implements hook_views_data().
   */
  #[Hook('views_data')]
  public function viewsData(): array {
    $data = [];
    $data['node']['webshare_field'] = [
      'title' => $this->t('Webshare'),
      'help' => $this->t('Buttons provided by the Webshare service.'),
      'field' => [
        'id' => 'webshare_field',
        'help' => $this->t('Show Webshare module for a particular node.'),
      ],
    ];
    if ($this->moduleHandler->moduleExists('commerce_product')) {
      $data['commerce_product']['webshare_field'] = [
        'title' => $this->t('Webshare'),
        'help' => $this->t('Buttons provided by the Webshare service.'),
        'field' => [
          'id' => 'webshare_field',
          'help' => $this->t('Show Webshare module for a particular product.'),
        ],
      ];
    }
    return $data;
  }
}
