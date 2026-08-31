<?php

  namespace App\Controller;

  use App\DTO\CreateUserRequest;
  use App\Entity\User;
  use App\Repository\UserRepository;
  use Doctrine\ORM\EntityManagerInterface;
  use Symfony\Component\HttpFoundation\JsonResponse;
  use Symfony\Component\HttpFoundation\Request;
  use Symfony\Component\Validator\Validator\ValidatorInterface;
  use App\Security\ApiUser;
  use Symfony\Component\Security\Core\Security;

  class UserController
  {
    public function create(Request $request, ValidatorInterface $validator, EntityManagerInterface $entityManager, UserRepository $userRepository): JsonResponse {
      $data = json_decode($request->getContent(), true);

      if(!is_array($data)) {
        return new JsonResponse(['error' => 'Invalid JSON.',], JsonResponse::HTTP_BAD_REQUEST);
      }

      $dto = new CreateUserRequest();
      $dto->login = $data['login'] ?? null;
      $dto->phone = $data['phone'] ?? null;
      $dto->pass = $data['pass'] ?? null;

      $violations = $validator->validate($dto);

      if(count($violations) > 0) {
        $errors = [];

        foreach($violations as $violation) {
          $errors[$violation->getPropertyPath()][] = $violation->getMessage();
        }

        return new JsonResponse(['errors' => $errors,], JsonResponse::HTTP_BAD_REQUEST);
      }

      $usersWithSameLogin = $userRepository->findBy(['login' => $dto->login,]);

      foreach($usersWithSameLogin as $existingUser) {
        if(password_verify($dto->pass, $existingUser->getPass())) {
          return new JsonResponse(['error' => 'User with this login and password already exists.',], JsonResponse::HTTP_CONFLICT);
        }
      }

      $user = new User();
      $user->setLogin($dto->login)
           ->setPhone($dto->phone)
           ->setPass(password_hash($dto->pass, PASSWORD_BCRYPT));

      $entityManager->persist($user);
      $entityManager->flush();

      return new JsonResponse(['id' => $user->getId(),
                               'login' => $user->getLogin(),
                               'phone' => $user->getPhone(),], JsonResponse::HTTP_CREATED);
    }

    public function getUser(Request $request, UserRepository $userRepository, Security $security): JsonResponse {
      $id = $request->query->get('id');

      if(empty($id) || !ctype_digit((string)$id) || strlen((string)$id) > 8) {
        return new JsonResponse(['error' => 'Valid user id is required.',], JsonResponse::HTTP_BAD_REQUEST);
      }

      $apiUser = $security->getUser();

      if($security->isGranted('ROLE_USER') && $apiUser instanceof ApiUser && $apiUser->getUserId() !== (int)$id) {
        return new JsonResponse(['error' => 'Access denied.',], JsonResponse::HTTP_FORBIDDEN);
      }

      $user = $userRepository->find((int)$id);

      if(!$user) {
        return new JsonResponse(['error' => 'User not found.',], JsonResponse::HTTP_NOT_FOUND);
      }

      return new JsonResponse(['id' => $user->getId(),
                               'login' => $user->getLogin(),
                               'phone' => $user->getPhone(),]);
    }

    public function update(Request $request, ValidatorInterface $validator, EntityManagerInterface $entityManager, UserRepository $userRepository, Security $security): JsonResponse {
      $data = json_decode($request->getContent(), true);

      if(!is_array($data)) {
        return new JsonResponse(['error' => 'Invalid JSON.'], JsonResponse::HTTP_BAD_REQUEST);
      }

      $id = $data['id'] ?? $request->query->get('id');

      if(empty($id) || !ctype_digit((string)$id) || strlen((string)$id) > 8) {
        return new JsonResponse(['error' => 'Valid user id is required.'], JsonResponse::HTTP_BAD_REQUEST);
      }

      $apiUser = $security->getUser();

      if($security->isGranted('ROLE_USER') && $apiUser instanceof ApiUser && $apiUser->getUserId() !== (int)$id) {
        return new JsonResponse(['error' => 'Access denied.',], JsonResponse::HTTP_FORBIDDEN);
      }

      $user = $userRepository->find((int)$id);

      if(!$user) {
        return new JsonResponse(['error' => 'User not found.',], JsonResponse::HTTP_NOT_FOUND);
      }

      $dto = new CreateUserRequest();
      $dto->login = $data['login'] ?? null;
      $dto->phone = $data['phone'] ?? null;
      $dto->pass = $data['pass'] ?? null;

      $violations = $validator->validate($dto);

      if(count($violations) > 0) {
        $errors = [];

        foreach($violations as $violation) {
          $errors[$violation->getPropertyPath()][] = $violation->getMessage();
        }

        return new JsonResponse(['errors' => $errors,], JsonResponse::HTTP_BAD_REQUEST);
      }

      $usersWithSameLogin = $userRepository->findBy(['login' => $dto->login,]);

      foreach($usersWithSameLogin as $existingUser) {
        if($existingUser->getId() !== $user->getId() && password_verify($dto->pass, $existingUser->getPass())) {
          return new JsonResponse(['error' => 'User with this login and password already exists.',], JsonResponse::HTTP_CONFLICT);
        }
      }

      $user->setLogin($dto->login)
           ->setPhone($dto->phone)
           ->setPass(password_hash($dto->pass, PASSWORD_BCRYPT));

      $entityManager->flush();

      return new JsonResponse(['id' => $user->getId(),
                               'login' => $user->getLogin(),
                               'phone' => $user->getPhone(),]);
    }

    public function delete(Request $request, EntityManagerInterface $entityManager, UserRepository $userRepository): JsonResponse {
      $id = $request->query->get('id');

      if(empty($id) || !ctype_digit((string)$id) || strlen((string)$id) > 8) {
        return new JsonResponse(['error' => 'Valid user id is required.',], JsonResponse::HTTP_BAD_REQUEST);
      }

      $user = $userRepository->find((int)$id);

      if(!$user) {
        return new JsonResponse(['error' => 'User not found.',], JsonResponse::HTTP_NOT_FOUND);
      }

      $entityManager->remove($user);
      $entityManager->flush();

      return new JsonResponse(null, JsonResponse::HTTP_NO_CONTENT);
    }
  }