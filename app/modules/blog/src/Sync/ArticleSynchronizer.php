<?php

declare(strict_types=1);

namespace Drupal\app_blog\Sync;

use Drupal\app_blog\Logging\ArticleSyncLog;
use Drupal\app_blog\Sync\Domain\Article;
use Drupal\app_blog\Sync\Domain\ArticleTranslation;
use Drupal\app_blog\Sync\Domain\SyncContext;
use Drupal\app_blog\Sync\Domain\SyncResult;
use Drupal\app_blog\Sync\Parser\ArticleXmlParser;
use Drupal\app_contract\Contract\Blog\ArticleRepository;
use Drupal\app_contract\Contract\Node\Article as ArticleNode;
use Drupal\app_contract\Contract\Tag\TagRepository;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Finder\Finder;

final readonly class ArticleSynchronizer {

  public function __construct(
    private ArticleXmlParser $articleParser,
    private ArticleProcessor $articleProcessor,
    private ArticleMapper $articleMapper,
    private ArticleRepository $articleRepository,
    private TagRepository $tagRepository,
    private EntityTypeManagerInterface $entityTypeManager,
    #[Autowire(service: 'logger.channel.app_blog.sync')]
    private LoggerInterface $logger,
  ) {}

  public function sync(SyncContext $context): SyncResult {
    $articles = $this->findArticles($context);
    $result = new SyncResult();
    $result->setFound(\count($articles));

    foreach ($articles as $article) {
      $this->syncArticle($article, $context, $result);
    }

    if ($context->shouldRemoveMissing()) {
      $this->removeMissing($articles, $context, $result);
    }

    return $result;
  }

  /**
   * @param list<\Drupal\app_blog\Sync\Domain\Article> $articles
   */
  private function removeMissing(array $articles, SyncContext $context, SyncResult $result): void {
    // Partial sync sees only a part of the content, everything else would be
    // treated as missing and deleted.
    if (\realpath($context->workingDirectory) !== \realpath($context->contentRoot)) {
      $result->skipRemoval('partial_sync');
      $context->progress->warning('Removal of missing articles skipped, sync is limited to a part of the content root');
      return;
    }

    // Protects against wiping everything when the content is not mounted.
    if ($articles === []) {
      $result->skipRemoval('no_articles');
      $context->progress->warning('Removal of missing articles skipped, no articles found in the source');
      return;
    }

    $external_ids = \array_map(static fn (Article $article): string => $article->id, $articles);
    foreach ($this->articleRepository->findAllExceptExternalIds($external_ids) as $entity) {
      $nid = (int) $entity->id();
      try {
        $entity->delete();
        $result->addRemoved($nid);
      }
      catch (\Throwable $exception) {
        $result->addRemovalFailure($nid, $exception->getMessage());
        $context->progress->error('Failed to remove missing article', [
          'nid' => $nid,
          'error' => $exception->getMessage(),
        ]);
      }
    }
  }

  /**
   * @return list<\Drupal\app_blog\Sync\Domain\Article>
   */
  private function findArticles(SyncContext $context): array {
    $context->progress->info('Blog article search initiated', [
      'working_directory' => $context->workingDirectory,
    ]);

    $finder = new Finder();
    $finder->in($context->workingDirectory)->name('article.xml');

    $articles = [];
    foreach ($finder as $file) {
      if ($file->isDir()) {
        continue;
      }

      $articles[] = $this->articleParser->parse($file->getPathname());
    }

    $context->progress->info('Blog articles found', ['count' => \count($articles)]);

    return $articles;
  }

  private function syncArticle(Article $article, SyncContext $context, SyncResult $result): void {
    $log = ArticleSyncLog::start($article->id);
    $context->progress->info('Processing article', ['article_id' => $article->id]);

    $outcome = 'success';
    $action = NULL;
    try {
      $entity = $this->findOrCreateEntity($article);
      $is_new = $entity->isNew();
      if (!$is_new) {
        $log->withNodeId((int) $entity->id());
      }

      if ($this->shouldSkipUpdate($article, $entity, $context)) {
        $outcome = 'skipped';
        $context->progress->info('Skipping, article not changed', ['article_id' => $article->id]);
        return;
      }

      $this->updateMetadata($article, $entity);
      $log->withLanguages(\array_map(
        static fn (ArticleTranslation $translation): string => $translation->language,
        $article->getTranslations(),
      ));
      $this->processTranslations($article, $entity, $context);
      $entity->save();

      $action = $is_new ? 'created' : 'updated';
      $log->withNodeId((int) $entity->id())->withAction($action);
    }
    catch (\Throwable $exception) {
      $outcome = 'exception';
      $log->withError($exception);
      $context->progress->error('Failed to sync article', [
        'article_id' => $article->id,
        'error' => $exception->getMessage(),
      ]);
    }
    finally {
      $log->withOutcome($outcome)->commit($this->logger);
      $result->addArticle($outcome, $action);
    }
  }

  private function processTranslations(Article $article, ArticleNode $entity, SyncContext $context): void {
    foreach ($article->getTranslations() as $translation) {
      $this->processTranslation($translation, $entity, $context);
    }
  }

  private function processTranslation(ArticleTranslation $translation, ArticleNode $entity, SyncContext $context): void {
    $context->progress->info('Processing translation', ['language' => $translation->language]);

    $entity_translation = $this->resolveTranslation($translation, $entity);
    $processed = $this->articleProcessor->process($translation, $context->contentRoot);
    $this->articleMapper->toEntity($processed, $entity_translation);
  }

  private function resolveTranslation(ArticleTranslation $translation, ArticleNode $entity): ArticleNode {
    if ($translation->isPrimary) {
      return $entity;
    }

    return $entity->hasTranslation($translation->language)
      ? $entity->getTranslation($translation->language)
      : $entity->addTranslation($translation->language);
  }

  private function findOrCreateEntity(Article $article): ArticleNode {
    $entity = $this->articleRepository->findByExternalId($article->id)
      ?? $this->entityTypeManager->getStorage('node')->create(['type' => 'blog_entry']);
    \assert($entity instanceof ArticleNode);

    if ($entity->isNew()) {
      $entity->setExternalId($article->id);
      $entity->setOwnerId(1);
    }

    return $entity;
  }

  private function shouldSkipUpdate(Article $article, ArticleNode $entity, SyncContext $context): bool {
    if ($context->isForced() || $entity->isNew()) {
      return FALSE;
    }

    $updated = DrupalDateTime::createFromFormat('Y-m-d\TH:i:s', $article->updated, 'UTC')->getTimestamp();
    return $entity->getChangedTime() >= $updated;
  }

  private function updateMetadata(Article $article, ArticleNode $entity): void {
    $created = DrupalDateTime::createFromFormat('Y-m-d\TH:i:s', $article->created, 'UTC');
    $entity->setCreatedTime($created->getTimestamp());

    $updated = DrupalDateTime::createFromFormat('Y-m-d\TH:i:s', $article->updated, 'UTC');
    $entity->setChangedTime($updated->getTimestamp());

    $this->updateTags($article, $entity);
    $this->updateCompatibility($article, $entity);
  }

  private function updateTags(Article $article, ArticleNode $entity): void {
    $entity->set('field_tags', NULL);
    foreach ($article->tags as $tag) {
      $tag_entity = $this->tagRepository->findByExternalId($tag);
      if (!$tag_entity) {
        continue;
      }

      $entity->get('field_tags')->appendItem($tag_entity->id());
    }
  }

  private function updateCompatibility(Article $article, ArticleNode $entity): void {
    $entity->set('field_compatibility', NULL);
    foreach ($article->compatibility as $item) {
      $entity->get('field_compatibility')->appendItem([
        'name' => $item->name,
        'constraint' => $item->constraint,
      ]);
    }
  }

}
