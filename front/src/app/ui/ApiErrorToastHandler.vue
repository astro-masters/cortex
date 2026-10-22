<script setup lang="ts">
	import { onBeforeUnmount } from 'vue'
	import { client } from '@/shared/api/bootstrap'
	import { useStyledToast } from '@/app/composable/useStyledToast'

	const { apiError } = useStyledToast()
	client.setErrorHandler({
		onError: apiError,
		onNotFound: () => undefined,
	})

	onBeforeUnmount(() => client.setErrorHandler(undefined))
</script>

<template>
	<span class="sr-only" aria-hidden="true" />
</template>
