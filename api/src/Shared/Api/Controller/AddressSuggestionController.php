<?php

declare(strict_types=1);

namespace Cortex\Shared\Api\Controller;

use Cortex\Shared\Address\AddressSuggestionService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class AddressSuggestionController
{
    #[Route('/address-suggestions', name: 'Shared.AddressSuggestions', methods: ['GET'])]
    public function __invoke(Request $request, AddressSuggestionService $addresses): JsonResponse
    {
        return new JsonResponse($addresses->suggest($request->query->getString('query')));
    }
}
