<?php

namespace App\Controller;

use App\Entity\Report;
use App\Message\GenerateReport;
use App\Repository\ReportRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

final class ReportController
{
    #[Route('/', methods: ['GET'])]
    public function home(Request $request): JsonResponse
    {
        return new JsonResponse([
            'app' => 'symfony-messenger',
            'env' => $_SERVER['APP_ENV'] ?? null,
            'scheme' => $request->getScheme(),
            'client_ip' => $request->getClientIp(),
        ]);
    }

    #[Route('/up', methods: ['GET'])]
    public function up(): Response
    {
        return new Response('ok');
    }

    #[Route('/reports', methods: ['POST'])]
    public function store(Request $request, EntityManagerInterface $em, MessageBusInterface $bus): JsonResponse
    {
        $report = new Report();
        $em->persist($report);
        $em->flush();

        $bus->dispatch(new GenerateReport(
            $report->getId(),
            $request->query->getInt('seconds', 2),
            $request->query->getInt('fail', 0),
        ));

        return new JsonResponse($report->toArray(), Response::HTTP_ACCEPTED);
    }

    #[Route('/reports/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id, ReportRepository $reports): JsonResponse
    {
        $report = $reports->find($id);

        return null === $report
            ? new JsonResponse(['error' => 'not found'], Response::HTTP_NOT_FOUND)
            : new JsonResponse($report->toArray());
    }
}
