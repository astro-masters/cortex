export interface IdentityUser {
	id: string
	email: string
	phone: string
	fio: string
	workPosition: string
	status: 'active' | 'blocked'
	deletedAt: string | null
	roles: string[]
	permissions: string[]
	lastLoginAt: string | null
	createdAt: string
	updatedAt: string
}

export interface IdentityRole {
	id: string
	code: string
	name: string
	system: boolean
	permissions: string[]
}

export interface IdentityPermission {
	code: string
	name: string
	module: string
}
