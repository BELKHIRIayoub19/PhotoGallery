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
    /**
     * Ajouter une photo
     */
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

            // Vérification CSRF
            if (!$this->isCsrfTokenValid(
                'upload_photo',
                $request->request->get('_token')
            )) {
                $error = 'Le formulaire est invalide. Veuillez réessayer.';
            } else {

                // Récupération du fichier
                $file = $request->files->get('photo');

                if (!$file) {
                    $error = 'Veuillez sélectionner une photo.';
                } elseif (!$file->isValid()) {
                    $error = 'Une erreur est survenue pendant l’envoi de la photo.';
                } else {

                    $size = $file->getSize();
                    $mimeType = $file->getMimeType();

                    // Taille maximale : 5 Mo
                    if ($size === null || $size > 5 * 1024 * 1024) {

                        $error = 'La photo ne doit pas dépasser 5 Mo.';

                    // Formats autorisés
                    } elseif (!in_array(
                        $mimeType,
                        ['image/jpeg', 'image/png'],
                        true
                    )) {

                        $error = 'Seuls les formats JPEG et PNG sont autorisés.';

                    } else {

                        // Extension
                        $extension = $mimeType === 'image/jpeg'
                            ? 'jpg'
                            : 'png';

                        // Nom unique
                        $filename = bin2hex(random_bytes(16)) . '.' . $extension;

                        // Dossier uploads
                        $uploadDirectory =
                            $this->getParameter('kernel.project_dir')
                            . '/public/uploads';

                        if (!is_dir($uploadDirectory)) {
                            mkdir($uploadDirectory, 0775, true);
                        }

                        $destination = $uploadDirectory . '/' . $filename;

                        try {

                            // Déplacement du fichier
                            $file->move(
                                $uploadDirectory,
                                $filename
                            );

                            // Création de l'objet Photo
                            $photo = new Photo();

                            $photo->setFilename($filename);
                            $photo->setSize((int) $size);
                            $photo->setMimeType($mimeType);
                            $photo->setCreatedAt(new \DateTime());
                            $photo->setUser($user);

                            // Sauvegarde en BDD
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

                            // Si la BDD échoue après l'upload,
                            // on supprime le fichier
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


    /**
     * Modifier l'ordre / publier ou dépublier une photo
     */
    #[Route('/photo/ordre/{id}', name: 'app_photo_ordre', methods: ['POST'])]
    public function setOrdre(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        /** @var User $user */
        $user = $this->getUser();

        // Recherche de la photo
        $photo = $entityManager
            ->getRepository(Photo::class)
            ->find($id);

        // Vérifier que la photo appartient bien à l'utilisateur
        if (!$photo || $photo->getUser() !== $user) {
            throw $this->createAccessDeniedException(
                'Photo introuvable ou non autorisée.'
            );
        }

        // Vérification CSRF
        $token = $request->request->get('_token');

        if (!$this->isCsrfTokenValid(
            'ordre_photo_' . $photo->getId(),
            $token
        )) {
            throw $this->createAccessDeniedException(
                'Le formulaire est invalide.'
            );
        }

        // Récupération de l'ordre
        $ordre = trim(
            (string) $request->request->get('ordre')
        );

        // Champ vide = photo non publiée
        if ($ordre === '') {

            $photo->setOrdre(null);

            $message = 'La photo est maintenant non publiée.';

        // Vérification que l'ordre est un entier positif
        } elseif (!ctype_digit($ordre) || (int) $ordre <= 0) {

            $this->addFlash(
                'error',
                'L’ordre doit être un nombre entier positif.'
            );

            return $this->redirectToRoute('app_gallery');

        } else {

            // Enregistrement de l'ordre
            $photo->setOrdre((int) $ordre);

            $message = 'Ordre mis à jour avec succès.';
        }

        // Sauvegarde
        $entityManager->flush();

        $this->addFlash(
            'success',
            $message
        );

        return $this->redirectToRoute('app_gallery');
    }


    /**
     * Supprimer une photo
     */
    #[Route('/photo/supprimer/{id}', name: 'app_photo_delete', methods: ['POST'])]
    public function delete(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        /** @var User $user */
        $user = $this->getUser();

        // Recherche de la photo
        $photo = $entityManager
            ->getRepository(Photo::class)
            ->find($id);

        // Vérifier que la photo existe
        // et qu'elle appartient à l'utilisateur connecté
        if (!$photo || $photo->getUser() !== $user) {
            throw $this->createAccessDeniedException(
                'Photo introuvable ou non autorisée.'
            );
        }

        // Vérification CSRF
        if (!$this->isCsrfTokenValid(
            'delete_photo_' . $photo->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Le formulaire est invalide.'
            );
        }

        // Récupérer le nom du fichier avant suppression
        $filename = $photo->getFilename();

        // Supprimer la photo de la BDD
        $entityManager->remove($photo);
        $entityManager->flush();

        // Chemin du fichier physique
        $filePath =
            $this->getParameter('kernel.project_dir')
            . '/public/uploads/'
            . $filename;

        // Supprimer le fichier physique
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        $this->addFlash(
            'success',
            'Photo supprimée avec succès.'
        );

        return $this->redirectToRoute('app_gallery');
    }
}