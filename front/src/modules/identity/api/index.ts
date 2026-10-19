import type { ApiClient } from '@/shared/api'
import type { IdentityPermission, IdentityRole, IdentityUser } from './types'

export type { IdentityPermission, IdentityRole, IdentityUser } from './types'

const PAGE_SIZE = 32

export function loadUsers(client: ApiClient, page: number, query = ''): Promise<IdentityUser[]> {
	return loadCollection<IdentityUser>(client, '/users', {
		page,
		itemsPerPage: PAGE_SIZE,
		...(query ? { query } : {}),
	}, 'пользователей')
}

export function loadRoles(client: ApiClient): Promise<IdentityRole[]> {
	return loadCollection<IdentityRole>(client, '/roles', {}, 'ролей')
}

export function loadPermissions(client: ApiClient): Promise<IdentityPermission[]> {
	return loadCollection<IdentityPermission>(client, '/permissions', {}, 'прав')
}

export function updateRole(
	client: ApiClient,
	roleId: string,
	data: Pick<IdentityRole, 'name' | 'permissions'>,
): Promise<IdentityRole> {
	return client.patch<IdentityRole, typeof data>(`/roles/${roleId}`, data)
}

export function deleteRole(client: ApiClient, roleId: string): Promise<void> {
	return client.delete<void>(`/roles/${roleId}`)
}

export { PAGE_SIZE }

async function loadCollection<T>(
	client: ApiClient,
	url: string,
	params: Record<string, string | number>,
	label: string,
): Promise<T[]> {
	const payload = await client.get<unknown>(url, { params })
	if (Array.isArray(payload)) {
		return payload as T[]
	}

	if (typeof payload === 'object' && payload !== null) {
		const collection = payload as { 'hydra:member'?: unknown; member?: unknown }
		const members = collection['hydra:member'] ?? collection.member
		if (Array.isArray(members)) {
			return members as T[]
		}
	}

	throw new TypeError(`Сервер вернул неожиданный формат списка ${label}.`)
}
