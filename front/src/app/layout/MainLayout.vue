<script setup lang="ts">
	import { computed, onMounted, onUnmounted, shallowRef, watch } from 'vue'
	import { storeToRefs } from 'pinia'
	import { useRoute, useRouter } from 'vue-router'
	import { useAppShellStore } from '../model/useAppShellStore'
	import { useSessionStore } from '../model/useSessionStore'
	import { client } from '@/shared/api/bootstrap'
	import { RouteNames } from '@/app/router/RouteNames'
	import TransitionRoute from "@/shared/ui/route/TransitionRoute.vue";

	const route = useRoute()
	const router = useRouter()
	const shell = useAppShellStore()
	const session = useSessionStore()
	const { sidebarOpen } = storeToRefs(shell)
	const mobileMedia = window.matchMedia('(max-width: 1023px)')
	const isMobile = shallowRef(mobileMedia.matches)
	const mobileOpen = shallowRef(false)
	const isLoggingOut = shallowRef(false)

	const pageTitle = computed(() => String(route.meta.title ?? 'Cortex'))
	const isEstimateDetail = computed(() => route.name === 'estimate-detail' || route.name === 'estimate-detail-flat')
	const estimateContractNumber = computed(() => String(route.params.contractNumber ?? ''))

	const navigationGroups = [
		{
			label: 'Система',
			items: [
				{ to: '/', label: 'Обзор', icon: 'i-lucide-layout-dashboard' },
				{ to: '/projects', label: 'Проекты', icon: 'i-lucide-building-2' },
				{ to: '/estimates', label: 'Сметы', icon: 'i-lucide-list-tree' },
			],
		},
		{
			label: 'Каталог',
			items: [
				{ to: '/products', label: 'Товары', icon: 'i-lucide-package' },
			],
		},
		{
			label: 'Склад',
			items: [
				{ to: '/inventory', label: 'Остатки', icon: 'i-lucide-boxes' },
				{ to: '/documents', label: 'Документы', icon: 'i-lucide-files' },
				{ to: '/warehouses', label: 'Склады', icon: 'i-lucide-warehouse' },
			],
		},
	]
	const accountLink = { to: '/identity/users', label: 'Пользователи и доступы', icon: 'i-lucide-users-round' }
	const userName = computed(() => session.user?.fio || 'Пользователь')
	const userEmail = computed(() => session.user?.email || '')
	const userInitials = computed(() => userName.value.trim().split(/\s+/).slice(0, 2).map(part => part[0]?.toLocaleUpperCase('ru-RU') ?? '').join(''))

	function updateMobileMode(event: MediaQueryListEvent): void {
		isMobile.value = event.matches
		if (!event.matches) {
			mobileOpen.value = false
		}
	}

	function closeMobileSidebar(): void {
		mobileOpen.value = false
	}

	async function logout(): Promise<void> {
		if (isLoggingOut.value) return

		isLoggingOut.value = true
		try {
			await session.logout(client)
		} catch {
			// API-клиент уже показывает ошибку через общий toast; локальную сессию всё равно закрываем.
			session.clear()
		} finally {
			await router.replace({ name: RouteNames.LOGIN })
		}
	}

	onMounted(() => mobileMedia.addEventListener('change', updateMobileMode))
	onUnmounted(() => mobileMedia.removeEventListener('change', updateMobileMode))
	watch(() => route.fullPath, closeMobileSidebar)
</script>

<template>
	<div class="app-shell">
		<USidebar
			v-if="!isMobile"
			v-model:open="sidebarOpen"
			class="sidebar"
			collapsible="icon"
			title="Основная навигация"
			rail
			:ui="{
				root: 'sidebar-root',
				container: 'sidebar-container',
				inner: 'cortex-sidebar-surface',
				header: 'sidebar-header',
				body: 'sidebar-body',
				footer: 'sidebar-footer',
				rail: 'sidebar-rail'
			}"
		>
			<template #header="{ state }">
				<RouterLink
					v-if="state === 'expanded'"
					class="brand"
					to="/"
					@click="closeMobileSidebar"
				>
					<span class="brand__mark">CX</span>
					<span class="brand__copy">
						<strong>CORTEX</strong>
						<small>Control system</small>
					</span>
				</RouterLink>
				<UButton
					class="sidebar__toggle"
					:icon="state === 'expanded' ? 'i-lucide-panel-left-close' : 'i-lucide-panel-left-open'"
					color="neutral"
					variant="ghost"
					:aria-label="state === 'expanded' ? 'Свернуть боковую панель' : 'Развернуть боковую панель'"
					@click="shell.toggleSidebar"
				/>
			</template>

			<template #default="{ state }">
				<nav class="navigation" aria-label="Основная навигация">
					<div v-for="group in navigationGroups" :key="group.label" class="navigation__group">
						<span v-if="state === 'expanded'" class="navigation__label">{{ group.label }}</span>
						<RouterLink
							v-for="item in group.items"
							:key="item.to"
							:to="item.to"
							:title="state === 'collapsed' ? item.label : undefined"
							:aria-label="state === 'collapsed' ? item.label : undefined"
							class="navigation__link"
							active-class="navigation__link--active"
							:exact-active-class="item.to === '/' ? 'navigation__link--active' : undefined"
							@click="closeMobileSidebar"
						>
							<UIcon :name="item.icon" class="navigation__icon" />
							<span v-if="state === 'expanded'">{{ item.label }}</span>
						</RouterLink>
					</div>
				</nav>
			</template>
			<template #footer="{ state }">
				<RouterLink
					:to="accountLink.to"
					:title="state === 'collapsed' ? accountLink.label : undefined"
					:aria-label="state === 'collapsed' ? accountLink.label : undefined"
					class="navigation__link sidebar-account-link"
					active-class="navigation__link--active"
					@click="closeMobileSidebar"
				>
					<UIcon :name="accountLink.icon" class="navigation__icon" />
					<span v-if="state === 'expanded'">{{ accountLink.label }}</span>
				</RouterLink>
				<div v-if="state === 'expanded'" class="sidebar-profile">
					<span class="sidebar-profile__avatar">{{ userInitials }}</span>
					<span class="sidebar-profile__copy"><strong>{{ userName }}</strong><small>{{ userEmail }}</small></span>
				</div>
				<div v-else class="sidebar-profile sidebar-profile--collapsed" :title="userName">
					<span class="sidebar-profile__avatar">{{ userInitials }}</span>
				</div>
			</template>
		</USidebar>

		<UDrawer
			v-if="isMobile"
			v-model:open="mobileOpen"
			direction="left"
			:handle="false"
			title="Основная навигация"
			:ui="{
				overlay: 'z-40',
				content: 'z-50 cortex-sidebar-surface cortex-sidebar-drawer'
			}"
		>
			<template #content>
				<div class="sidebar-header">
					<RouterLink class="brand" to="/" @click="closeMobileSidebar">
						<span class="brand__mark">CX</span>
						<span class="brand__copy">
							<strong>CORTEX</strong>
							<small>Control system</small>
						</span>
					</RouterLink>
					<UButton
						class="sidebar__close"
						icon="i-lucide-x"
						color="neutral"
						variant="ghost"
						aria-label="Закрыть меню"
						@click="closeMobileSidebar"
					/>
				</div>
				<div class="sidebar-body">
					<nav class="navigation navigation--mobile" aria-label="Основная навигация">
						<div v-for="group in navigationGroups" :key="group.label" class="navigation__group">
							<span class="navigation__label">{{ group.label }}</span>
							<RouterLink
								v-for="item in group.items"
								:key="item.to"
								:to="item.to"
								class="navigation__link"
								active-class="navigation__link--active"
								:exact-active-class="item.to === '/' ? 'navigation__link--active' : undefined"
								@click="closeMobileSidebar"
							>
								<UIcon :name="item.icon" class="navigation__icon" />
								<span>{{ item.label }}</span>
							</RouterLink>
						</div>
						<div class="sidebar-mobile-footer">
							<RouterLink :to="accountLink.to" class="navigation__link" active-class="navigation__link--active" @click="closeMobileSidebar">
								<UIcon :name="accountLink.icon" class="navigation__icon" />
								<span>{{ accountLink.label }}</span>
							</RouterLink>
							<div class="sidebar-profile">
								<span class="sidebar-profile__avatar">{{ userInitials }}</span>
								<span class="sidebar-profile__copy"><strong>{{ userName }}</strong><small>{{ userEmail }}</small></span>
							</div>
						</div>
					</nav>
				</div>
			</template>
		</UDrawer>

		<div class="workspace">
			<header class="topbar">
				<UButton
					class="topbar__menu"
					icon="i-lucide-menu"
					color="neutral"
					variant="ghost"
					aria-label="Открыть меню"
					@click="mobileOpen = true"
				/>
				<div class="topbar__path">
					<template v-if="isEstimateDetail">
						<span>Cortex</span><UIcon name="i-lucide-chevron-right" aria-hidden="true" />
						<RouterLink to="/estimates">Сметы</RouterLink><UIcon name="i-lucide-chevron-right" aria-hidden="true" />
						<strong>{{ estimateContractNumber }}</strong>
					</template>
					<template v-else>
						<span>Cortex</span><UIcon name="i-lucide-chevron-right" aria-hidden="true" /><strong>{{ pageTitle }}</strong>
					</template>
				</div>
				<UButton
					class="topbar__logout"
					icon="i-lucide-log-out"
					color="neutral"
					variant="ghost"
					:loading="isLoggingOut"
					@click="logout"
				>
					Выйти
				</UButton>
			</header>

			<main class="workspace__main">
				<TransitionRoute />
			</main>
		</div>
	</div>
</template>

<style scoped lang="scss">
	.app-shell {
		min-height: 100vh;
		display: flex;
	}

	.sidebar {
		color: var(--cx-nav-text);

		&__toggle,
		&__close {
			flex: none;
			color: var(--cx-nav-link);
		}

		&__toggle:hover,
		&__close:hover {
			color: var(--cx-nav-text);
			background: var(--cx-nav-active);
		}

		&__close {
			display: none;
		}
	}

	.brand {
		min-width: 0;
		flex: 1;
		display: flex;
		align-items: center;
		gap: 11px;
		text-decoration: none;
		color: inherit;

		&__mark {
			width: 29px;
			height: 29px;
			display: grid;
			place-items: center;
			border: 1px solid var(--cx-nav-muted);
			border-radius: var(--cx-radius-md);
			color: var(--cx-nav-text);
			font: 700 13px var(--cx-font-mono);
		}

		&__copy {
			min-width: 0;
			display: grid;

			strong {
				font-size: 16px;
				letter-spacing: .08em;
			}

			small {
				color: var(--cx-nav-muted);
				font-size: 10px;
				letter-spacing: .12em;
				text-transform: uppercase;
			}
		}
	}

	.navigation {
		display: grid;
		gap: 4px;
		width: 100%;

		&__group {
			display: grid;
			gap: 4px;
		}

		&__group + &__group {
			margin-top: 14px;
		}

		&__label {
			padding: 12px 10px 5px;
			color: var(--cx-nav-muted);
			font: 10px var(--cx-font-mono);
			letter-spacing: .12em;
			text-transform: uppercase;
		}

		&__link {
			min-height: 38px;
			display: flex;
			align-items: center;
			gap: 10px;
			padding: 0 11px;
			border-radius: var(--cx-radius-md);
			color: var(--cx-nav-link);
			text-decoration: none;
			transition: background .18s var(--cx-ease);
			white-space: nowrap;

			&:hover,
			&--active {
				background: var(--cx-nav-active);
				color: var(--cx-nav-text);
			}

			&--active .navigation__icon {
				color: var(--cx-nav-text);
			}

			&:focus-visible {
				outline: 2px solid var(--cx-nav-text);
				outline-offset: -2px;
			}
		}

		&__icon {
			width: 18px;
			height: 18px;
		}
	}

	.navigation--mobile {
		min-height: 100%;
		display: flex;
		flex-direction: column;
	}

	.sidebar-account-link {
		margin: 10px 0 8px;
	}

	.sidebar-profile {
		min-width: 0;
		display: flex;
		align-items: center;
		gap: 10px;
		padding: 12px 10px 4px;
		border-top: 1px solid var(--cx-nav-border);
		color: var(--cx-nav-text);

		&__avatar {
			width: 32px;
			height: 32px;
			flex: none;
			display: grid;
			place-items: center;
			border-radius: 50%;
			background: var(--cx-surface-2);
			color: var(--cx-green-ink);
			font-size: 11px;
			font-weight: 600;
		}

		&__copy {
			min-width: 0;
			display: grid;
			gap: 2px;

			strong,
			small {
				overflow: hidden;
				text-overflow: ellipsis;
				white-space: nowrap;
			}

			strong { font-size: 12px; font-weight: 500; }
			small { color: var(--cx-nav-muted); font-size: 10px; }
		}

		&--collapsed { justify-content: center; padding-inline: 0; }
	}

	.sidebar-mobile-footer {
		margin-top: auto;
		padding-top: 14px;
		border-top: 1px solid var(--cx-nav-border);
	}

	.workspace {
		flex: 1;
		min-width: 0;

		&__main {
			max-width: 1540px;
			margin: 0 auto;
			padding: 32px 36px;
		}
	}

	.topbar {
		position: sticky;
		top: 0;
		z-index: 20;
		height: 64px;
		display: flex;
		align-items: center;
		gap: 12px;
		padding: 0 36px;
		border-bottom: 1px solid var(--cx-border);
		background: color-mix(in srgb, var(--cx-surface-raised) 96%, transparent);
		backdrop-filter: blur(10px);

		&__menu {
			display: none;
		}

		&__path {
			flex: 1;
			display: flex;
			align-items: center;
			gap: 8px;
			color: var(--cx-muted);

			strong {
				color: var(--cx-text);
				font-weight: 600;
			}

			a { color: inherit; text-decoration: none; }
			a:hover { color: var(--cx-green-ink); }
		}
	}

	@media (max-width: 1023px) {
		.sidebar {
			&__toggle {
				display: none;
			}

			&__close {
				display: inline-flex;
			}
		}

		.workspace {
			&__main {
				padding: 24px 20px;
			}
		}

		.topbar__menu {
			display: inline-flex;
		}
	}

	@media (max-width: 760px) {
		.workspace__main {
			padding: 18px 14px 32px;
		}

		.topbar {
			height: 58px;
			padding: 0 14px;
		}
	}
</style>

<style lang="scss">
	.sidebar-root {
		--sidebar-width: var(--cx-sidebar-width);
		--sidebar-width-icon: 64px;
	}

	.sidebar-container {
		z-index: 30;
		border-color: var(--cx-nav-border);

		.cortex-sidebar-surface {
			position: relative;
		}
	}

	.cortex-sidebar-surface {
		isolation: isolate;
		background: var(--cx-nav);
		color: var(--cx-nav-text);
	}

	.sidebar-header {
		min-height: 68px;
		display: flex;
		align-items: center;
		padding: 0 12px;
		border-bottom: 1px solid var(--cx-nav-border);
	}

	.sidebar-body {
		min-height: 0;
		flex: 1;
		overflow-y: auto;
		padding: 16px 10px;
		display: flex;
		flex-direction: column;
	}

	.sidebar-footer {
		padding: 8px 10px 16px;
		border-top: 1px solid var(--cx-nav-border);
	}

	.sidebar-rail:hover::after {
		background: var(--cx-nav-muted);
	}

	.cortex-sidebar-drawer {
		position: fixed;
		top: 0;
		bottom: 0;
		left: 0;
		height: 100dvh;
		width: min(var(--cx-sidebar-width), calc(100vw - 32px));
		max-width: none;
		flex-direction: column;
		border-right: 1px solid var(--cx-nav-border);
		border-radius: 0 10px 10px 0;
		box-shadow: 12px 0 32px #1c292526;
	}

	@media (min-width: 1024px) {
		.sidebar-root[data-state='collapsed'] .sidebar-header {
			justify-content: center;
			padding: 0;
		}

		.sidebar-root[data-state='collapsed'] .sidebar-body {
			padding: 16px 8px;
		}

		.sidebar-root[data-state='collapsed'] .sidebar-account-link {
			justify-content: center;
			margin-inline: 8px;
			padding-inline: 0;
		}

		.sidebar-root[data-state='collapsed'] .sidebar-footer {
			padding-inline: 8px;
		}

		.sidebar-root[data-state='collapsed'] .navigation__link {
			justify-content: center;
			padding: 0;
		}
	}
</style>
