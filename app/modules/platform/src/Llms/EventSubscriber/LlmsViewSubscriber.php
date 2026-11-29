<?php

declare(strict_types=1);

namespace Drupal\app_platform\Llms\EventSubscriber;

use Drupal\app_platform\Llms\LlmsRenderer;
use Drupal\app_platform\Llms\LlmsRoutePolicy;
use Drupal\Core\Routing\RouteMatchInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final readonly class LlmsViewSubscriber implements EventSubscriberInterface {

  public function __construct(
    private LlmsRenderer $llmsRenderer,
    private RouteMatchInterface $routeMatch,
    private LlmsRoutePolicy $llmsRoutePolicy,
  ) {}

  public function onView(ViewEvent $event): void {
    $request = $event->getRequest();
    $result = $event->getControllerResult();

    if (!\is_array($result) || $request->getRequestFormat() !== 'llms') {
      return;
    }

    if (!$this->llmsRoutePolicy->isSupported($this->routeMatch)) {
      // 406 mirrors core's behavior for render arrays that cannot be
      // represented in the requested format, and tells crawlers to stop
      // instead of retrying the URL.
      $event->setResponse(new Response('This page has no Markdown representation.', 406, [
        'Content-Type' => 'text/plain; charset=UTF-8',
        'X-Robots-Tag' => 'noindex',
      ]));
      return;
    }

    $response = $this->llmsRenderer->renderResponse($result, $request, $this->routeMatch);
    $event->setResponse($response);
  }

  #[\Override]
  public static function getSubscribedEvents(): array {
    return [KernelEvents::VIEW => ['onView', 100]];
  }

}
