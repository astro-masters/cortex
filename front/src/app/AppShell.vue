<script setup lang="ts">
	import { computed, watch } from 'vue'
	import { storeToRefs } from 'pinia'
	import { useRoute } from 'vue-router'
	import { useAppShellStore } from './model/useAppShellStore'
	import TransitionRoute from "@/shared/ui/route/TransitionRoute.vue";

	const route = useRoute()
	const shell = useAppShellStore()
	const { sidebarOpen } = storeToRefs(shell)

	const pageTitle = computed(() => String(route.meta.title ?? 'Cortex'))

	const navigation = [
		{ to: '/', label: 'Обзор', icon: 'i-lucide-layout-dashboard' },
		{ to: '/projects', label: 'Проекты', icon: 'i-lucide-building-2' },
		{ to: '/estimates', label: 'Сметы', icon: 'i-lucide-list-tree' }
	]

	watch(() => route.fullPath, shell.closeSidebar)
</script>

<template>
	<div class="app-shell">
		<button
			v-if="sidebarOpen"
			class="sidebar-backdrop"
			type="button"
			aria-label="Закрыть меню"
			@click="shell.closeSidebar"
		/>

		<aside class="sidebar" :class="{ 'sidebar--open': sidebarOpen }">
			<RouterLink class="brand" to="/" @click="shell.closeSidebar">
				<span class="brand__mark">CX</span>
				<span class="brand__copy">
          <strong>CORTEX</strong>
          <small>Control system</small>
        </span>
			</RouterLink>

			<nav class="navigation" aria-label="Основная навигация">
				<span class="navigation__label">Система</span>
				<RouterLink
					v-for="item in navigation"
					:key="item.to"
					:to="item.to"
					class="navigation__link"
					active-class="navigation__link--active"
					:exact-active-class="item.to === '/' ? 'navigation__link--active' : undefined"
				>
					<UIcon :name="item.icon" class="navigation__icon" />
					{{ item.label }}
				</RouterLink>
			</nav>
		</aside>

		<div class="workspace">
			<header class="topbar">
				<UButton
					class="topbar__menu"
					icon="i-lucide-menu"
					color="neutral"
					variant="ghost"
					aria-label="Открыть меню"
					@click="shell.toggleSidebar"
				/>
				<div class="topbar__path">
					<span>Cortex</span>
					<UIcon name="i-lucide-chevron-right" aria-hidden="true" />
					<strong>{{ pageTitle }}</strong>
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
	}

	.sidebar {
		position: fixed;
		inset: 0 auto 0 0;
		z-index: 30;
		width: var(--cx-sidebar-width);
		background: var(--cx-nav);
		color: var(--cx-nav-text);
		border-right: 1px solid var(--cx-nav-border);
	}

	.brand {
		height: 68px;
		display: flex;
		align-items: center;
		gap: 11px;
		padding: 0 20px;
		border-bottom: 1px solid var(--cx-nav-border);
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
		padding: 16px 10px;

		&__label {
			padding: 12px 10px 5px;
			color: var(--cx-nav-muted);
			font: 10px var(--cx-font-mono);
			letter-spacing: .12em;
			text-transform: uppercase;
		}

		&__link {
			height: 38px;
			display: flex;
			align-items: center;
			gap: 10px;
			padding: 0 11px;
			border-radius: var(--cx-radius-md);
			color: var(--cx-nav-link);
			text-decoration: none;
			transition: background .18s var(--cx-ease);

			&:hover,
			&--active {
				background: var(--cx-nav-active);
				color: var(--cx-nav-text);
			}

			&--active .navigation__icon {
				color: var(--cx-green);
			}
		}

		&__icon {
			width: 18px;
			height: 18px;
		}
	}

	.workspace {
		margin-left: var(--cx-sidebar-width);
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
		}
	}

	.sidebar-backdrop {
		display: none;
	}

	@media (max-width: 760px) {
		.sidebar {
			transform: translateX(-100%);
			transition: transform .25s var(--cx-ease);

			&--open {
				transform: none;
			}
		}

		.sidebar-backdrop {
			position: fixed;
			inset: 0;
			z-index: 29;
			display: block;
			width: 100%;
			border: 0;
			background: color-mix(in srgb, var(--cx-nav) 80%, transparent);
		}

		.workspace {
			margin-left: 0;

			&__main {
				padding: 18px 14px 32px;
			}
		}

		.topbar {
			height: 58px;
			padding: 0 14px;

			&__menu {
				display: inline-flex;
			}
		}
	}
</style>
