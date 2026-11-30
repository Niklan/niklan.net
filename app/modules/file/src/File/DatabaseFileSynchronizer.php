<?php

declare(strict_types=1);

namespace Drupal\app_file\File;

use Drupal\app_contract\Contract\File\File;
use Drupal\app_contract\Contract\File\FileSynchronizer;
use Drupal\app_contract\Utils\PathHelper;
use Drupal\app_file\Logging\FileSyncLog;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Component\Uuid\UuidInterface;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mime\MimeTypeGuesserInterface;

final readonly class DatabaseFileSynchronizer implements FileSynchronizer {

  private const string CHECKSUM_FIELD = 'niklan_checksum';

  public function __construct(
    private EntityTypeManagerInterface $entityTypeManager,
    private FileSystemInterface $fileSystem,
    private UuidInterface $uuid,
    private TimeInterface $time,
    #[Autowire(service: 'file.mime_type.guesser')]
    private MimeTypeGuesserInterface $mimeTypeGuesser,
    #[Autowire(service: 'logger.channel.app_file')]
    private LoggerInterface $logger,
  ) {}

  public function sync(string $path): ?File {
    $log = FileSyncLog::start($path);

    try {
      $normalized_path = PathHelper::normalizePath($path);
      $file = UrlHelper::isExternal($normalized_path)
        ? $this->handleExternalUrl($normalized_path, $log)
        : $this->syncInternal($normalized_path, $log);

      if ($file instanceof File) {
        $log->withFileId((int) $file->id());
      }

      return $file;
    }
    catch (\Throwable $exception) {
      $log->withOutcome('exception')->withError($exception);
      throw $exception;
    }
    finally {
      $log->commit($this->logger);
    }
  }

  private function handleExternalUrl(string $url, FileSyncLog $log): null {
    // External URLs are not supported at the moment, as there is no need for
    // that. If you are interested in how to do this, check the following:
    // https://github.com/Druki-ru/website/blob/b40b30fccc2b3429424aea540d9804b27beed22e/web/modules/custom/druki/src/Repository/MediaImageRepository.php#L124-L126
    $log->withOutcome('unsupported_external');

    return NULL;
  }

  private function syncInternal(string $path, FileSyncLog $log): ?File {
    $checksum = FileHelper::checksum($path);
    if (!$checksum) {
      $log->withOutcome('checksum_error');

      return NULL;
    }

    return $this->findFileByChecksum($checksum, $path, $log) ?? $this->saveToFile($path, $log);
  }

  private function findFileByChecksum(string $checksum, string $source_path, FileSyncLog $log): ?File {
    $file_id = $this->findExistingFileId($checksum);
    if (!$file_id) {
      return NULL;
    }

    $file = $this->getFileStorage()->load($file_id);
    if (!$file instanceof File) {
      $log->withOutcome('missing_entity');

      return NULL;
    }

    $this->ensurePhysicalFileExists($file, $source_path, $log);

    return $file;
  }

  private function findExistingFileId(string $checksum): ?int {
    $result = $this->getFileStorage()
      ->getQuery()
      ->accessCheck(access_check: FALSE)
      ->condition(self::CHECKSUM_FIELD, $checksum)
      ->range(0, 1)
      ->sort('fid', 'DESC')
      ->execute();

    return $result ? (int) \reset($result) : NULL;
  }

  private function getFileStorage(): EntityStorageInterface {
    return $this->entityTypeManager->getStorage('file');
  }

  private function ensurePhysicalFileExists(File $file, string $source_path, FileSyncLog $log): void {
    $file_uri = $file->getFileUri();
    if (!$file_uri) {
      $log->withOutcome('empty_uri');
      return;
    }

    if (\file_exists($file_uri)) {
      $log->withAction('reused');
      return;
    }

    $destination_directory = \dirname($file_uri);
    $is_directory_prepared = $this->fileSystem->prepareDirectory(
      directory: $destination_directory,
      options: FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS,
    );
    if (!$is_directory_prepared) {
      $log->withOutcome('directory_error');
      return;
    }

    $result = $this->fileSystem->copy($source_path, $file_uri, FileExists::Replace);
    if (!$result) {
      $log->withOutcome('copy_error');
      return;
    }

    $log->withAction('restored');
  }

  private function saveToFile(string $source_path, FileSyncLog $log): ?File {
    $destination_directory = $this->prepareDestinationDirectory();
    $is_directory_prepared = $this->fileSystem->prepareDirectory(
      directory: $destination_directory,
      options: FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS,
    );
    if (!$is_directory_prepared) {
      $log->withOutcome('directory_error');
      return NULL;
    }

    $destination_filename = $this->prepareDestinationFilename($source_path);
    $destination_uri = $this->fileSystem->getDestinationFilename(
      destination: $destination_directory . \DIRECTORY_SEPARATOR . $destination_filename,
      fileExists: FileExists::Error,
    );
    if (!\is_string($destination_uri)) {
      $log->withOutcome('destination_exists');
      return NULL;
    }

    $this->fileSystem->copy($source_path, $destination_uri);
    $file = $this->getFileStorage()->create();
    \assert($file instanceof File);
    $file->setFilename($destination_filename);
    $file->setFileUri($destination_uri);
    $file->setMimeType($this->mimeTypeGuesser->guessMimeType($destination_uri));
    $file->setPermanent();
    $file->save();

    $log->withAction('created');

    return $file;
  }

  private function prepareDestinationDirectory(): string {
    $current_time = $this->time->getCurrentTime();
    $year = \date('Y', $current_time);
    $month = \date('m', $current_time);
    return "public://$year-$month";
  }

  private function prepareDestinationFilename(string $path): string {
    $extension = PathHelper::extension($path);
    return "{$this->uuid->generate()}.{$extension}";
  }

}
