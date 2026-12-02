<?php

namespace App\Controller;

use App\Entity\Task;
use App\Entity\User;
use App\Form\TaskType;
use App\Repository\TaskRepository;
use App\Service\TaskManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TaskController extends AbstractController
{
    #[Route('/tasks', name: 'app_task_index')]
    public function index(Request $request, TaskRepository $taskRepository): Response
    {
        $user = $this->getUser();
        $status = $request->query->get('status');
        $search = $request->query->get('search');

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        if ($status === 'done') {
            $isDone = true;
        } elseif ($status === 'pending') {
            $isDone = false;
        }

        $tasks = $taskRepository->findFilteredTasks($user, $isDone ?? null, $search);

        return $this->render('task/index.html.twig', [
            'tasks' => $tasks,
            'isDone' => $isDone ?? null,
            'search' => $search,
        ]);
    }

    #[Route('/tasks/new', name: 'app_task_new')]
    public function new(Request $request, TaskManager $taskManager): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $task = new Task();

        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $taskManager->createTask($task, $user);

            $this->addFlash('success', 'La tâche a bien été créée.');

            return $this->redirectToRoute('app_task_index');
        }

        return $this->render('task/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/tasks/{id}', name: 'app_task_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, TaskRepository $taskRepository, TaskManager $taskManager): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $task = $taskRepository->find($id);

        if (!$task) {
            throw $this->createNotFoundException('Tâche introuvable.');
        }

        $taskManager->denyAccessUnlessOwner($task, $user);

        return $this->render('task/show.html.twig', [
            'task' => $task,
        ]);
    }

    #[Route('/tasks/{id}/edit', name: 'app_task_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request, TaskRepository $taskRepository, TaskManager $taskManager): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $task = $taskRepository->find($id);

        if (!$task) {
            throw $this->createNotFoundException('Tâche introuvable.');
        }

        $taskManager->denyAccessUnlessOwner($task, $user);

        $form = $this->createForm(TaskType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $taskManager->updateTask();

            $this->addFlash('success', 'La tâche a bien été modifiée.');

            return $this->redirectToRoute('app_task_index');
        }

        return $this->render('task/edit.html.twig', [
            'task' => $task,
            'form' => $form,
        ]);
    }

    #[Route('/tasks/{id}/toggle', name: 'app_task_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggle(int $id, Request $request, TaskRepository $taskRepository, TaskManager $taskManager): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $task = $taskRepository->find($id);

        if (!$task) {
            throw $this->createNotFoundException('Tâche introuvable.');
        }

        $taskManager->denyAccessUnlessOwner($task, $user);

        if (!$this->isCsrfTokenValid('toggle_task_'.$task->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $taskManager->toggleTaskStatus($task);

        $this->addFlash('success', 'Le statut de la tâche a bien été mis à jour.');

        return $this->redirectToRoute('app_task_index');
    }

    #[Route('/tasks/{id}', name: 'app_task_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request, TaskRepository $taskRepository, TaskManager $taskManager): Response
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $task = $taskRepository->find($id);

        if (!$task) {
            throw $this->createNotFoundException('Tâche introuvable.');
        }

        $taskManager->denyAccessUnlessOwner($task, $user);

        if (!$this->isCsrfTokenValid('delete_task_'.$task->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $taskManager->deleteTask($task);

        $this->addFlash('success', 'La tâche a bien été supprimée.');

        return $this->redirectToRoute('app_task_index');
    }
}
