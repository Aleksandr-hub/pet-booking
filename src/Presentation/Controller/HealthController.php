<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Health check endpoint for monitoring
 */
#[Route('/api', name: 'api_')]
class HealthController extends AbstractController
{
    #[Route('/health', name: 'health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return $this->json([
            'status' => 'ok',
            'timestamp' => time(),
            'service' => 'NutriPlan API',
            'version' => '1.0.0',
            'environment' => $this->getParameter('kernel.environment'),
        ]);
    }

    #[Route('/health/ready', name: 'health_ready', methods: ['GET'])]
    public function ready(): JsonResponse
    {
        // Check if all required services are available
        $checks = [
            'database' => $this->checkDatabase(),
            'redis' => $this->checkRedis(),
        ];

        $allHealthy = !in_array(false, $checks, true);

        return $this->json([
            'status' => $allHealthy ? 'ready' : 'not_ready',
            'checks' => $checks,
        ], $allHealthy ? 200 : 503);
    }

    private function checkDatabase(): bool
    {
        // In real implementation, check database connection
        return true;
    }

    private function checkRedis(): bool
    {
        // In real implementation, check Redis connection
        return true;
    }
}

