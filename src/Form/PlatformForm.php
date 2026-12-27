<?php

namespace Drupal\webshare\Form;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\CloseDialogCommand;
use Drupal\Core\Ajax\RedirectCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Database\Connection;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\file\Entity\File;
use Drupal\webshare\PlatformIcons;
use Drupal\webshare\PlatformManager;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for adding/editing social media platforms.
 */
class PlatformForm extends FormBase {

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
   * The platform manager service.
   *
   * @var \Drupal\webshare\PlatformManager
   */
  protected $platformManager;

  /**
   * The platform icons service.
   *
   * @var \Drupal\webshare\PlatformIcons
   */
  protected $platformIcons;

  /**
   * Constructs a new PlatformForm object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Component\Datetime\TimeInterface $time
   *   The time service.
   * @param \Drupal\webshare\PlatformManager $platform_manager
   *   The platform manager service.
   * @param \Drupal\webshare\PlatformIcons $platform_icons
   *   The platform icons service.
   */
  public function __construct(Connection $database, TimeInterface $time, PlatformManager $platform_manager, PlatformIcons $platform_icons) {
    $this->database = $database;
    $this->time = $time;
    $this->platformManager = $platform_manager;
    $this->platformIcons = $platform_icons;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
        $container->get('database'),
        $container->get('datetime.time'),
        $container->get('webshare.platform_manager'),
        $container->get('webshare.platform_icons')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'webshare_platform_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $platform_id = NULL) {
    $platform = NULL;
    if ($platform_id) {
      $platform = $this->database
        ->select('webshare_platforms', 'wp')
        ->fields('wp')
        ->condition('platform_id', $platform_id)
        ->execute()
        ->fetchObject();
    }

    $form['#tree'] = TRUE;
    $form['#attached']['library'][] = 'core/drupal.dialog.ajax';

    $form['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Platform Name'),
      '#description' => $this->t('The display name for this platform.'),
      '#default_value' => $platform ? $platform->name : '',
      '#required' => TRUE,
    ];

    $form['platform_id'] = [
      '#type' => 'machine_name',
      '#title' => $this->t('Platform ID'),
      '#description' => $this->t('A unique machine name for this platform.'),
      '#default_value' => $platform ? $platform->platform_id : '',
      '#disabled' => $platform ? TRUE : FALSE,
      '#required' => TRUE,
      '#machine_name' => [
        'exists' => [$this, 'platformExists'],
        'source' => ['name'],
      ],
    ];

    $form['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Platform Title'),
      '#description' => $this->t('Title shown on hover (tooltip).'),
      '#default_value' => $platform ? $platform->title : '',
      '#required' => TRUE,
    ];

    $form['url_template'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Sharing URL Template'),
      '#description' => $this->t('URL template for sharing. Use [url] and [title] as placeholders. Leave empty for copy-to-clipboard functionality.'),
      '#default_value' => $platform ? $platform->url_template : '',
      '#maxlength' => 512,
    ];

    $form['icon'] = [
      '#type' => 'managed_file',
      '#title' => $this->t('Platform Icon'),
      '#description' => $this->t('Upload an icon for this platform. Any image size is supported. Supported formats: PNG, SVG, JPG.'),
      '#upload_validators' => [
        'FileExtension' => [
          'extensions' => implode(' ', PlatformIcons::EXTENSIONS),
        ],
      ],
    ];

    if ($platform && $platform->image) {
      $form['current_icon'] = [
        '#type' => 'item',
        '#title' => $this->t('Current icon:'),
        'image' => [
          '#theme' => 'image',
          '#uri' => $this->platformIcons->url($platform->image),
          '#alt' => $platform->name,
          '#attributes' => ['style' => 'max-width: 32px; max-height: 32px;'],
        ],
      ];
    }

    $form['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enabled'),
      '#description' => $this->t('Whether this platform should be available for sharing.'),
      '#default_value' => $platform ? $platform->enabled : 1,
    ];

    $form['weight'] = [
      '#type' => 'weight',
      '#title' => $this->t('Weight'),
      '#description' => $this->t('Platforms with lower weights will appear first.'),
      '#default_value' => $platform ? $platform->weight : 0,
      '#delta' => 50,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $platform ? $this->t('Update Platform') : $this->t('Add Platform'),
      '#ajax' => [
        'callback' => '::ajaxSubmit',
      ],
    ];

    $form['actions']['cancel'] = [
      '#type' => 'submit',
      '#value' => $this->t('Cancel'),
      '#ajax' => [
        'callback' => '::ajaxCancel',
      ],
      '#submit' => [],
    ];

    return $form;
  }

  /**
   * Check if platform exists.
   */
  public function platformExists($platform_id) {
    return $this->database
      ->select('webshare_platforms', 'wp')
      ->fields('wp', ['id'])
      ->condition('platform_id', $platform_id)
      ->countQuery()
      ->execute()
      ->fetchField() > 0;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);

    $values = $form_state->getValues();
    $platform_id = $values['platform_id'];

    // A new platform requires an icon (built-in platforms ship with one).
    $existing = $this->database
      ->select('webshare_platforms', 'wp')
      ->fields('wp')
      ->condition('platform_id', $platform_id)
      ->execute()
      ->fetchObject();

    if (!$existing && empty($values['icon'][0])) {
      $form_state->setError($form['icon'], $this->t('An icon is required for new platforms.'));
    }

    $file = empty($values['icon'][0]) ? NULL : File::load($values['icon'][0]);
    if ($file && $this->platformIcons->read($file->getFileUri()) === NULL) {
      $form_state->setError($form['icon'], $this->t('The file %name is not a valid icon. Upload another file.', ['%name' => $file->getFilename()]));
    }

    // A non-empty URL template must use a safe scheme (https://, http://,
    // or mailto:). An empty template means copy-to-clipboard mode (the
    // "Copy URL" platform). The [url]/[title] placeholders are optional,
    // not required: a template using neither is a legitimate static link
    // (e.g. a platform with no share-intent URL at all, which always
    // points at a fixed destination rather than the current page) rather
    // than a mistake — the substitution is simply a no-op on a template
    // that doesn't use it.
    $url_template = trim((string) ($values['url_template'] ?? ''));
    if ($url_template !== '' && !preg_match('/^(https?:\/\/|mailto:)/i', $url_template)) {
      $form_state->setError(
          $form['url_template'],
          $this->t('The sharing URL template must start with https://, http:// or mailto:.'),
      );
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    $platform_id = $values['platform_id'];

    // The uploaded file stays temporary, so cron removes it. The platform gets
    // its own copy in the public files folder.
    $image = '';
    $file = empty($values['icon'][0]) ? NULL : File::load($values['icon'][0]);
    if ($file) {
      try {
        $image = $this->platformIcons->store($file->getFileUri(), $platform_id);
      } catch (\Exception $e) {
        $this->messenger()->addError($this->t('The icon could not be saved: @message', ['@message' => $e->getMessage()]));
        return;
      }
    }

    $existing = $this->platformManager->loadPlatform($platform_id);

    $platform_values = [
      'platform_id' => $platform_id,
      'name' => $values['name'],
      'title' => $values['title'],
      'url_template' => $values['url_template'] ?: '',
      'enabled' => (int) $values['enabled'],
      'weight' => (int) $values['weight'],
    ];
    if ($image) {
      $platform_values['image'] = $image;
    }

    $this->platformManager->savePlatform($platform_values);

    $this->messenger()->addMessage($existing
      ? $this->t('Platform %name has been updated.', ['%name' => $values['name']])
      : $this->t('Platform %name has been added.', ['%name' => $values['name']]));
  }

  /**
   * Ajax submit callback.
   */
  public function ajaxSubmit(array &$form, FormStateInterface $form_state) {
    $response = new AjaxResponse();

    if ($form_state->hasAnyErrors()) {
      $response->addCommand(new ReplaceCommand('#webshare-platform-form', $form));
    } else {
      $response->addCommand(new CloseDialogCommand());
      $response->addCommand(new RedirectCommand(Url::fromRoute('webshare.config_form')->toString()));
    }

    return $response;
  }

  /**
   * Ajax cancel callback.
   */
  public function ajaxCancel(array &$form, FormStateInterface $form_state) {
    $response = new AjaxResponse();
    $response->addCommand(new CloseDialogCommand());
    return $response;
  }
}
