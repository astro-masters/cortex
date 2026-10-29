import type { ApiClient } from '@/shared/api'
import type { IdentityPermission, IdentityRole, IdentityUser } from './types'

export type { IdentityPermission, IdentityRole, IdentityUser } from './types'

const PAGE_SIZE = 32

export interface UserPage {
	items: IdentityUser[]
	total: number
}

export function loadUsers(
	client: ApiClient,
	page: number,
	filters: { query?: string; role?: string; status?: IdentityUser['status'] } = {},
): Promise<UserPage> {
	return loadUserPage(client, {
		page,
		itemsPerPage: PAGE_SIZE,
		...(filters.query ? { query: filters.query } : {}),
		...(filters.role ? { role: filters.role } : {}),
		...(filters.status ? { status: filters.status } : {}),
	})
}

async function loadUserPage(client: ApiClient, params: Record<string, string | number>): Promise<UserPage> {
	const payload = await client.get<unknown>('/users', { params })
	if (typeof payload === 'object' && payload !== null) {
		const response = payload as { collection?: unknown; meta?: { total?: unknown } }
		if (Array.isArray(response.collection) && typeof response.meta?.total === 'number') {
			return { items: response.collection as IdentityUser[], total: response.meta.total }
		}
	}
	throw new TypeError('Сервер вернул неожиданный формат списка пользователей.')
}

export function loadRoles(client: ApiClient): Promise<IdentityRole[]> {
	return loadCollection<IdentityRole>(client, '/roles', {}, 'ролей')
}

export function loadPermissions(
	client: ApiClient,
	filters: { module?: string; code?: string; codeQuery?: string; query?: string } = {},
	signal?: AbortSignal,
): Promise<IdentityPermission[]> {
	const params = Object.fromEntries(Object.entries(filters).filter(([, value]) => value !== undefined && value !== ''))
	return loadCollection<IdentityPermission>(client, '/permissions', params, 'прав', signal)
}

export function createRole(
	client: ApiClient,
	data: Pick<IdentityRole, 'code' | 'name' | 'permissions'>,
): Promise<IdentityRole> {
	return client.post<IdentityRole>('/roles', data)
}

export function updateRole(
	client: ApiClient,
	roleId: string,
	data: Pick<IdentityRole, 'name' | 'permissions'>,
): Promise<IdentityRole> {
	return client.patch<IdentityRole, typeof data>(`/roles/${roleId}`, data)
}

export function createUser(
	client: ApiClient,
	data: Pick<IdentityUser, 'email' | 'phone' | 'fio' | 'workPosition' | 'roles'> & { password: string },
): Promise<IdentityUser> {
	return client.post<IdentityUser>('/users', data)
}

export function updateUser(client: ApiClient, id: string, data: Pick<IdentityUser, 'email' | 'phone' | 'fio' | 'workPosition' | 'roles'>): Promise<IdentityUser> {
	return client.patch<IdentityUser, typeof data>(`/users/${id}`, data)
}

export function deleteUser(client: ApiClient, id: string): Promise<void> { return client.delete<void>(`/users/${id}`) }
export function restoreUser(client: ApiClient, id: string): Promise<IdentityUser> { return client.post<IdentityUser>(`/users/${id}/restore`, undefined) }
export function impersonateUser(client: ApiClient, id: string): Promise<unknown> { return client.post<unknown>(`/auth/impersonate/${id}`) }

export function deleteRole(client: ApiClient, roleId: string): Promise<void> {
	return client.delete<void>(`/roles/${roleId}`)
}

export { PAGE_SIZE }

async function loadCollection<T>(
	client: ApiClient,
	url: string,
	params: Record<string, string | number>,
	label: string,
	signal?: AbortSignal,
): Promise<T[]> {
	const payload = await client.get<unknown>(url, { params, signal })
	const items = collectionItems<T>(payload, label)
	const pages = typeof payload === 'object' && payload !== null
		? (payload as { meta?: { cntPages?: unknown } }).meta?.cntPages
		: undefined
	if (typeof pages === 'number' && Number.isSafeInteger(pages)) {
		for (let page = 2; page <= pages; page++) {
			items.push(...collectionItems<T>(await client.get<unknown>(url, { params: { ...params, page }, signal }), label))
		}
	}
	return items
}

function collectionItems<T>(payload: unknown, label: string): T[] {
	if (Array.isArray(payload)) {
		return payload as T[]
	}

	if (typeof payload === 'object' && payload !== null) {
		const collection = payload as { collection?: unknown; 'hydra:member'?: unknown; member?: unknown }
		const members = collection.collection ?? collection['hydra:member'] ?? collection.member
		if (Array.isArray(members)) {
			return members as T[]
		}
	}

	throw new TypeError(`Сервер вернул неожиданный формат списка ${label}.`)
}
