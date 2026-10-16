<template>
	<div class="rounded-md border border-error-300 bg-error-50 p-3 text-sm text-error-700">
		Не найден renderer для поля «{{ field.name }}»
	</div>
</template>

<script setup lang="ts">
import { formFieldRendererProps } from './rendererProps'

defineProps(formFieldRendererProps)
</script>
