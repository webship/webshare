<?php

namespace Drupal\webshare;

use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\File\Exception\FileException;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManagerInterface;
use enshrined\svgSanitize\Sanitizer;

/**
 * Stores uploaded platform icons and builds the URL of a platform icon.
 */
class PlatformIcons {

  /**
   * The folder of the uploaded icons.
   */
  public const DIRECTORY = 'public://webshare/module_icons';

  /**
   * The file extensions an icon can have.
   */
  public const EXTENSIONS = ['png', 'svg', 'jpg', 'jpeg'];

  public function __construct(
      protected FileSystemInterface $fileSystem,
      protected FileUrlGeneratorInterface $fileUrlGenerator,
      protected StreamWrapperManagerInterface $streamWrapperManager,
      protected ModuleExtensionList $moduleExtensionList,
  ) {
  }

  /**
   * Builds the absolute URL of a stored icon value.
   *
   * @param string $image
   *   An http(s) URL, a stream wrapper URI (public://...), a path that begins
   *   with "/", a path in the module, or a file name in the module's img
   *   folder.
   *
   * @return string
   *   The absolute URL.
   */
  public function url(string $image): string {
    global $base_url;

    if (str_starts_with($image, 'http')) {
      return $image;
    }
    if ($this->streamWrapperManager->isValidUri($image)) {
      return $this->fileUrlGenerator->generateAbsoluteString($image);
    }
    if (str_starts_with($image, '/')) {
      return $base_url . $image;
    }
    $module_path = $this->moduleExtensionList->getPath('webshare');
    if (!str_contains($image, $module_path)) {
      $image = $module_path . '/img/' . $image;
    }
    return $base_url . '/' . $image;
  }

  /**
   * Reads an icon file, ready to be stored.
   *
   * @param string $uri
   *   The URI or path of the file.
   *
   * @return string|null
   *   The file data, or NULL when the file is not a usable icon.
   */
  public function read(string $uri): ?string {
    $extension = $this->extension($uri);
    if (!in_array($extension, self::EXTENSIONS, TRUE) || !is_file($uri)) {
      return NULL;
    }
    $data = file_get_contents($uri);
    if ($data === FALSE || $data === '') {
      return NULL;
    }
    return $extension === 'svg' ? $this->cleanSvg($data) : $data;
  }

  /**
   * Stores an icon file in the public files folder.
   *
   * @param string $uri
   *   The URI or path of the file.
   * @param string $platform_id
   *   The platform ID, used as the file name.
   *
   * @return string
   *   The URI of the stored icon.
   *
   * @throws \Drupal\Core\File\Exception\FileException
   *   When the file is not a usable icon, or cannot be stored.
   */
  public function store(string $uri, string $platform_id): string {
    $data = $this->read($uri);
    if ($data === NULL) {
      throw new FileException('The file is not a valid icon.');
    }
    $directory = self::DIRECTORY;
    if (!$this->fileSystem->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS)) {
      throw new FileException("The folder $directory is not writable.");
    }
    return $this->fileSystem->saveData($data, $directory . '/' . $platform_id . '.' . $this->extension($uri), FileExists::Rename);
  }

  /**
   * Cleans SVG markup.
   *
   * @param string $data
   *   The SVG markup.
   *
   * @return string|null
   *   The clean markup, or NULL when it is not a valid SVG.
   */
  protected function cleanSvg(string $data): ?string {
    $sanitizer = new Sanitizer();
    $sanitizer->removeRemoteReferences(TRUE);
    try {
      $clean = $sanitizer->sanitize($data);
    } catch (\Throwable) {
      return NULL;
    }
    return is_string($clean) && str_contains($clean, '<svg') ? $clean : NULL;
  }

  /**
   * Returns the file extension in lower case.
   */
  protected function extension(string $uri): string {
    return strtolower(pathinfo($uri, PATHINFO_EXTENSION));
  }
}
