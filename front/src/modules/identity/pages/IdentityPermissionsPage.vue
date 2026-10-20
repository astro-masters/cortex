<script setup lang="ts">
	import { ResourceGrid } from '@/shared/lib/grid/table'
	import type { IdentityPermission } from '../api'
	import IdentityPageShell from './IdentityPageShell.vue'

	function rowActions(row: { original: IdentityPermission }): Record<string, unknown>[] {
		return [{ label: 'Копировать код права', icon: 'i-lucide-copy', onSelect: () => void navigator.clipboard.writeText(row.original.code) }]
	}
</script>

<template>
	<IdentityPageShell title="Права доступа" description="Зарегистрированные права и их принадлежность к модулям.">
		<ResourceGrid uri="/permissions" :row-actions="rowActions" empty="Права не найдены." />
	</IdentityPageShell>
</template>
