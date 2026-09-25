<?php

namespace App\Controller;

use App\Entity\Photo;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PhotoController extends AbstractController
{
    #[Route('/photo/ajouter', name: 'app_photo_add', methods: ['GET', 'POST'])]
    public function add(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        /** @var User $user */
        $user = $this->getUser();

        $error = null;

        if ($request->isMethod('POST')) {

            if (!$this->isCsrfTokenValid(
                'upload_photo',
                $request->request->get('_token')
            )) {
                $error = 'Le formulaire est invalide. Veuillez réessayer.';
            } else {

                $file = $request->files->get('photo');

                if (!$file) {
                    $error = 'Veuillez sélectionner une photo.';
                } elseif (!$file->isValid()) {
                    $error = 'Une erreur est survenue pendant l’envoi de la photo.';
                } else {

                    $size = $file->getSize();
                    $mimeType = $file->getMimeType();

                    if ($size === null || $size > 5 * 1024 * 1024) {
                        $error = 'La photo ne doit pas dépasser 5 Mo.';
                    } elseif (!in_array(
                        $mimeType,
                        ['image/jpeg', 'image/png'],
                        true
                    )) {
                        $error = 'Seuls les formats JPEG et PNG sont autorisés.';
                    } else {

                        $extension = $mimeType === 'image/jpeg'
                            ? 'jpg'
                            : 'png';

                        $filename = bin2hex(random_bytes(16)) . '.' . $extension;

                        $uploadDirectory =
                            $this->getParameter('kernel.project_dir')
                            . '/public/uploads';

                        if (!is_dir($uploadDirectory)) {
                            mkdir($uploadDirectory, 0775, true);
                        }

                        $destination = $uploadDirectory . '/' . $filename;

                        try {

                            $file->move(
                                $uploadDirectory,
                                $filename
                            );

                            $photo = new Photo();

                            $photo->setFilename($filename);
                            $photo->setSize((int) $size);
                            $photo->setMimeType($mimeType);
                            $photo->setCreatedAt(new \DateTime());
                            $photo->setUser($user);

                            $entityManager->persist($photo);
                            $entityManager->flush();

                            $this->addFlash(
                                'success',
                                'Photo ajoutée avec succès.'
                            );

                            return $this->redirectToRoute('app_gallery');

                        } catch (FileException $exception) {

                            $error =
                                'Impossible d’enregistrer la photo. Veuillez réessayer.';

                        } catch (\Throwable $exception) {

                            if (file_exists($destination)) {
                                unlink($destination);
                            }

                            $error =
                                'Une erreur est survenue lors de l’enregistrement de la photo.';
                        }
                    }
                }
            }
        }

        return $this->render('photo/index.html.twig', [
            'error' => $error,
        ]);
    }

    #[Route('/photo/ordre/{id}', name: 'app_photo_ordre', methods: ['POST'])]
    public function setOrdre(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        /** @var User $user */
        $user = $this->getUser();

        $photo = $entityManager
            ->getRepository(Photo::class)
            ->find($id);

        if (
            !$photo
            || !$photo->getUser()
            || $photo->getUser()->getId() !== $user->getId()
        ) {
            throw $this->createAccessDeniedException(
                'Photo introuvable ou non autorisée.'
            );
        }

        if (!$this->isCsrfTokenValid(
            'ordre_photo_' . $photo->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Le formulaire est invalide.'
            );
        }

        $ordre = trim((string) $request->request->get('ordre'));

        if ($ordre === '') {

            $photo->setOrdre(null);

            $message = 'La photo est maintenant non publiée.';

        } elseif (!ctype_digit($ordre) || (int) $ordre <= 0) {

            $this->addFlash(
                'error',
                'L’ordre doit être un nombre entier positif.'
            );

            return $this->redirectToRoute('app_gallery');

        } else {

            $photo->setOrdre((int) $ordre);

            $message = 'Ordre mis à jour avec succès.';
        }

        $entityManager->flush();

        $this->addFlash(
            'success',
            $message
        );

        return $this->redirectToRoute('app_gallery');
    }

    #[Route('/photo/delete/{id}', name: 'app_photo_delete', methods: ['POST'])]
    public function delete(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        /** @var User $user */
        $user = $this->getUser();

        $photo = $entityManager
            ->getRepository(Photo::class)
            ->find($id);

        if (
            !$photo
            || !$photo->getUser()
            || $photo->getUser()->getId() !== $user->getId()
        ) {
            throw $this->createAccessDeniedException(
                'Photo introuvable ou non autorisée.'
            );
        }

        if (!$this->isCsrfTokenValid(
            'delete_photo_' . $photo->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Le formulaire est invalide.'
            );
        }

        $filePath =
            $this->getParameter('kernel.project_dir')
            . '/public/uploads/'
            . $photo->getFilename();

        if (file_exists($filePath)) {
            unlink($filePath);
        }

        $entityManager->remove($photo);
        $entityManager->flush();

        $this->addFlash(
            'success',
            'Photo supprimée avec succès.'
        );

        return $this->redirectToRoute('app_gallery');
    }
}