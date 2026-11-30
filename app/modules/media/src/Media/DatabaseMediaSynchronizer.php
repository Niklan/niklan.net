<?php

declare(strict_types=1);

namespace Drupal\app_media\Media;

use Drupal\app_contract\Contract\File\FileSynchronizer;
use Drupal\app_contract\Contract\Media\MediaRepository;
use Drupal\app_contract\Contract\Media\MediaSynchronizer;
use Drupal\app_contract\Utils\PathHelper;
use Drupal\app_contract\Utils\YouTubeHelper;
use Drupal\app_media\Logging\MediaSyncLog;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\file\FileInterface;
use Drupal\media\MediaInterface;
use Drupal\media\MediaStorage;
use Drupal\media\MediaTypeInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class DatabaseMediaSynchronizer implements MediaSynchronizer {

  public function __construct(
    private FileSynchronizer $fileSynchronizer,
    private EntityTypeManagerInterface $entityTypeManager,
    private MediaRepository $mediaRepository,
    #[Autowire(service: 'logger.channel.app_media')]
    private LoggerInterface $logger,
  ) {}

  public function sync(string $path, array $extra = []): ?MediaInterface {
    $log = MediaSyncLog::start($path);

    try {
      $normalized_path = PathHelper::normalizePath($path);
      // First handle special cases like YouTube.
      $media = $this->handleSpecialProviders($normalized_path, $extra, $log);
      if (!$media instanceof MediaInterface) {
        $media = UrlHelper::isExternal($normalized_path)
          ? $this->handleExternalUrl($normalized_path, $extra, $log)
          : $this->handleInternalPath($normalized_path, $extra, $log);
      }

      if ($media instanceof MediaInterface) {
        $log->withMediaId((int) $media->id())->withMediaType($media->bundle());
      }

      return $media;
    }
    catch (\Throwable $exception) {
      $log->withOutcome('exception')->withError($exception);
      throw $exception;
    }
    finally {
      $log->commit($this->logger);
    }
  }

  private function handleSpecialProviders(string $url, array $extra, MediaSyncLog $log): ?MediaInterface {
    // Currently only supports YouTube.
    if (YouTubeHelper::isYouTubeUrl($url)) {
      return $this->syncYouTubeMedia($url, $extra, $log);
    }
    return NULL;
  }

  private function handleExternalUrl(string $url, array $extra, MediaSyncLog $log): ?MediaInterface {
    $file = $this->fileSynchronizer->sync($url);
    if ($file) {
      return $this->resolveMediaForFile($file, $extra, $log);
    }

    $log->withOutcome('unsupported_external');
    return NULL;
  }

  private function handleInternalPath(string $path, array $extra, MediaSyncLog $log): ?MediaInterface {
    $file = $this->fileSynchronizer->sync($path);
    return $file ? $this->resolveMediaForFile($file, $extra, $log) : NULL;
  }

  private function resolveMediaForFile(FileInterface $file, array $extra, MediaSyncLog $log): ?MediaInterface {
    $media = $this->mediaRepository->findByFile($file);
    if ($media instanceof MediaInterface) {
      $log->withAction('reused');
      return $media;
    }

    return $this->createMediaForFile($file, $extra, $log);
  }

  private function createMediaForFile(FileInterface $file, array $extra, MediaSyncLog $log): ?MediaInterface {
    $mime_type = $file->getMimeType() ?? '';
    $media_type = $this->determineMediaType($mime_type);

    if (!$mime_type || !$media_type) {
      $log->withOutcome('unsupported_type')->withMime($mime_type)->withFileId((int) $file->id());
      return NULL;
    }

    $source_field = $this->getMediaTypeSourceField($media_type);
    $media = $this->getMediaStorage()->create(['bundle' => $media_type]);
    $media->set($source_field, $file);
    $media->setName($extra['title'] ?? $file->getFilename());
    $media->save();

    $log->withAction('created');

    return $media;
  }

  private function getMediaStorage(): MediaStorage {
    return $this->entityTypeManager->getStorage('media');
  }

  private function determineMediaType(string $mime): ?string {
    return match(TRUE) {
      \str_starts_with($mime, 'image/svg') => 'file',
      \str_starts_with($mime, 'image/') => 'image',
      \str_starts_with($mime, 'video/') => 'video',
      \str_starts_with($mime, 'application/') => 'file',
      \str_starts_with($mime, 'text/') => 'file',
      default => NULL,
    };
  }

  private function syncYouTubeMedia(string $url, array $extra, MediaSyncLog $log): ?MediaInterface {
    $video_id = YouTubeHelper::extractVideoId($url);
    if (!$video_id) {
      $log->withOutcome('invalid_youtube_url');
      return NULL;
    }

    $media_type = 'remote_video';
    $source_field = $this->getMediaTypeSourceField($media_type);
    $standard_url = "https://youtu.be/{$video_id}";

    $media = $this->mediaRepository->findBySourceField($media_type, $source_field, $standard_url);
    if ($media) {
      $log->withAction('reused');
      return $media;
    }

    $media = $this->getMediaStorage()->create(['bundle' => $media_type]);
    $media->set($source_field, $standard_url);
    $media->setName($extra['title'] ?? "YouTube: $video_id");
    $media->save();

    $log->withAction('created');

    return $media;
  }

  private function getMediaTypeSourceField(string $media_type_id): string {
    $media_type = $this->entityTypeManager->getStorage('media_type')->load($media_type_id);
    \assert($media_type instanceof MediaTypeInterface);
    return $media_type->getSource()->getConfiguration()['source_field'];
  }

}
