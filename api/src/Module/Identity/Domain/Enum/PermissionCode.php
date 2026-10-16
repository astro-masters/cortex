<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Domain\Enum;

enum PermissionCode: string
{
    case UserView = 'user.view';
    case UserCreate = 'user.create';
    case UserUpdate = 'user.update';
    case UserBlock = 'user.block';
    case UserAssignRoles = 'user.assign_roles';
    case RoleView = 'role.view';
    case RoleCreate = 'role.create';
    case RoleUpdate = 'role.update';
    case RoleDelete = 'role.delete';
    case SettingsView = 'settings.view';
    case SettingsUpdate = 'settings.update';
    case AuditView = 'audit.view';
    case WorkActCancel = 'work.act.cancel';
    case BackgroundTaskViewAll = 'background_task.view_all';
    case BackgroundTaskRetry = 'background_task.retry';
    case FileView = 'file.view';
    case FileUpload = 'file.upload';
    case FileDelete = 'file.delete';
    case EstimateView = 'estimate.view';
    case EstimateImport = 'estimate.import';
    case EstimateUpdate = 'estimate.update';
    case ProjectView = 'project.view';
    case ProjectCreate = 'project.create';
    case ProjectUpdate = 'project.update';
    case ProjectDelete = 'project.delete';
    case CatalogView = 'catalog.view';
    case CatalogCreate = 'catalog.create';
    case CatalogUpdate = 'catalog.update';
    case CatalogDelete = 'catalog.delete';
    case WorkView = 'work.view';
    case InventoryView = 'inventory.view';
    case InventoryCreate = 'inventory.create';
    case InventoryUpdate = 'inventory.update';
    case InventoryDelete = 'inventory.delete';
    case InventoryPost = 'inventory.post';
    case InventoryReverse = 'inventory.reverse';
}
