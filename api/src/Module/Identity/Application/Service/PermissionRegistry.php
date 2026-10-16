<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Application\Service;

use Cortex\Module\Identity\Domain\Entity\Permission;
use Cortex\Module\Identity\Domain\Entity\Role;
use Cortex\Module\Identity\Domain\Enum\PermissionCode;
use Cortex\Module\Identity\Infrastructure\Doctrine\PermissionRepository;
use Cortex\Module\Identity\Infrastructure\Doctrine\RoleRepository;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;

readonly class PermissionRegistry
{
    /** @var array<string, array{name: string, module: string}> */
    private const array DEFINITIONS = [
        PermissionCode::UserView->value => ['name' => 'Просмотр пользователей', 'module' => 'identity'],
        PermissionCode::UserCreate->value => ['name' => 'Создание пользователей', 'module' => 'identity'],
        PermissionCode::UserUpdate->value => ['name' => 'Редактирование пользователей', 'module' => 'identity'],
        PermissionCode::UserBlock->value => ['name' => 'Блокировка пользователей', 'module' => 'identity'],
        PermissionCode::UserAssignRoles->value => ['name' => 'Назначение ролей', 'module' => 'identity'],
        PermissionCode::RoleView->value => ['name' => 'Просмотр ролей', 'module' => 'identity'],
        PermissionCode::RoleCreate->value => ['name' => 'Создание ролей', 'module' => 'identity'],
        PermissionCode::RoleUpdate->value => ['name' => 'Редактирование ролей', 'module' => 'identity'],
        PermissionCode::RoleDelete->value => ['name' => 'Удаление ролей', 'module' => 'identity'],
        PermissionCode::SettingsView->value => ['name' => 'Просмотр настроек', 'module' => 'settings'],
        PermissionCode::SettingsUpdate->value => ['name' => 'Изменение настроек', 'module' => 'settings'],
        PermissionCode::AuditView->value => ['name' => 'Просмотр аудита', 'module' => 'audit'],
        PermissionCode::WorkActCancel->value => ['name' => 'Отмена проведённого акта работ', 'module' => 'work'],
        PermissionCode::BackgroundTaskViewAll->value => ['name' => 'Просмотр всех фоновых задач', 'module' => 'background_task'],
        PermissionCode::BackgroundTaskRetry->value => ['name' => 'Повтор фоновых задач', 'module' => 'background_task'],
        PermissionCode::FileView->value => ['name' => 'Просмотр и скачивание файлов', 'module' => 'file_storage'],
        PermissionCode::FileUpload->value => ['name' => 'Загрузка файлов', 'module' => 'file_storage'],
        PermissionCode::FileDelete->value => ['name' => 'Удаление файлов', 'module' => 'file_storage'],
        PermissionCode::EstimateView->value => ['name' => 'Просмотр смет', 'module' => 'estimate'],
        PermissionCode::EstimateImport->value => ['name' => 'Импорт смет', 'module' => 'estimate'],
        PermissionCode::EstimateUpdate->value => ['name' => 'Редактирование смет', 'module' => 'estimate'],
        PermissionCode::ProjectView->value => ['name' => 'Просмотр договоров', 'module' => 'project'],
        PermissionCode::ProjectCreate->value => ['name' => 'Создание договоров', 'module' => 'project'],
        PermissionCode::ProjectUpdate->value => ['name' => 'Редактирование договоров и документации', 'module' => 'project'],
        PermissionCode::ProjectDelete->value => ['name' => 'Удаление договоров', 'module' => 'project'],
        PermissionCode::CatalogView->value => ['name' => 'Просмотр каталога', 'module' => 'catalog'],
        PermissionCode::CatalogCreate->value => ['name' => 'Создание элементов каталога', 'module' => 'catalog'],
        PermissionCode::CatalogUpdate->value => ['name' => 'Редактирование элементов каталога', 'module' => 'catalog'],
        PermissionCode::CatalogDelete->value => ['name' => 'Удаление элементов каталога', 'module' => 'catalog'],
        PermissionCode::WorkView->value => ['name' => 'Просмотр работ сметы', 'module' => 'work'],
        PermissionCode::InventoryView->value => ['name' => 'Просмотр складов и остатков', 'module' => 'inventory'],
        PermissionCode::InventoryCreate->value => ['name' => 'Создание складов и черновиков прихода', 'module' => 'inventory'],
        PermissionCode::InventoryUpdate->value => ['name' => 'Изменение складов и черновиков прихода', 'module' => 'inventory'],
        PermissionCode::InventoryDelete->value => ['name' => 'Удаление складов и черновиков прихода', 'module' => 'inventory'],
        PermissionCode::InventoryPost->value => ['name' => 'Проведение прихода', 'module' => 'inventory'],
        PermissionCode::InventoryReverse->value => ['name' => 'Сторнирование прихода', 'module' => 'inventory'],
    ];

    /** @var array<string, array{name: string, permissions: list<string>|string}> */
    private const array SYSTEM_ROLES = [
        'ROLE_ADMIN' => ['name' => 'Администратор', 'permissions' => '*'],
        'ROLE_PROJECT_MANAGER' => [
            'name' => 'Руководитель проекта',
            'permissions' => [
                PermissionCode::UserView->value,
                PermissionCode::RoleView->value,
                PermissionCode::WorkActCancel->value,
                PermissionCode::EstimateView->value,
                PermissionCode::EstimateImport->value,
                PermissionCode::EstimateUpdate->value,
                PermissionCode::FileView->value,
                PermissionCode::FileUpload->value,
                PermissionCode::ProjectView->value,
                PermissionCode::ProjectCreate->value,
                PermissionCode::ProjectUpdate->value,
                PermissionCode::ProjectDelete->value,
            ],
        ],
        'ROLE_PROCUREMENT' => ['name' => 'Снабженец', 'permissions' => []],
        'ROLE_WAREHOUSE' => ['name' => 'Кладовщик', 'permissions' => []],
        'ROLE_EXECUTOR' => ['name' => 'Исполнитель', 'permissions' => []],
        'ROLE_OBSERVER' => ['name' => 'Наблюдатель', 'permissions' => []],
    ];

    public function __construct(
        private PermissionRepository $permissions,
        private RoleRepository $roles,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /** @return array<string, array{name: string, module: string}> */
    public function definitions(): array
    {
        return self::DEFINITIONS;
    }

    public function supports(string $permission): bool
    {
        return isset(self::DEFINITIONS[$permission]);
    }

    public function synchronize(): void
    {
        $permissionEntities = [];
        foreach (self::DEFINITIONS as $code => $definition) {
            $permission = $this->permissions->findByCode($code);
            if ($permission === null) {
                $permission = new Permission($code, $definition['name'], $definition['module']);
                $this->entityManager->persist($permission);
            } else {
                $permission->rename($definition['name']);
            }
            $permissionEntities[$code] = $permission;
        }

        foreach (self::SYSTEM_ROLES as $code => $definition) {
            $role = $this->roles->findByCode($code);
            if ($role === null) {
                $role = new Role($code, $definition['name'], true);
                $this->entityManager->persist($role);
            } else {
                $role->rename($definition['name']);
            }

            $codes = $definition['permissions'] === '*' ? array_keys(self::DEFINITIONS) : $definition['permissions'];
            $role->replacePermissions(
                array_map(
                    static function (string $permissionCode) use ($permissionEntities): Permission {
                        $permission = $permissionEntities[$permissionCode] ?? null;
                        if (!$permission instanceof Permission) {
                            throw new LogicException(sprintf('Разрешение %s отсутствует в реестре.', $permissionCode));
                        }

                        return $permission;
                    },
                    $codes,
                )
            );
        }

        $this->entityManager->flush();
    }
}
