<?php

namespace App\Controller;

use App\Repository\CalendarRepository;
use App\Repository\ReviewsRepository;
use App\Repository\BookingsRepository;
use App\Repository\PointTransactionsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'dashboard')]
    public function index(
        Request $request,
        ReviewsRepository $reviewsRepo,
        CalendarRepository $calendarRepo,
        BookingsRepository $bookingsRepo,
        PointTransactionsRepository $pointTransactionsRepo
    ): Response {
        $user = $this->getUser();

        if (!$user) {
            throw $this->createAccessDeniedException('Vous devez être connecté.');
        }

        $transactions = $pointTransactionsRepo->findBy(['user_id' => $user]);
        $totalPoints = array_sum(array_map(fn($t) => $t->getDelta(), $transactions));

        if (in_array('ROLE_TUTOR', $user->getRoles(), true)) {
            $calendars = $calendarRepo->findBy(['tutor_id' => $user]);
            $reviews = $reviewsRepo->createQueryBuilder('r')
                ->join('r.booking', 'b')
                ->join('b.calendar', 'c')
                ->where('c.tutor_id = :tutorId')
                ->setParameter('tutorId', $user)
                ->getQuery()
                ->getResult();

            return $this->render('dashboard/tutor.html.twig', [
                'calendars' => $calendars,
                'totalPoints' => $totalPoints,
                'reviews' => $reviews,
                
            ]);
        }

        if (in_array('ROLE_LEARNER', $user->getRoles(), true)) {
            $bookings = $bookingsRepo->findBy(['learner' => $user]);
            $pastBookings = $bookingsRepo->findPastBookingsByUser($user);

            // 🔍 Récupérer les paramètres de filtrage
            $title = $request->query->get('title');
            $date = $request->query->get('date');

            // 🔍 Si des filtres sont actifs, les appliquer dynamiquement
            if ($title || $date) {
                $qb = $calendarRepo->createQueryBuilder('c')
                    ->leftJoin('c.bookings', 'b')
                    ->andWhere('b.id IS NULL')
                    ->andWhere('c.start > :now')
                    ->setParameter('now', new \DateTime())
                    ->orderBy('c.start', 'ASC');

                if ($title) {
                    $qb->andWhere('LOWER(c.title) LIKE :title')
                        ->setParameter('title', '%' . strtolower($title) . '%');
                }

                if ($date) {
                    $dateObj = new \DateTime($date);
                    $start = (clone $dateObj)->setTime(0, 0, 0);
                    $end = (clone $dateObj)->setTime(23, 59, 59);

                    $qb->andWhere('c.start BETWEEN :start AND :end')
                        ->setParameter('start', $start)
                        ->setParameter('end', $end);
                }

                $allCalendars = $qb->getQuery()->getResult();
            } else {
                // ⚙️ Par défaut, afficher les créneaux futurs
                $allCalendars = $calendarRepo->findFutureCalendars();
            }

            $reviews = $reviewsRepo->findBy(['booking' => $bookings]);
            $reviewsByBooking = [];
            foreach ($reviews as $review) {
                $reviewsByBooking[$review->getBooking()->getId()] = $review;
            }

            return $this->render('dashboard/learner.html.twig', [
                'bookings' => $bookings,
                'availableCalendars' => $allCalendars,
                'totalPoints' => $totalPoints,
                'pastBookings' => $pastBookings,
                'reviewsByBooking' => $reviewsByBooking,
                
            ]);
        }

        throw $this->createAccessDeniedException('Rôle utilisateur inconnu.');
    }
}
