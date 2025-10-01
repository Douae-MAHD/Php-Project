<?php

namespace App\Controller;

use App\Entity\Bookings;
use App\Entity\Calendar;
use App\Form\BookingsType;
use App\Repository\BookingsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/bookings')]
class BookingsController extends AbstractController
{
    #[Route('/', name: 'app_bookings_index', methods: ['GET'])]
    public function index(BookingsRepository $bookingsRepository): Response
    {
        return $this->render('bookings/index.html.twig', [
            'bookings' => $bookingsRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_bookings_new_general', methods: ['GET', 'POST'])]
    public function newGeneral(Request $request, EntityManagerInterface $entityManager): Response
    {
        $booking = new Bookings();
        $form = $this->createForm(BookingsType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($booking);
            $entityManager->flush();

            return $this->redirectToRoute('app_bookings_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('bookings/new.html.twig', [
            'booking' => $booking,
            'form' => $form,
        ]);
    }

    #[Route('/new/{calendarId}', name: 'app_bookings_new_with_calendar', methods: ['GET', 'POST'])]
    public function newWithCalendar(Request $request, int $calendarId, EntityManagerInterface $em): Response
    {
        $booking = new Bookings();

        $calendar = $em->getRepository(Calendar::class)->find($calendarId);
        if (!$calendar) {
            throw $this->createNotFoundException('Créneau introuvable.');
        }

        $booking->setCalendar($calendar);
        $booking->setLearner($this->getUser());
        $booking->setStatus('BOOKED');
        $booking->setCreatedAt(new \DateTimeImmutable());

        $form = $this->createForm(BookingsType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($booking);
            $em->flush();

            return $this->redirectToRoute('app_bookings_index');
        }

        return $this->renderForm('bookings/new.html.twig', [
            'booking' => $booking,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_bookings_show', methods: ['GET'])]
    public function show(Bookings $booking): Response
    {
        return $this->render('bookings/show.html.twig', [
            'booking' => $booking,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_bookings_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Bookings $booking, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(BookingsType::class, $booking);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_bookings_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('bookings/edit.html.twig', [
            'booking' => $booking,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_bookings_delete', methods: ['POST'])]
    public function delete(Request $request, Bookings $booking, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $booking->getId(), $request->request->get('_token'))) {
            $entityManager->remove($booking);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_bookings_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/calendar/{id}/book', name: 'calendar_book', methods: ['POST'])]
    public function book(Calendar $calendar, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();

        // Vérifier que l'utilisateur est un learner
        if (!in_array('ROLE_LEARNER', $user->getRoles())) {
            throw $this->createAccessDeniedException('Seuls les apprenants peuvent réserver.');
        }

        // Vérifier que l'apprenant n'a pas déjà réservé ce créneau
        foreach ($calendar->getBookings() as $booking) {
            if ($booking->getLearner() === $user) {
                $this->addFlash('error', 'Vous avez déjà réservé ce créneau.');
                return $this->redirectToRoute('dashboard');
            }
        }

        // Création de la réservation
        $booking = new Bookings();
        $booking->setCalendar($calendar);
        $booking->setLearner($user);
        $booking->setStatus('EN_ATTENTE');
        $booking->setCreatedAt(new \DateTimeImmutable());

        $em->persist($booking);
        $em->flush();

        $this->addFlash('success', 'Réservation enregistrée avec succès.');
        return $this->redirectToRoute('dashboard');
    }
}
