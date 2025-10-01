<?php

namespace App\Controller;

use App\Entity\Reviews;
use App\Entity\Bookings;
use App\Form\ReviewsType;
use App\Repository\ReviewsRepository;
use App\Repository\BookingsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/reviews')]
class ReviewsController extends AbstractController
{
    #[Route('/', name: 'app_reviews_index', methods: ['GET'])]
    public function index(ReviewsRepository $reviewsRepository): Response
    {
        return $this->render('reviews/index.html.twig', [
            'reviews' => $reviewsRepository->findAll(),
        ]);
    }

    #[Route('/new/{bookingId}', name: 'app_reviews_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        BookingsRepository $bookingsRepository,
        ReviewsRepository $reviewsRepository,
        EntityManagerInterface $em,
        int $bookingId
    ): Response {
        $booking = $bookingsRepository->find($bookingId);

        if (!$booking) {
            throw $this->createNotFoundException("Réservation (Booking) non trouvée.");
        }

        $calendar = $booking->getCalendar();
        if (new \DateTimeImmutable() < $calendar->getEnd()) {
            throw $this->createAccessDeniedException("Vous ne pouvez laisser un avis qu'après la fin de la réservation.");
        }

        $existingReview = $reviewsRepository->findOneBy(['booking' => $booking]);
        if ($existingReview) {
            $this->addFlash('warning', 'Un avis a déjà été laissé pour cette réservation.');
            return $this->redirectToRoute('app_reviews_index');
        }

        $review = new Reviews();
        $review->setBooking($booking);

        $form = $this->createForm(ReviewsType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($review);
            $em->flush();

            $this->addFlash('success', 'Merci pour votre avis !');
            return $this->redirectToRoute('dashboard');
        }

        return $this->render('reviews/new.html.twig', [
            'review' => $review,
            'form' => $form->createView(),
            'booking' => $booking,
            'calendar' => $calendar,
            'tutorName' => $calendar->getTutorId()?->getDisplayName(),  // <-- ici
            'skillName' => $calendar->getSkillId()?->getName(),
        ]);

    }

    #[Route('/{id}', name: 'app_reviews_show', methods: ['GET'])]
    public function show(Reviews $review): Response
    {
        $calendar = $review->getBooking()?->getCalendar();
        return $this->render('reviews/show.html.twig', [
            'review' => $review,
            'calendar' => $calendar,
            'tutorName' => $calendar?->getTutorId()?->getDisplayName(),  // <-- ici aussi
            'skillName' => $calendar?->getSkillId()?->getName(),
        ]);

    }

    #[Route('/{id}/edit', name: 'app_reviews_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Reviews $review, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ReviewsType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            return $this->redirectToRoute('app_reviews_index');
        }

        return $this->render('reviews/edit.html.twig', [
            'review' => $review,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'app_reviews_delete', methods: ['POST'])]
    public function delete(Request $request, Reviews $review, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete' . $review->getId(), $request->request->get('_token'))) {
            $em->remove($review);
            $em->flush();
        }

        return $this->redirectToRoute('app_reviews_index');
    }
}