<?php

namespace App\Controller;

use App\Entity\Calendar;
use App\Entity\Bookings;
use App\Entity\PointTransaction; // <-- ajouté
use App\Entity\PointTransactions;
use App\Form\CalendarType;
use App\Repository\ReviewsRepository;
use App\Repository\CalendarRepository;
use App\Repository\PointTransactionsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/calendar")
 */
class CalendarController extends AbstractController
{
    #[Route("/", name: "calendar_index", methods: ["GET"])]
    public function index(CalendarRepository $calendarRepository): Response
    {
        return $this->render('calendar/index.html.twig', [
            'calendars' => $calendarRepository->findAll(),
        ]);
    }

    #[Route("/new", name: "calendar_new", methods: ["GET", "POST"])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $calendar = new Calendar();
        $form = $this->createForm(CalendarType::class, $calendar);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Assure que la relation est bien définie (tutor)
            $calendar->setTutorId($this->getUser());
            $em->persist($calendar);
            $em->flush();

            // Ajout de points au tuteur
            $pointTransaction = new PointTransactions();
            $pointTransaction->setUserId($this->getUser());
            $pointTransaction->setDelta(2);
            $pointTransaction->setReason('Création d\'un créneau');
            $pointTransaction->setCreateAt(new \DateTimeImmutable());
            $em->persist($pointTransaction);
            $em->flush();

            return $this->redirectToRoute('dashboard_tutor');
        }

        return $this->render('calendar/new.html.twig', [
            'calendar' => $calendar,
            'form' => $form->createView(),
        ]);
    }

    #[Route("/{id}", name: "calendar_show", methods: ["GET"])]
    public function show(Calendar $calendar): Response
    {
        return $this->render('calendar/show.html.twig', [
            'calendar' => $calendar,
        ]);
    }

    #[Route("/{id}/edit", name: "calendar_edit", methods: ["GET", "POST"])]
    public function edit(Request $request, Calendar $calendar, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(CalendarType::class, $calendar);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            return $this->redirectToRoute('calendar_index');
        }

        return $this->render('calendar/edit.html.twig', [
            'calendar' => $calendar,
            'form' => $form->createView(),
        ]);
    }

    #[Route("/{id}", name: "calendar_delete", methods: ["DELETE"])]
    public function delete(Request $request, Calendar $calendar, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete' . $calendar->getId(), $request->request->get('_token'))) {
            $em->remove($calendar);
            $em->flush();
        }

        return $this->redirectToRoute('calendar_index');
    }

    #[Route("/dashboard", name: "calendar_dashboard", methods: ["GET"])]
    public function dashboard(CalendarRepository $calendarRepository): Response
    {
        $calendars = $calendarRepository->findAll();
        return $this->render('calendar/dashboard.html.twig', [
            'calendars' => $calendars,
        ]);
    }

    #[Route("/book/{id}", name: "calendar_book", methods: ["POST"])]
    public function book(Calendar $calendar, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();

        if (!$user || !in_array('ROLE_LEARNER', $user->getRoles(), true)) {
            throw $this->createAccessDeniedException("Accès refusé.");
        }

        foreach ($calendar->getBookings() as $booking) {
            if ($booking->getLearner()->getId() === $user->getId()) {
                $this->addFlash('warning', 'Vous avez déjà réservé ce créneau.');
                return $this->redirectToRoute('dashboard_learner');
            }
        }

        $booking = new Bookings();
        $booking->setCalendar($calendar);
        $booking->setLearner($user);
        $booking->setStatus('Réservé');

        $em->persist($booking);

        // Retirer 2 points à l'apprenant
        $pointTransaction = new PointTransactions();
        $pointTransaction->setUserId($user);
        $pointTransaction->setDelta(-2);
        $pointTransaction->setReason('Réservation d\'un créneau');
        $pointTransaction->setCreateAt(new \DateTimeImmutable());
        $em->persist($pointTransaction);

        $em->flush();

        $this->addFlash('success', 'Créneau réservé avec succès.');
        return $this->redirectToRoute('dashboard_learner');
    }

    #[Route('/cancel-booking/{id}', name: 'calendar_cancel_booking', methods: ['POST'])]
    public function cancelBooking(Bookings $booking, EntityManagerInterface $em): Response
    {
        if ($booking->getLearner() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $em->remove($booking);
        $em->flush();

        return $this->redirectToRoute('dashboard_learner');
    }

    #[Route('/dashboard/learner', name: 'dashboard_learner')]
public function learnerDashboard(
    CalendarRepository $calendarRepository,
    PointTransactionsRepository $pointTransactionsRepository,
    EntityManagerInterface $em // Ajouté pour accéder aux repos
): Response {
    $user = $this->getUser();

    $availableCalendars = $calendarRepository->findAll();

    // Récupérer les réservations de l'apprenant connecté
    $bookings = $em->getRepository(Bookings::class)->findBy(['learner' => $user]);

    // Calcul du solde des points
    $transactions = $pointTransactionsRepository->findBy(['user_id' => $user]);
    $totalPoints = array_reduce($transactions, fn($sum, $tx) => $sum + $tx->getDelta(), 0);

    return $this->render('dashboard/learner.html.twig', [
        'availableCalendars' => $availableCalendars,
        'totalPoints' => $totalPoints,
        'bookings' => $bookings,  // variable maintenant définie
    ]);
}

    #[Route('/dashboard/tutor', name: 'dashboard_tutor')]
    #[Route('/dashboard/tutor', name: 'dashboard_tutor')]
public function tutorDashboard(
    CalendarRepository $calendarRepo,
    PointTransactionsRepository $pointTransactionsRepo,
    ReviewsRepository $reviewsRepo
): Response {
    $user = $this->getUser();

    if (!$user || !in_array('ROLE_TUTOR', $user->getRoles(), true)) {
        throw $this->createAccessDeniedException('Accès réservé aux tuteurs.');
    }

    // Récupérer les créneaux du tuteur (attention au champ relationnel)
    $calendars = $calendarRepo->findBy(['tutor_id' => $user]);

    // Récupérer les reviews des créneaux du tuteur
    $reviews = $reviewsRepo->createQueryBuilder('r')
        ->join('r.booking', 'b')
        ->join('b.calendar', 'c')
        ->where('c.tutor_id = :tutor_id')
        ->setParameter('tutor_id', $user)
        ->getQuery()
        ->getResult();

    // Calcul du total points
    $transactions = $pointTransactionsRepo->findBy(['user_id' => $user]);
    $totalPoints = array_reduce($transactions, fn($sum, $tx) => $sum + $tx->getDelta(), 0);

    return $this->render('dashboard/tutor.html.twig', [
        'calendars' => $calendars,
        'reviews' => $reviews,
        'totalPoints' => $totalPoints,
    ]);
}

}
