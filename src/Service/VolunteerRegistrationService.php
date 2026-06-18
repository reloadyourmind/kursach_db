<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Role;
use App\Entity\User;
use App\Entity\Volunteer;
use App\Repository\RoleRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class VolunteerRegistrationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RoleRepository $roleRepository,
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function register(Volunteer $volunteer, string $username, string $plainPassword): User
    {
        if ($this->userRepository->findOneBy(['email' => $volunteer->getEmail()])) {
            throw new BadRequestHttpException('Пользователь с таким email уже зарегистрирован.');
        }

        if ($this->userRepository->findOneBy(['username' => $username])) {
            throw new BadRequestHttpException('Этот логин уже занят.');
        }

        $role = $this->roleRepository->findOneBy(['name' => Role::VOLUNTEER])
            ?? (new Role())->setName(Role::VOLUNTEER)->setDescription('Волонтёр');

        if (!$role->getId()) {
            $this->entityManager->persist($role);
        }

        $user = (new User())
            ->setEmail((string) $volunteer->getEmail())
            ->setUsername($username)
            ->setRole($role);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));

        $volunteer->setUser($user);

        $this->entityManager->persist($user);
        $this->entityManager->persist($volunteer);
        $this->entityManager->flush();

        return $user;
    }
}
