<?php

  namespace App\EventSubscriber;

  use Symfony\Component\EventDispatcher\EventSubscriberInterface;
  use Symfony\Component\HttpFoundation\JsonResponse;
  use Symfony\Component\HttpKernel\Event\ExceptionEvent;
  use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
  use Symfony\Component\HttpKernel\KernelEvents;
  use Symfony\Component\Security\Core\Exception\AccessDeniedException;

  class ApiExceptionSubscriber implements EventSubscriberInterface
  {
    public function onKernelException(ExceptionEvent $event): void
    {
      $request = $event->getRequest();

      if(strpos($request->getPathInfo(), '/v1/api') !== 0) {
        return;
      }

      $exception = $event->getThrowable();

      if($exception instanceof AccessDeniedException) {
        $statusCode = JsonResponse::HTTP_FORBIDDEN;
        $message = 'Access denied.';
      } elseif($exception instanceof HttpExceptionInterface) {
        $statusCode = $exception->getStatusCode();
        $message = $exception->getMessage() ?: 'Request error.';
      } else {
        $statusCode = JsonResponse::HTTP_INTERNAL_SERVER_ERROR;
        $message = 'Internal server error.';
      }

      $event->setResponse(new JsonResponse([
        'error' => $message,
      ], $statusCode));
    }

    public static function getSubscribedEvents(): array
    {
      return [
        KernelEvents::EXCEPTION => ['onKernelException', 100],
      ];
    }
  }