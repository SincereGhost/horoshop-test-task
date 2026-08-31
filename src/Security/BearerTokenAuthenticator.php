<?php

  namespace App\Security;

  use Symfony\Component\HttpFoundation\JsonResponse;
  use Symfony\Component\HttpFoundation\Request;
  use Symfony\Component\HttpFoundation\Response;
  use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
  use Symfony\Component\Security\Core\Exception\AuthenticationException;
  use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
  use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
  use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
  use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

  class BearerTokenAuthenticator extends AbstractAuthenticator
  {
    private string $rootToken;

    private string $userToken;

    private int $userId;

    public function __construct(string $rootToken, string $userToken, int $userId) {
      $this->rootToken = $rootToken;
      $this->userToken = $userToken;
      $this->userId = $userId;
    }

    public function supports(Request $request): ?bool {
      return true;
    }

    public function authenticate(Request $request): SelfValidatingPassport {
      $authorization = $request->headers->get('Authorization');

      if(!$authorization || strpos($authorization, 'Bearer ') !== 0) {
        throw new CustomUserMessageAuthenticationException('Bearer token is required.');
      }

      $token = substr($authorization, 7);

      if(hash_equals($this->rootToken, $token)) {
        return new SelfValidatingPassport(new UserBadge('root', function (string $identifier) {
            return new ApiUser($identifier, ['ROLE_ROOT']);
          }));
      }

      if(hash_equals($this->userToken, $token)) {
        return new SelfValidatingPassport(new UserBadge('user_' . $this->userId, function (string $identifier) {
            return new ApiUser($identifier, ['ROLE_USER'], $this->userId);
          }));
      }

      throw new CustomUserMessageAuthenticationException('Invalid Bearer token.');
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response {
      return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response {
      return new JsonResponse(['error' => $exception->getMessageKey(),], JsonResponse::HTTP_UNAUTHORIZED);
    }
  }