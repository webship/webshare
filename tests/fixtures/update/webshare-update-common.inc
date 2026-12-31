<?php

/**
 * @file
 * Shared parts of the Webshare update path fixtures.
 *
 * Each fixture includes this file with require_once and calls
 * webshare_update_fixture() with what differs between releases.
 */

use Drupal\Core\Database\Database;

/**
 * Turns a bare Standard site into one with Webshare from an older release.
 *
 * @param int $schema
 *   The schema version of webshare on that release.
 * @param array $settings
 *   The webshare.settings data that release stored.
 * @param array $platforms
 *   The webshare_platforms rows, keyed by platform id.
 * @param array $block_settings
 *   Extra settings of the placed Webshare block.
 */
function webshare_update_fixture(int $schema, array $settings, array $platforms, array $block_settings): void {
  $connection = Database::getConnection();
  $config = static function (string $name) use ($connection): ?array {
    $data = $connection->select('config', 'c')
      ->fields('c', ['data'])
      ->condition('collection', '')
      ->condition('name', $name)
      ->execute()
      ->fetchField();
    return $data === FALSE ? NULL : unserialize($data, ['allowed_classes' => FALSE]);
  };
  $save = static function (string $name, array $data) use ($connection): void {
    $connection->merge('config')
      ->keys(['collection' => '', 'name' => $name])
      ->fields(['data' => serialize($data)])
      ->execute();
  };
  // Config entity queries read this index, so new entities must be in it.
  $index = static function (string $entity_type, string $key, string $name) use ($connection): void {
    $collection = 'config.entity.key_store.' . $entity_type;
    $value = $connection->select('key_value', 'k')
      ->fields('k', ['value'])
      ->condition('collection', $collection)
      ->condition('name', $key)
      ->execute()
      ->fetchField();
    $names = $value === FALSE ? [] : unserialize($value, ['allowed_classes' => FALSE]);
    $names[] = $name;
    $connection->merge('key_value')
      ->keys(['collection' => $collection, 'name' => $key])
      ->fields(['value' => serialize(array_values(array_unique($names)))])
      ->execute();
  };

  // Enable the module at the given schema version.
  $extensions = $config('core.extension');
  $extensions['module']['webshare'] = 0;
  uksort($extensions['module'], static function ($a, $b) use ($extensions) {
    return [$extensions['module'][$a], $a] <=> [$extensions['module'][$b], $b];
  });
  $save('core.extension', $extensions);
  $connection->merge('key_value')
    ->keys(['collection' => 'system.schema', 'name' => 'webshare'])
    ->fields(['value' => serialize($schema)])
    ->execute();

  $save('webshare.settings', $settings);

  // The platforms table, as webshare_update_8001() creates it.
  $connection->schema()->createTable('webshare_platforms', [
    'fields' => [
      'id' => ['type' => 'serial', 'not null' => TRUE],
      'platform_id' => ['type' => 'varchar', 'length' => 64, 'not null' => TRUE],
      'name' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE],
      'title' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE],
      'enabled' => ['type' => 'int', 'size' => 'tiny', 'not null' => TRUE, 'default' => 1],
      'image' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE],
      'weight' => ['type' => 'int', 'not null' => TRUE, 'default' => 0],
      'url_template' => ['type' => 'varchar', 'length' => 512, 'not null' => FALSE],
      'is_custom' => ['type' => 'int', 'size' => 'tiny', 'not null' => TRUE, 'default' => 0],
      'created' => ['type' => 'int', 'not null' => TRUE, 'default' => 0],
      'updated' => ['type' => 'int', 'not null' => TRUE, 'default' => 0],
    ],
    'primary key' => ['id'],
    'unique keys' => ['platform_id' => ['platform_id']],
    'indexes' => ['enabled_weight' => ['enabled', 'weight']],
  ]);
  foreach ($platforms as $platform_id => $row) {
    $connection->insert('webshare_platforms')
      ->fields($row + [
        'platform_id' => $platform_id,
        'enabled' => 1,
        'is_custom' => 0,
        'created' => 1767225600,
        'updated' => 1767225600,
      ])
      ->execute();
  }

  // A Webshare block in the content region of the default theme.
  $theme = $config('system.theme')['default'];
  $save('block.block.webshare', [
    'uuid' => '4f0b8f0e-3c41-4d36-9a6f-2b0c3d7e9a11',
    'langcode' => 'en',
    'status' => TRUE,
    'dependencies' => ['module' => ['webshare'], 'theme' => [$theme]],
    'id' => 'webshare',
    'theme' => $theme,
    'region' => 'content',
    'weight' => 50,
    'provider' => NULL,
    'plugin' => 'webshare_block',
    'settings' => [
      'id' => 'webshare_block',
      'label' => 'Share',
      'label_display' => '0',
      'provider' => 'webshare',
    ] + $block_settings,
    'visibility' => [],
  ]);
  $index('block', 'theme:' . $theme, 'block.block.webshare');
  $index('block', 'uuid:4f0b8f0e-3c41-4d36-9a6f-2b0c3d7e9a11', 'block.block.webshare');

  // The legacy automatic placement on articles: the extra field in the
  // default display of the Article content type.
  $display = $config('core.entity_view_display.node.article.default');
  $display['content']['webshare'] = [
    'weight' => 100,
    'region' => 'content',
    'settings' => [],
    'third_party_settings' => [],
  ];
  $save('core.entity_view_display.node.article.default', $display);

  // A view with the Webshare field.
  $cache_metadata = [
    'max-age' => -1,
    'contexts' => ['languages:language_interface', 'url.query_args', 'user.permissions'],
    'tags' => [],
  ];
  $save('views.view.webshare_test', [
    'uuid' => '9a7c2e5d-1b3f-4c8a-8e6d-5f4a3b2c1d10',
    'langcode' => 'en',
    'status' => TRUE,
    'dependencies' => ['module' => ['node', 'user', 'webshare']],
    'id' => 'webshare_test',
    'label' => 'Webshare test',
    'module' => 'views',
    'description' => '',
    'tag' => '',
    'base_table' => 'node_field_data',
    'base_field' => 'nid',
    'display' => [
      'default' => [
        'id' => 'default',
        'display_title' => 'Default',
        'display_plugin' => 'default',
        'position' => 0,
        'display_options' => [
          'title' => 'Webshare test',
          'fields' => [
            'title' => [
              'id' => 'title',
              'table' => 'node_field_data',
              'field' => 'title',
              'plugin_id' => 'field',
              'entity_type' => 'node',
              'entity_field' => 'title',
              'type' => 'string',
              'settings' => ['link_to_entity' => TRUE],
            ],
            'webshare_field' => [
              'id' => 'webshare_field',
              'table' => 'node',
              'field' => 'webshare_field',
              'plugin_id' => 'webshare_field',
            ],
          ],
          'pager' => ['type' => 'some', 'options' => ['items_per_page' => 10, 'offset' => 0]],
          'exposed_form' => ['type' => 'basic', 'options' => []],
          'access' => ['type' => 'perm', 'options' => ['perm' => 'access content']],
          'cache' => ['type' => 'tag', 'options' => []],
          'query' => ['type' => 'views_query', 'options' => []],
          'style' => ['type' => 'default', 'options' => []],
          'row' => ['type' => 'fields', 'options' => []],
          'filters' => [
            'status' => [
              'id' => 'status',
              'table' => 'node_field_data',
              'field' => 'status',
              'plugin_id' => 'boolean',
              'entity_type' => 'node',
              'entity_field' => 'status',
              'value' => '1',
              'expose' => ['operator' => ''],
              'group' => 1,
            ],
          ],
          'sorts' => [],
          'arguments' => [],
          'relationships' => [],
          'header' => [],
          'footer' => [],
          'empty' => [],
          'display_extenders' => [],
        ],
        'cache_metadata' => $cache_metadata,
      ],
      'page_1' => [
        'id' => 'page_1',
        'display_title' => 'Page',
        'display_plugin' => 'page',
        'position' => 1,
        'display_options' => ['path' => 'webshare-test', 'display_extenders' => []],
        'cache_metadata' => $cache_metadata,
      ],
    ],
  ]);
  $index('view', 'uuid:9a7c2e5d-1b3f-4c8a-8e6d-5f4a3b2c1d10', 'views.view.webshare_test');
}
