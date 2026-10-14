<?php

declare(strict_types=1);

namespace Cortex\Module\DynamicForm\Api\Controller;

use AstroMasters\DynamicForm\Dto\DynamicFormContext;
use AstroMasters\DynamicForm\Exception\DynamicFormNotFoundException;
use AstroMasters\DynamicForm\Registry\DynamicFormRegistry;
use Cortex\Module\Project\Api\Resource\CustomerRequisitesFormResource;
use Cortex\Module\Project\Application\Form\CustomerRequisitesFormBuilder;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRequisiteRepository;
use Cortex\Module\Project\Infrastructure\Doctrine\CustomerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class DynamicFormController extends AbstractController
{
    #[Route('/forms/{code}', name: 'DynamicForm.Create', methods: ['GET'])]
    public function create(string $code, DynamicFormRegistry $forms, CustomerRequisitesFormBuilder $requisites): JsonResponse
    {
        if ($code === 'project.customer_requisites') {
            $this->denyAccessUnlessGranted('project.update');

            return $this->json(new CustomerRequisitesFormResource($code, 'create', $requisites->definition()));
        }

        $this->denyAccessUnlessGranted($this->createPermission($code));
        if ($code === 'identity.responsible_users') {
            $this->denyAccessUnlessGranted('role.view');
        }

        try {
            return $this->json($forms->get($code)->build(new DynamicFormContext(false)));
        } catch (DynamicFormNotFoundException) {
            throw new NotFoundHttpException('Форма не найдена.');
        }
    }

    #[Route('/forms/{code}/{id}', name: 'DynamicForm.Edit', methods: ['GET'])]
    public function edit(
        string $code,
        string $id,
        DynamicFormRegistry $forms,
        CustomerRequisitesFormBuilder $requisites,
        CustomerRepository $customers,
        CustomerRequisiteRepository $customerRequisites,
    ): JsonResponse {
        if ($code === 'project.customer_requisites') {
            $this->denyAccessUnlessGranted('project.update');
            $customer = $customers->findActive($id);
            if ($customer === null) {
                throw new NotFoundHttpException('Заказчик не найден.');
            }

            $data = [];
            $ids = [];
            foreach ($customerRequisites->findByCustomer($customer) as $requisite) {
                $type = $requisite->getType()->value;
                $data[$type] = $requisite->getValue();
                $ids[$type] = $requisite->getId()->toRfc4122();
            }

            return $this->json(new CustomerRequisitesFormResource(
                $code,
                'edit',
                $requisites->definition(),
                $data,
                $ids,
            ));
        }

        $this->denyAccessUnlessGranted($this->updatePermission($code));

        try {
            return $this->json($forms->get($code)->build(new DynamicFormContext(true, $id)));
        } catch (DynamicFormNotFoundException) {
            throw new NotFoundHttpException('Форма не найдена.');
        }
    }

    private function createPermission(string $code): string
    {
        return match ($code) {
            'project.contracts', 'project.customers' => 'project.create',
            'identity.responsible_users' => 'user.create',
            default => throw new NotFoundHttpException('Форма не найдена.'),
        };
    }

    private function updatePermission(string $code): string
    {
        return match ($code) {
            'project.contracts', 'project.customers' => 'project.update',
            default => throw new NotFoundHttpException('Форма не найдена.'),
        };
    }
}
