<?php

namespace Drupal\webshare\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Path\PathValidatorInterface;
use Drupal\Core\Url;
use Drupal\webshare\WebshareServiceInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A small page with the share links of one page of this site.
 *
 * The Share button display links here when JavaScript is off. Only pages of
 * this site that the visitor can open are offered; the title comes from the
 * page itself, never from the query string.
 */
class SharePageController extends ControllerBase {

  /**
   * Constructs a SharePageController object.
   *
   * @param \Drupal\webshare\WebshareServiceInterface $shareService
   *   The Webshare service.
   * @param \Drupal\Core\Path\PathValidatorInterface $pathValidator
   *   The path validator.
   */
  public function __construct(
      protected WebshareServiceInterface $shareService,
      protected PathValidatorInterface $pathValidator,
  ) {
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
        $container->get('webshare.service'),
        $container->get('path.validator'),
    );
  }

  /**
   * Builds the share page.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request; its url query argument is the page to share.
   *
   * @return array
   *   A render array.
   */
  public function page(Request $request) {
    $url = $request->query->get('url');
    $base = $request->getSchemeAndHttpHost() . $request->getBasePath();
    if (!is_string($url) || ($url !== $base && !str_starts_with($url, $base . '/'))) {
      throw new NotFoundHttpException();
    }
    $path = substr($url, strlen($base)) ?: '/';
    $page = $this->pathValidator->getUrlIfValid($path);
    if (!$page || !$page->isRouted()) {
      throw new NotFoundHttpException();
    }

    $cache = new CacheableMetadata();
    $cache->addCacheContexts(['url.query_args:url', 'user.permissions']);
    $label = '';
    foreach ($page->getRouteParameters() as $type => $id) {
      if ($this->entityTypeManager()->hasDefinition($type) && ($entity = $this->entityTypeManager()->getStorage($type)->load($id)) instanceof EntityInterface) {
        $label = (string) $entity->label();
        $cache->addCacheableDependency($entity);
        break;
      }
    }

    $build = [
      'back' => [
        '#type' => 'link',
        '#title' => $label !== '' ? $this->t('Back to @title', ['@title' => $label]) : $this->t('Back to the page'),
        '#url' => Url::fromUri($url),
        '#prefix' => '<p class="webshare-page__back">',
        '#suffix' => '</p>',
      ],
      'share' => $this->shareService->build($url, 'share-page', $label, ['placement' => 'inline']),
    ];
    $build['#attached']['html_head'][] = [
      [
        '#tag' => 'meta',
        '#attributes' => ['name' => 'robots', 'content' => 'noindex'],
      ],
      'webshare_share_page_robots',
    ];
    $cache->applyTo($build);
    return $build;
  }
}
