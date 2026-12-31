<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\DeleteAccountFormType;
use App\Form\EditProfileFormType;
use App\Form\UsernameFormType;
use App\Repository\ActivityRepository;
use App\Repository\XpTransactionRepository;
use App\Service\AccountDeleter;
use App\Service\AccountEditor;
use App\Service\LevelCalculator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class ProfileController extends AbstractController
{
    private const MODULE_LABELS = [
        'QCM Vocabulaire' => ['label' => 'Vocabulaire'],
        'Hiragana Calligraphie' => ['label' => 'Hiragana - Calligraphie'],
        'Hiragana Complétion' => ['label' => 'Hiragana - Complétion'],
        'Hiragana Assemblage' => ['label' => 'Hiragana - Assemblage'],
    ];

    #[Route('/profil', name: 'app_profile')]
    #[IsGranted('ROLE_USER')]
    public function index(
        XpTransactionRepository $xpTransactionRepository,
        ActivityRepository $activityRepository,
        LevelCalculator $levelCalculator,
        #[CurrentUser] User $user,
    ): Response {
        $xpTotal = $xpTransactionRepository->getTotalXpForUser($user);
        $globalProgression = $levelCalculator->calculProgress($xpTotal);

        $modules = [];
        foreach ($activityRepository->findAll() as $activity) {
            $config = self::MODULE_LABELS[$activity->getName()] ?? ['label' => $activity->getName()];

            $xpForActivity = $xpTransactionRepository->getTotalXpActivityForUser($user, $activity);

            $modules[] = [
                'label' => $config['label'],
                'progression' => $levelCalculator->calculProgress($xpForActivity),
            ];
        }

        return $this->render('profile/index.html.twig', [
            'globalProgression' => $globalProgression,
            'modules' => $modules,
        ]);
    }

    #[Route('/profil/modifier', name: 'app_profile_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function edit(Request $request, AccountEditor $accountEditor, #[CurrentUser] User $user): Response
    {
        $editProfileForm = $this->createForm(EditProfileFormType::class);
        $editProfileForm->handleRequest($request);

        $passwordError = null;
        $passwordChangeAttempted = false;

        if ($editProfileForm->isSubmitted() && $editProfileForm->isValid()) {
            $newEmail = $editProfileForm->get('email')->getData();
            $newPlainPassword = $editProfileForm->get('plainPassword')->getData();
            $currentPassword = $editProfileForm->get('currentPassword')->getData();

            if (null !== $newEmail || null !== $newPlainPassword) {
                try {
                    $accountEditor->updateProfile($user, $newEmail, $newPlainPassword, $currentPassword);

                    $this->addFlash('success', 'Votre compte a été mis à jour.');

                    return $this->redirectToRoute('app_profile_edit');
                } catch (BadCredentialsException $e) {
                    $passwordError = 'Mot de passe actuel incorrect.';
                    $passwordChangeAttempted = null !== $newPlainPassword;
                }
            }
        }

        return $this->render('profile/edit.html.twig', [
            'deleteAccountForm' => $this->createForm(DeleteAccountFormType::class),
            'editProfileForm' => $editProfileForm,
            'usernameForm' => $this->createForm(UsernameFormType::class, $user),
            'passwordError' => $passwordError,
            'passwordChangeAttempted' => $passwordChangeAttempted,
        ]);
    }

    #[Route('/profil/modifier/username', name: 'app_profile_edit_username', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function editUsername(
        Request $request,
        AccountEditor $accountEditor,
        #[CurrentUser] User $user,
    ): Response {
        $form = $this->createForm(UsernameFormType::class, $user);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            $this->addFlash('error', 'Nom d\'utilisateur invalide.');

            return $this->redirectToRoute('app_profile_edit');
        }

        $accountEditor->updateUsername($user, $form->get('username')->getData());

        $this->addFlash('success', 'Nom d\'utilisateur mis à jour.');

        return $this->redirectToRoute('app_profile_edit');
    }

    #[Route('/profil/supprimer', name: 'app_profile_delete', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function delete(
        Request $request,
        AccountDeleter $accountDeleter,
        Security $security,
        #[CurrentUser] User $user,
    ): Response {
        $form = $this->createForm(DeleteAccountFormType::class);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            $this->addFlash('error', 'Veuillez confirmer votre mot de passe.');

            return $this->redirectToRoute('app_profile_edit');
        }

        $submittedPassword = $form->get('password')->getData();

        try {
            $accountDeleter->delete($user, $submittedPassword);
        } catch (BadCredentialsException $e) {
            $this->addFlash('error', 'Mot de passe incorrect.');

            return $this->redirectToRoute('app_profile_edit');
        }

        $security->logout(false);

        $this->addFlash('success', 'Votre compte a été supprimé.');

        return $this->redirectToRoute('app_login');
    }
}
