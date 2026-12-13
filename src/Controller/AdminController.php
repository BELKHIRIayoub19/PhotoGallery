<?php

namespace App\Controller;

use App\Entity\Photo;
use App\Entity\User;
use App\Repository\PhotoRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin', methods: ['GET'])]
    public function index(
        UserRepository $userRepository,
        PhotoRepository $photoRepository
    ): Response {
        return $this->render('admin/index.html.twig', [
            'users' => $userRepository->findBy([], ['id' => 'DESC']),
            'photos' => $photoRepository->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/admin/user/{id}/role', name: 'app_admin_user_role', methods: ['POST'])]
    public function toggleRole(
        int $id,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $em
    ): Response {
        $user = $userRepository->find($id);

        if (!$user) {
            throw $this->createNotFoundException('Utilisateur introuvable.');
        }

        if (!$this->isCsrfTokenValid('admin_role_'.$id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        if ($this->getUser() === $user) {
            $this->addFlash('error', 'Vous ne pouvez pas modifier votre propre rôle.');
            return $this->redirectToRoute('app_admin');
        }

        $roles = array_values(array_diff($user->getRoles(), ['ROLE_USER']));

        if (in_array('ROLE_ADMIN', $roles, true)) {
            $roles = array_values(array_diff($roles, ['ROLE_ADMIN']));
            $message = 'Le rôle administrateur a été retiré.';
        } else {
            $roles[] = 'ROLE_ADMIN';
            $message = 'Utilisateur promu administrateur.';
        }

        $user->setRoles($roles);
        $em->flush();

        $this->addFlash('success', $message);

        return $this->redirectToRoute('app_admin');
    }

    #[Route('/admin/user/{id}/block', name: 'app_admin_user_block', methods: ['POST'])]
    public function toggleBlock(
        int $id,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $em
    ): Response {
        $user = $userRepository->find($id);

        if (!$user) {
            throw $this->createNotFoundException('Utilisateur introuvable.');
        }

        if (!$this->isCsrfTokenValid('admin_block_'.$id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        if ($this->getUser() === $user) {
            $this->addFlash('error', 'Vous ne pouvez pas bloquer votre propre compte.');
            return $this->redirectToRoute('app_admin');
        }

        $user->setBlocked(!(bool) $user->isBlocked());

        $em->flush();

        $this->addFlash('success', $user->isBlocked()
            ? 'Utilisateur bloqué.'
            : 'Utilisateur débloqué.'
        );

        return $this->redirectToRoute('app_admin');
    }

    #[Route('/admin/user/{id}/delete', name: 'app_admin_user_delete', methods: ['POST'])]
    public function deleteUser(
        int $id,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $em
    ): Response {
        $user = $userRepository->find($id);

        if (!$user) {
            throw $this->createNotFoundException('Utilisateur introuvable.');
        }

        if (!$this->isCsrfTokenValid('admin_delete_user_'.$id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        if ($this->getUser() === $user) {
            $this->addFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            return $this->redirectToRoute('app_admin');
        }

        $filenames = [];

        foreach ($user->getPhotos() as $photo) {
            $filenames[] = $photo->getFilename();
            $em->remove($photo);
        }

        $em->remove($user);
        $em->flush();

        foreach ($filenames as $filename) {
            $this->removeUploadedFile($filename);
        }

        $this->addFlash('success', 'Utilisateur et ses photos supprimés.');

        return $this->redirectToRoute('app_admin');
    }

    #[Route('/admin/photo/{id}/delete', name: 'app_admin_photo_delete', methods: ['POST'])]
    public function deletePhoto(
        int $id,
        Request $request,
        PhotoRepository $photoRepository,
        EntityManagerInterface $em
    ): Response {
        $photo = $photoRepository->find($id);

        if (!$photo) {
            throw $this->createNotFoundException('Photo introuvable.');
        }

        if (!$this->isCsrfTokenValid('admin_delete_photo_'.$id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $filename = $photo->getFilename();

        $em->remove($photo);
        $em->flush();

        $this->removeUploadedFile($filename);

        $this->addFlash('success', 'Photo supprimée avec succès.');

        return $this->redirectToRoute('app_admin');
    }

    private function removeUploadedFile(?string $filename): void
    {
        if (!$filename) {
            return;
        }

        $filename = basename($filename);

        if ($filename === '.' || $filename === '..') {
            return;
        }

        $path = $this->getParameter('kernel.project_dir')
            . '/public/uploads/'
            . $filename;

        if (is_file($path)) {
            @unlink($path);
        }
    }
}