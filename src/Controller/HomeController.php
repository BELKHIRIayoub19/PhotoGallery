<?php

namespace App\Controller;

use App\Entity\Photo;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        EntityManagerInterface $entityManager
    ): Response {
        $publishedPhotos = $entityManager
            ->getRepository(Photo::class)
            ->findPublished();

        $photosByUser = [];

        foreach ($publishedPhotos as $photo) {
            $user = $photo->getUser();

            if (!$user) {
                continue;
            }

            $userId = $user->getId();

            if (!isset($photosByUser[$userId])) {
                $photosByUser[$userId] = [
                    'user' => $user,
                    'photos' => [],
                ];
            }

            $photosByUser[$userId]['photos'][] = $photo;
        }

        $userGalleries = array_values($photosByUser);

        shuffle($userGalleries);

        $randomPhotos = [];

        foreach ($userGalleries as $gallery) {
            $userPhotos = $gallery['photos'];

            shuffle($userPhotos);

            $selectedPhotos = array_slice($userPhotos, 0, 3);

            foreach ($selectedPhotos as $photo) {
                $randomPhotos[] = $photo;
            }
        }

        $users = $entityManager
            ->getRepository(User::class)
            ->createQueryBuilder('u')
            ->join('u.photos', 'p')
            ->where('p.ordre IS NOT NULL')
            ->groupBy('u.id')
            ->orderBy('u.pseudo', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('home/index.html.twig', [
            'randomPhotos' => $randomPhotos,
            'users' => $users,
        ]);
    }
}