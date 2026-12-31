<?php

namespace Drupal\webshare;

/**
 * Interface for WebshareService.
 */
interface WebshareServiceInterface
{

  /**
   * Builds a renderable array of Social buttons.
   *
   * @param string $url
   *   Node url.
   * @param string $id
   *   Node entity type plus node id.
   * @param string $title
   *   (optional) The title of the shared page, for the platforms that take
   *   one.
   * @param array $options
   *   (optional) Display options:
   *   - placement: 'floating' (default), a bar on the edge of the window on
   *     wide screens and at the bottom of the screen on phones; 'button', a
   *     Share button that opens a menu of the links; or 'inline', a row of
   *     buttons where the element is placed; 'bottom_bar' or 'list'.
   *   - appearance: an appearance override for this placement; missing or
   *     empty keys inherit the Webshare settings.
   *
   * @return array
   *   Renderable build array.
   */
  public function build($url, $id, $title = '', array $options = []);

  /**
   * Determines if module is restricted to show or not on certain pages.
   *
   * @param string $view_mode
   *   Entity view mode.
   *
   * @return bool
   *   Returns TRUE or FALSE.
   */
  public function isRestricted($view_mode);
}
