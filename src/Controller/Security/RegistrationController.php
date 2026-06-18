<?php

declare(strict_types=1);

namespace App\Controller\Security;

use App\Entity\Donor;
use App\Entity\Role;
use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Repository\RoleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function registerDonor(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        RoleRepository $roleRepository,
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $form->get('plainPassword')->getData();
            $userRole = $roleRepository->findOneBy(['name' => Role::USER])
                ?? (new Role())->setName(Role::USER)->setDescription('Пользователь');

            if (!$userRole->getId()) {
                $entityManager->persist($userRole);
            }

            $user->setRole($userRole);
            $user->setUsername((string) preg_replace('/@.*/', '', $user->getEmail()));
            $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));

            $donor = (new Donor())
                ->setUser($user)
                ->setFirstName((string) preg_replace('/@.*/', '', $user->getEmail()))
                ->setLastName('Донор')
                ->setEmail($user->getEmail())
                ->setType(Donor::TYPE_INDIVIDUAL);

            $entityManager->persist($user);
            $entityManager->persist($donor);
            $entityManager->flush();

            $this->addFlash('success', 'Регистрация донора успешна. Войдите в систему.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}
