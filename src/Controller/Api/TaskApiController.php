<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\TaskRepository;
use App\Security\Voter\TaskVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/tasks', name: 'app_api_task_', format: 'json')]
final class TaskApiController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, TaskRepository $taskRepository, #[CurrentUser] User $user): JsonResponse
    {
        $this->denyAccessUnlessGranted(TaskVoter::LIST);

        $status = $request->query->get('status');
        $search = $request->query->get('search');

        $isDone = match ($status) {
            'done' => true,
            'pending' => false,
            default => null,
        };

        $tasks = $taskRepository->findFilteredTasks($user, $isDone, $search);

        return $this->json(
            $tasks,
            Response::HTTP_OK,
            [],
            ['groups' => ['task:read']]
        );
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, TaskRepository $taskRepository): JsonResponse
    {
        $task = $taskRepository->find($id);

        if (!$task) {
            throw $this->createNotFoundException('Tâche introuvable.');
        }

        $this->denyAccessUnlessGranted(TaskVoter::VIEW, $task);

        return $this->json(
            $task,
            Response::HTTP_OK,
            [],
            ['groups' => ['task:read']]
        );
    }
}
