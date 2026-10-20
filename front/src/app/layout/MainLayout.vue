<script setup lang="ts">
	import { computed, onMounted, onUnmounted, shallowRef, watch } from 'vue'
	import { storeToRefs } from 'pinia'
	import { useRoute } from 'vue-router'
	import { useAppShellStore } from '../model/useAppShellStore'
	import TransitionRoute from "@/shared/ui/route/TransitionRoute.vue";

	const route = useRoute()
	const shell = useAppShellStore()
	const { sidebarOpen } = storeToRefs(shell)
	const mobileMedia = window.matchMedia('(max-width: 1023px)')
	const isMobile = shallowRef(mobileMedia.matches)
	const mobileOpen = shallowRef(false)

	const pageTitle = computed(() => String(route.meta.title ?? 'Cortex'))
	const isEstimateDetail = computed(() => route.name === 'estimate-detail')
	const estimateContractNumber = computed(() => String(route.params.contractNumber ?? ''))

	const navigation = [
		{ to: '/', label: 'Обзор', icon: 'i-lucide-layout-dashboard' },
		{ to: '/projects', label: 'Проекты', icon: 'i-lucide-building-2' },
		{ to: '/estimates', label: 'Сметы', icon: 'i-lucide-list-tree' },
		{ to: '/products', label: 'Товары', icon: 'i-lucide-package' },
		{ to: '/identity', label: 'Пользователи и доступы', icon: 'i-lucide-shield-check' }
	]

	function updateMobileMode(event: MediaQueryListEvent): void {
		isMobile.value = event.matches
		if (!event.matches) {
			mobileOpen.value = false
		}
	}

	function closeMobileSidebar(): void {
		mobileOpen.value = false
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
					<span v-if="state === 'expanded'" class="navigation__label">Система</span>
					<RouterLink
						v-for="item in navigation"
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
				</nav>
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
					<nav class="navigation" aria-label="Основная навигация">
						<span class="navigation__label">Система</span>
						<RouterLink
							v-for="item in navigation"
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
			border: 1px solid var(--cx-green);
			border-radius: var(--cx-radius-md);
			color: var(--cx-green);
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
				color: var(--cx-green);
			}

			&:focus-visible {
				outline: 2px solid var(--cx-green);
				outline-offset: -2px;
			}
		}

		&__icon {
			width: 18px;
			height: 18px;
		}
	}

	.workspace {
		flex: 1;
		min-width: 0;

		&__main {
			max-width: 1680px;
			margin: 0 auto;
			padding: 24px 28px;
		}
	}

	.topbar {
		position: sticky;
		top: 0;
		z-index: 20;
		height: 68px;
		display: flex;
		align-items: center;
		gap: 12px;
		padding: 0 28px;
		border-bottom: 1px solid var(--cx-border);
		background: color-mix(in srgb, var(--cx-bg) 93%, transparent);
		backdrop-filter: blur(14px);

		&__menu {
			display: none;
		}

		&__path {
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
		background:
			radial-gradient(ellipse at 8% 4%, #34665033, transparent 47%),
			radial-gradient(ellipse at 100% 86%, #020c10aa, transparent 70%),
			var(--cx-nav);
		color: var(--cx-nav-text);

		&::before {
			position: absolute;
			inset: 0;
			z-index: -1;
			background: url('./sidebar-leather-noise.svg') repeat;
			background-size: 260px 260px;
			mix-blend-mode: soft-light;
			opacity: .3;
			filter: contrast(1.45);
			pointer-events: none;
			content: '';
		}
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
	}

	.sidebar-rail:hover::after {
		background: var(--cx-green);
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
		box-shadow: 12px 0 32px #020c1066;
	}

	@media (min-width: 1024px) {
		.sidebar-root[data-state='collapsed'] .sidebar-header {
			justify-content: center;
			padding: 0;
		}

		.sidebar-root[data-state='collapsed'] .sidebar-body {
			padding: 16px 8px;
		}

		.sidebar-root[data-state='collapsed'] .navigation__link {
			justify-content: center;
			padding: 0;
		}
	}
</style>
