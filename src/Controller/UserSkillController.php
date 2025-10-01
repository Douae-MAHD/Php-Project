<?php

namespace App\Controller;

use App\Entity\UserSkill;
use App\Form\UserSkill1Type;
use App\Repository\UserSkillRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/user/skill')]
class UserSkillController extends AbstractController
{
    #[Route('/', name: 'app_user_skill_index', methods: ['GET'])]
    public function index(UserSkillRepository $repo): Response
    {
        $userSkills = $repo->findAll();

        return $this->render('user_skill/index.html.twig', [
            'user_skills' => $userSkills,
        ]);
    }

    #[Route('/new', name: 'app_user_skill_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $userSkill = new UserSkill();
        $form = $this->createForm(UserSkill1Type::class, $userSkill);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($userSkill);
            $em->flush();

            return $this->redirectToRoute('app_user_skill_index', [], Response::HTTP_SEE_OTHER);
        }

        // renderForm inclut form_start()/form_end() et le view()
        return $this->renderForm('user_skill/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_user_skill_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(UserSkill $userSkill): Response
    {
        return $this->render('user_skill/show.html.twig', [
            'user_skill' => $userSkill,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_user_skill_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, UserSkill $userSkill, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(UserSkill1Type::class, $userSkill);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            return $this->redirectToRoute('app_user_skill_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->renderForm('user_skill/edit.html.twig', [
            'form' => $form,
            'user_skill' => $userSkill,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_user_skill_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, UserSkill $userSkill, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$userSkill->getId(), $request->request->get('_token'))) {
            $em->remove($userSkill);
            $em->flush();
        }

        return $this->redirectToRoute('app_user_skill_index', [], Response::HTTP_SEE_OTHER);
    }
}
