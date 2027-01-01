<?php

namespace Drupal\webshare\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Database\Connection;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\webshare\WebshareSettings;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a settings form for Webshare module.
 */
class WebshareConfigForm extends ConfigFormBase
{

  /**
   * The render cache.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface
   */
    protected $renderCache;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
    protected $database;

  /**
   * The time service.
   *
   * @var \Drupal\Component\Datetime\TimeInterface
   */
    protected $time;

  /**
   * Constructs a WebshareConfigForm object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The factory for configuration objects.
   * @param \Drupal\Core\Config\TypedConfigManagerInterface $typed_config
   *   The typed config manager.
   * @param \Drupal\Core\Cache\CacheBackendInterface $render_cache
   *   The render cache.
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Component\Datetime\TimeInterface $time
   *   The time service.
   */
  public function __construct(ConfigFactoryInterface $config_factory, TypedConfigManagerInterface $typed_config, CacheBackendInterface $render_cache, Connection $database, TimeInterface $time)
  {
      parent::__construct($config_factory, $typed_config);
      $this->renderCache = $render_cache;
      $this->database = $database;
      $this->time = $time;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container)
  {
      return new static(
          $container->get('config.factory'),
          $container->get('config.typed'),
          $container->get('cache.render'),
          $container->get('database'),
          $container->get('datetime.time')
      );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId()
  {
      return 'webshare.config_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames()
  {
      return ['webshare.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state)
  {
      $form['#attached']['library'][] = 'webshare/webshare-admin';

      $config = $this->config('webshare.settings');
      $settings = WebshareSettings::fromConfig($config);

    // Platform management section with horizontal tabs
      $form['platforms'] = [
      '#type' => 'horizontal_tabs',
      '#title' => $this->t('Social Media Platforms'),
      '#weight' => -10,
      ];

      // General settings tab
      $form['general'] = [
      '#type' => 'details',
      '#title' => $this->t('General Settings'),
      '#group' => 'platforms',
      '#weight' => -5,
      ];

      $form['general']['title'] = [
      '#type' => 'container',
      '#attributes' => [
      'class' => [
        'clearfix',
      ],
      ],
      ];
      $form['general']['title']['title_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Title'),
      '#default_value' => $settings->get('title.text'),
      '#description' => $this->t('The title displayed above the sharing buttons.'),
      ];
      $form['general']['title']['display_title'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Display title'),
      '#default_value' => (int) $settings->get('title.display'),
      ];

      // Platform management tab
      $form['platform_management'] = [
      '#type' => 'details',
      '#title' => $this->t('Manage Platforms'),
      '#group' => 'platforms',
      '#weight' => 0,
      ];

      // Get platforms from database (with error handling)
      $platforms = [];
      try {
        if ($this->database->schema()->tableExists('webshare_platforms')) {
            $platforms = $this->getPlatforms();
        }
      } catch (\Exception $e) {
        // If database access fails, use empty array
          $platforms = [];
      }

      $form['platform_management']['platforms_intro'] = [
      '#markup' => '<div class="platforms-management-intro">' .
      '<p>' . $this->t('Drag to reorder platforms, or use the operations to edit or delete them.') . '</p>' .
      '</div>',
      ];

      $form['platform_management']['platforms_table'] = [
      '#type' => 'table',
      '#header' => [
      $this->t('Platform'),
      $this->t('Enabled'),
      $this->t('Weight'),
      $this->t('Operations'),
      ],
      '#empty' => $this->t('No platforms configured.'),
      '#tabledrag' => [
      [
        'action' => 'order',
        'relationship' => 'sibling',
        'group' => 'platform-weight',
      ],
      ],
      ];

      foreach ($platforms as $platform) {
          $id = $platform->platform_id;
          $form['platform_management']['platforms_table'][$id]['#attributes']['class'][] = 'draggable';
          $form['platform_management']['platforms_table'][$id]['#weight'] = $platform->weight;

          $form['platform_management']['platforms_table'][$id]['info'] = [
          '#type' => 'container',
          '#attributes' => ['class' => ['platform-info']],
          ];
          $form['platform_management']['platforms_table'][$id]['info']['name'] = [
          '#markup' => '<strong>' . $this->t($platform->name) . '</strong>',
          ];
          $form['platform_management']['platforms_table'][$id]['info']['description'] = [
          '#markup' => '<div class="platform-description">' . $this->t($platform->title) . '</div>',
          ];

          $form['platform_management']['platforms_table'][$id]['enabled'] = [
          '#type' => 'checkbox',
          '#title' => $this->t('Enabled'),
          '#title_display' => 'invisible',
          '#default_value' => $platform->enabled,
          '#parents' => ['platforms_data', $id, 'enabled'],
          ];

          $form['platform_management']['platforms_table'][$id]['weight'] = [
          '#type' => 'weight',
          '#title' => $this->t('Weight'),
          '#title_display' => 'invisible',
          '#default_value' => $platform->weight,
          '#delta' => 50,
          '#attributes' => ['class' => ['platform-weight']],
          '#parents' => ['platforms_data', $id, 'weight'],
          ];

          $operations = [];
          $operations['edit'] = [
          'title' => $this->t('Edit'),
          'url' => Url::fromRoute('webshare.platform_edit', ['platform_id' => $id]),
          'attributes' => [
          'class' => ['use-ajax'],
          'data-dialog-type' => 'modal',
          'data-dialog-options' => '{"width":700,"height":600}',
          ],
          ];
          $operations['delete'] = [
          'title' => $this->t('Delete'),
          'url' => Url::fromRoute('webshare.platform_delete', ['platform_id' => $id]),
          'attributes' => ['class' => ['use-ajax'], 'data-dialog-type' => 'modal'],
          ];

          $form['platform_management']['platforms_table'][$id]['operations'] = [
          '#type' => 'operations',
          '#links' => $operations,
          ];
      }

      // Add new platform section
      $form['platform_management']['add_platform'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['add-platform-section']],
      ];

      $form['platform_management']['add_platform']['add_button'] = [
      '#type' => 'link',
      '#title' => $this->t('Add Custom Platform'),
      '#url' => Url::fromRoute('webshare.platform_add'),
      '#attributes' => [
      'class' => ['button', 'button--primary', 'use-ajax'],
      'data-dialog-type' => 'modal',
      'data-dialog-options' => '{"width":700,"height":600}',
      ],
      ];
      $form['general']['display_intro'] = [
      '#markup' => '<div class="display-settings-intro">' .
      '<p>' . $this->t('Configure how and where the sharing buttons appear on your site.') . '</p>' .
      '</div>',
      ];
      $form['general']['libraries'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Libraries'),
      '#options' => [
      'include_css' => $this->t('Include default CSS.'),
      'include_js' => $this->t('Include default JavaScript.'),
      ],
      '#description' => $this->t('Select which libraries to include.'),
      '#default_value' => array_keys(array_filter(['include_css' => $settings->attaches('css'), 'include_js' => $settings->attaches('js')])),
      '#states' => [
      'visible' => [
        ':input[name="style_display"]' => ['value' => 'label'],
      ],
      ],
      ];

      $form['general']['alignment'] = [
      '#type' => 'radios',
      '#title' => $this->t('Alignment'),
      '#options' => [
      'left' => $this->t('Left side (right side on right-to-left pages)'),
      'right' => $this->t('Right side (left side on right-to-left pages)'),
      ],
      '#description' => $this->t('On wide screens the buttons float on this edge of the window, and the page keeps room for them. On phones and tablets they sit at the bottom of the screen.'),
      '#default_value' => $settings->get('floating.edge') === 'end' ? 'right' : 'left',
      ];

      $form['general']['native_share'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show a "Share…" button that opens the device share sheet'),
      '#description' => $this->t('Shown only in browsers that can share (most phones and tablets).'),
      '#default_value' => (int) $settings->get('mobile.native_share'),
      ];

      $form['style'] = [
      '#type' => 'details',
      '#title' => $this->t('Style'),
      '#group' => 'platforms',
      '#weight' => 5,
      ];
      $choices = [
      'display' => [$this->t('Buttons show'), [
        'icon' => $this->t('Icons'),
        'icon_label' => $this->t('Icons and names'),
        'label' => $this->t('Names (the 1.0 Custom style)'),
      ]],
      'icon_source' => [$this->t('Icons'), [
        'image' => $this->t('Brand badges (images)'),
        'glyph' => $this->t('Single-colour icons'),
        'icon_pack' => $this->t('An icon pack (Icons API, the icon_map setting)'),
      ]],
      'color_mode' => [$this->t('Colour'), [
        'brand' => $this->t('Brand colours'),
        'mono' => $this->t('Text colour of the theme'),
        'outline' => $this->t('Outline in the text colour'),
      ]],
      'shape' => [$this->t('Shape'), [
        'square' => $this->t('Square'),
        'rounded' => $this->t('Rounded'),
        'circle' => $this->t('Circle'),
        'pill' => $this->t('Pill'),
      ]],
      'size' => [$this->t('Size'), [
        'sm' => $this->t('Small'),
        'md' => $this->t('Medium'),
        'lg' => $this->t('Large'),
      ]],
      'spacing' => [$this->t('Spacing'), [
        'compact' => $this->t('Compact'),
        'normal' => $this->t('Normal'),
        'loose' => $this->t('Loose'),
      ]],
      ];
      foreach ($choices as $key => [$title, $options]) {
        $form['style']['style_' . $key] = [
        '#type' => 'select',
        '#title' => $title,
        '#options' => $options,
        '#default_value' => $settings->get($key),
        ];
      }
      $form['style']['style_color_mode']['#description'] = $this->t('Brand badge images always show their brand colours.');
      $form['style']['style_color_mode']['#states'] = [
      'invisible' => [':input[name="style_icon_source"]' => ['value' => 'image']],
      ];

      $form['layout'] = [
      '#type' => 'details',
      '#title' => $this->t('Layout'),
      '#group' => 'platforms',
      '#weight' => 4,
      ];
      $form['layout']['layout_layout'] = [
      '#type' => 'select',
      '#title' => $this->t('Layout'),
      '#description' => $this->t('For the Webshare field and the legacy automatic placement. Each Webshare block has its own Display setting.'),
      '#options' => [
        'floating' => $this->t('Floating bar'),
        'inline' => $this->t('Row of buttons'),
        'button' => $this->t('Share button with a menu'),
        'bottom_bar' => $this->t('Bar at the bottom of the screen'),
        'list' => $this->t('Plain list'),
      ],
      '#default_value' => $settings->get('layout'),
      ];
      $form['layout']['layout_button_no_js'] = [
      '#type' => 'radios',
      '#title' => $this->t('Share button without JavaScript'),
      '#description' => $this->t('In a header the full list would not fit, so the Share button shows no list without JavaScript.'),
      '#options' => [
        'hide' => $this->t('Hide the Share button (share links elsewhere on the page still work)'),
        'link' => $this->t('Show one Share link to a page with the share links'),
      ],
      '#default_value' => $settings->get('button.no_js'),
      ];
      $form['layout']['layout_offset'] = [
      '#type' => 'number',
      '#title' => $this->t('Floating bar: position from the top, in percent of the window'),
      '#min' => 0,
      '#max' => 100,
      '#default_value' => $settings->get('floating.offset'),
      ];
      $form['layout']['layout_list_direction'] = [
      '#type' => 'radios',
      '#title' => $this->t('Plain list direction'),
      '#options' => ['row' => $this->t('Row'), 'column' => $this->t('Column')],
      '#default_value' => $settings->get('list.direction'),
      ];

      $form['mobile'] = [
      '#type' => 'details',
      '#title' => $this->t('Mobile'),
      '#group' => 'platforms',
      '#weight' => 6,
      ];
      $form['mobile']['mobile_breakpoint'] = [
      '#type' => 'select',
      '#title' => $this->t('Floating bar: narrow screens are below'),
      '#options' => [
        'sm' => $this->t('576 px'),
        'md' => $this->t('768 px'),
        'lg' => $this->t('992 px'),
        'xl' => $this->t('1200 px'),
      ],
      '#default_value' => $settings->get('mobile.breakpoint'),
      ];
      $form['mobile']['mobile_mode'] = [
      '#type' => 'select',
      '#title' => $this->t('Floating bar on narrow screens'),
      '#options' => [
        'bottom_bar' => $this->t('A bar at the bottom of the screen'),
        'button' => $this->t('A round Share button at the bottom'),
        'same' => $this->t('The same bar on the edge'),
        'hidden' => $this->t('Hidden'),
      ],
      '#default_value' => $settings->get('mobile.mode'),
      ];

      $form['behaviour'] = [
      '#type' => 'details',
      '#title' => $this->t('Behaviour'),
      '#group' => 'platforms',
      '#weight' => 7,
      ];
      $form['behaviour']['behaviour_open'] = [
      '#type' => 'select',
      '#title' => $this->t('Share links open'),
      '#options' => [
        'new_tab' => $this->t('In a new tab'),
        'popup' => $this->t('In a small window'),
        'same_tab' => $this->t('In the same tab'),
      ],
      '#default_value' => $settings->get('behaviour.open'),
      ];
      $form['behaviour']['text_title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Share title'),
      '#description' => $this->t('Empty: the title of the content. Takes tokens, such as [node:title] or [site:name].'),
      '#default_value' => $settings->get('text.title'),
      ];
      $form['behaviour']['text_summary'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Share summary'),
      '#description' => $this->t('Goes into the email body and the device share sheet. Takes tokens.'),
      '#default_value' => $settings->get('text.summary'),
      ];
      $form['behaviour']['x_hashtags'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Hashtags'),
      '#description' => $this->t('Comma-separated, without #. Added to X, Bluesky, Mastodon and Threads.'),
      '#default_value' => $settings->get('x.hashtags'),
      ];
      $form['behaviour']['x_via'] = [
      '#type' => 'textfield',
      '#title' => $this->t('X account'),
      '#description' => $this->t('Without @. Added to X as "via".'),
      '#default_value' => $settings->get('x.via'),
      '#maxlength' => 15,
      ];
      $form['behaviour']['utm_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Add UTM parameters to the shared link'),
      '#default_value' => (int) $settings->get('url.utm.enabled'),
      ];
      foreach (['source' => $this->t('UTM source ([platform] is the platform id)'), 'medium' => $this->t('UTM medium'), 'campaign' => $this->t('UTM campaign')] as $key => $title) {
        $form['behaviour']['utm_' . $key] = [
        '#type' => 'textfield',
        '#title' => $title,
        '#default_value' => $settings->get('url.utm.' . $key),
        '#states' => ['visible' => [':input[name="utm_enabled"]' => ['checked' => TRUE]]],
        ];
      }

      $platform_options = [];
      foreach ($this->getPlatforms() as $platform) {
        $platform_options[$platform->platform_id] = $platform->name;
      }
      $form['general']['more_platforms'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Behind the More button'),
      '#options' => $platform_options,
      '#description' => $this->t('These platforms show after the visitor presses More.'),
      '#default_value' => $settings->get('more.platforms'),
      ];
      $form['general']['mobile_platforms'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Next to the Share button on phones'),
      '#options' => $platform_options,
      '#description' => $this->t('On phones that can share, the bar shows the Share button first and only these platforms.'),
      '#default_value' => $settings->get('mobile.networks'),
      ];

      return parent::buildForm($form, $form_state);
  }

  /**
   * Get platforms from database.
   */
  protected function getPlatforms()
  {
    try {
        return $this->database
        ->select('webshare_platforms', 'wp')
        ->fields('wp')
        ->orderBy('weight')
        ->orderBy('name')
        ->execute()
        ->fetchAll();
    } catch (\Exception $e) {
        return [];
    }
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state)
  {
      $via = ltrim(trim((string) $form_state->getValue('x_via')), '@');
    if ($via !== '' && !preg_match('/^[A-Za-z0-9_]{1,15}$/', $via)) {
        $form_state->setErrorByName('x_via', $this->t('The X account takes letters, numbers and underscores, up to 15.'));
    }
      $form_state->setValue('x_via', $via);
      parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state)
  {
      $config = $this->config('webshare.settings');
      $form_values = $form_state->getValues();

    // Update platform data
    if (!empty($form_values['platforms_data'])) {
      foreach ($form_values['platforms_data'] as $platform_id => $platform_data) {
        $this->database->update('webshare_platforms')
        ->fields([
        'enabled' => (int) $platform_data['enabled'],
        'weight' => (int) $platform_data['weight'],
        'updated' => $this->time->getRequestTime(),
        ])
          ->condition('platform_id', $platform_id)
          ->execute();
      }
    }

      // Settings still in the 1.0 format move to the appearance format first.
      $settings = WebshareSettings::fromConfig($config);
    if ($settings->isLegacy()) {
        $config->set('appearance', $settings->getAppearance())
        ->set('assets', $settings->getAssets());
      foreach (WebshareSettings::LEGACY_KEYS as $key) {
          $config->clear($key);
      }
    }
      $config->set('appearance.title.text', (string) $form_values['title_text'])
      ->set('appearance.title.display', (bool) $form_values['display_title'])
      ->set('assets.css', !empty($form_values['libraries']['include_css']))
      ->set('assets.js', !empty($form_values['libraries']['include_js']))
      ->set('appearance.floating.edge', $form_values['alignment'] === 'right' ? 'end' : 'start')
      ->set('appearance.mobile.native_share', (bool) $form_values['native_share'])
      ->set('appearance.more.platforms', array_values(array_filter($form_values['more_platforms'] ?? [])))
      ->set('appearance.mobile.networks', array_values(array_filter($form_values['mobile_platforms'] ?? [])));
    $layout = [
      'layout_layout' => 'layout',
      'layout_list_direction' => 'list.direction',
      'layout_button_no_js' => 'button.no_js',
      'mobile_breakpoint' => 'mobile.breakpoint',
      'mobile_mode' => 'mobile.mode',
    ];
    foreach ($layout as $field => $key) {
      if (isset($form_values[$field])) {
          $config->set('appearance.' . $key, $form_values[$field]);
      }
    }
    $behaviour = [
      'behaviour_open' => 'behaviour.open',
      'text_title' => 'text.title',
      'text_summary' => 'text.summary',
      'x_hashtags' => 'x.hashtags',
      'x_via' => 'x.via',
      'utm_source' => 'url.utm.source',
      'utm_medium' => 'url.utm.medium',
      'utm_campaign' => 'url.utm.campaign',
    ];
    foreach ($behaviour as $field => $key) {
      if (isset($form_values[$field])) {
          $config->set('appearance.' . $key, trim((string) $form_values[$field]));
      }
    }
    if (isset($form_values['utm_enabled'])) {
        $config->set('appearance.url.utm.enabled', (bool) $form_values['utm_enabled']);
    }
    if (isset($form_values['layout_offset']) && $form_values['layout_offset'] !== '') {
        $config->set('appearance.floating.offset', max(0, min(100, (int) $form_values['layout_offset'])));
    }
    foreach (['display', 'icon_source', 'color_mode', 'shape', 'size', 'spacing'] as $key) {
      if (isset($form_values['style_' . $key])) {
          $config->set('appearance.' . $key, $form_values['style_' . $key]);
      }
    }
      $config
      ->save();

      Cache::invalidateTags(['webshare_platforms']);
      parent::submitForm($form, $form_state);
  }
}
