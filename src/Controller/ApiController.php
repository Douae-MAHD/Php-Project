<?php

namespace App\Controller;

use App\Entity\Calendar;
use App\Repository\CalendarRepository;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ApiController extends AbstractController
{
    /**
     * @Route("/api/events", name="api_events", methods={"GET"})
     */
    public function getEvents(CalendarRepository $calendarRepository): JsonResponse
    {
        $events = $calendarRepository->findAll();
        $data = [];

        foreach ($events as $event) {
            $data[] = [
                'id' => $event->getId(),
                'title' => $event->getTitle(),
                'start' => $event->getStart()->format('Y-m-d H:i:s'),
                'end' => $event->getEnd()->format('Y-m-d H:i:s'),
                'description' => $event->getDescription(),
                'backgroundColor' => $event->getBackgroundColor(),
                'borderColor' => $event->getBorderColor(),
                'textColor' => $event->getTextColor(),
                'allDay' => $event->getAllDay(),
                'tutor' => $event->getTutorId()?->getId(),
                'skill' => $event->getSkillId()?->getId(),
                'format' => $event->getFormat(),
                'location' => $event->getLocation(),
                'status' => $event->getStatus(),
            ];
        }

        return new JsonResponse($data);
    }

    /**
     * @Route("/api/{id}/edit", name="api_event_edit", methods={"PUT"})
     */
    public function majEvent(?Calendar $calendar, Request $request, EntityManagerInterface $em): Response
    {
        $donnees = json_decode($request->getContent());

        if (
            isset(
                $donnees->title, $donnees->start, $donnees->description,
                $donnees->backgroundColor, $donnees->borderColor, $donnees->textColor,
                $donnees->tutor_id, $donnees->skill_id, $donnees->format,
                $donnees->location, $donnees->status
            )
        ) {
            $code = 200;

            if (!$calendar) {
                $calendar = new Calendar();
                $code = 201;
            }

            $calendar->setTitle($donnees->title);
            $calendar->setDescription($donnees->description);
            $calendar->setStart(new DateTime($donnees->start));
            $calendar->setEnd($donnees->allDay ? new DateTime($donnees->start) : new DateTime($donnees->end));
            $calendar->setAllDay($donnees->allDay);
            $calendar->setBackgroundColor($donnees->backgroundColor);
            $calendar->setBorderColor($donnees->borderColor);
            $calendar->setTextColor($donnees->textColor);
            $calendar->setFormat($donnees->format);
            $calendar->setLocation($donnees->location);
            $calendar->setStatus($donnees->status);

            $tutor = $em->getRepository(User::class)->find($donnees->tutor_id);
            $skill = $em->getRepository(Skill::class)->find($donnees->skill_id);
            if ($tutor && $skill) {
                $calendar->setTutorId($tutor);
                $calendar->setSkillId($skill);
            }

            $em->persist($calendar);
            $em->flush();

            return new Response('OK', $code);
        }

        return new Response('Données incomplètes', 400);
    }
}
