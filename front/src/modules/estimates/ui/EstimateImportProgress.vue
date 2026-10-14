<script lang="ts" setup>
	import { computed } from 'vue'
	import type { BackgroundTaskEvent, BackgroundTaskSnapshot, EstimateImportResource } from '../api'

	const props = defineProps<{
		stage: 'idle' | 'uploading' | 'queued' | 'loading_preview'
		importResource: EstimateImportResource | null
		task: BackgroundTaskSnapshot | BackgroundTaskEvent | null
		message: string
		connected: boolean
		reconnecting: boolean
		loading: boolean
	}>()

	const activeIndex = computed(() => {
		if (props.importResource?.state === 'published') return 3
		if (props.importResource?.state === 'publishing' || props.task?.stage === 'publishing') return 3
		if (props.importResource?.state === 'preview_ready' || props.task?.state === 'waiting_user') return 2
		return props.importResource ? 1 : 0
	})
	const progress = computed(() => {
		const total = props.task?.total
		const current = props.task?.current
		if (typeof total !== 'number' || total <= 0 || typeof current !== 'number') return null
		return { current: Math.min(current, total), total, percent: Math.floor(Math.min(current / total, 1) * 100) }
	})
	const processing = computed(() => props.stage === 'uploading'
		|| props.loading
		|| props.task?.state === 'queued'
		|| props.task?.state === 'running'
		|| props.importResource?.state === 'publishing')
	const items = computed(() => {
		const published = props.importResource?.state === 'published'
		const preview = props.importResource?.state === 'preview_ready' || props.importResource?.state === 'publishing' || published
		const publicationActive = props.importResource?.state === 'publishing'
		return [
			{
				value: 0,
				title: 'Загрузка файла',
				description: props.stage === 'uploading' ? 'Загружаем файл сметы…' : props.importResource ? 'Файл загружен в хранилище.' : 'Ожидает выбора файла.',
				icon: props.stage === 'uploading' ? 'i-lucide-loader-circle' : (props.importResource ? 'i-lucide-circle-check' : 'i-lucide-file-up'),
			},
			{
				value: 1,
				title: 'Разбор XLSX',
				description: props.task?.stage === 'parsing' ? props.message : 'Ожидает фоновой обработки.',
				icon: props.task?.stage === 'parsing' && processing.value ? 'i-lucide-loader-circle' : (preview ? 'i-lucide-circle-check' : 'i-lucide-file-spreadsheet'),
			},
			{
				value: 2,
				title: 'Проверка предпросмотра',
				description: preview ? 'Проверьте строки и замечания перед подтверждением.' : 'Предпросмотр появится после разбора.',
				icon: props.importResource?.state === 'preview_ready' ? 'i-lucide-list-checks' : (published ? 'i-lucide-circle-check' : 'i-lucide-clipboard-check'),
			},
			{
				value: 3,
				title: 'Публикация версии',
				description: publicationActive ? props.message : (published ? 'Новая версия опубликована.' : 'Начнётся после подтверждения.'),
				icon: publicationActive && processing.value ? 'i-lucide-loader-circle' : (published ? 'i-lucide-circle-check' : 'i-lucide-cloud-upload'),
			},
		]
	})
</script>

<template>
	<section aria-label="Состояние импорта сметы" class="estimate-progress">
		<div aria-live="polite" class="estimate-progress__status">
			<UIcon v-if="processing" aria-hidden="true" class="estimate-progress__spinner" name="i-lucide-loader-circle" />
			<strong>{{ message || (stage === 'uploading' ? 'Загружаем файл сметы…' : 'Смета загружена. Ожидаем начала обработки…') }}</strong>
		</div>
		<p v-if="reconnecting" class="estimate-progress__reconnecting">Восстанавливаем связь с обработкой сметы…</p>
		<p v-else-if="task && !connected && task.state !== 'succeeded' && task.state !== 'failed'" class="estimate-progress__reconnecting">
			Связь с обработкой сметы временно недоступна.
		</p>
		<div v-if="progress" class="estimate-progress__meter">
			<div class="estimate-progress__meter-label"><span>{{ progress.current }} из {{ progress.total }} строк</span><strong>{{
					progress.percent
				}}%</strong></div>
			<div class="estimate-progress__track"><span :style="{ width: `${progress.percent}%` }" /></div>
		</div>
		<UTimeline
			:items="items"
			:model-value="activeIndex"
			:ui="{ root: 'estimate-progress__timeline', item: 'estimate-progress__item', indicator: 'estimate-progress__indicator' }"
			class="estimate-progress__timeline"
		/>
	</section>
</template>

<style lang="scss" scoped>
	.estimate-progress {
		display: grid;
		gap: 16px;
		padding: 16px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);

		&__status {
			display: flex;
			align-items: center;
			gap: 9px;
			color: var(--cx-text);
			font-size: 14px;
			line-height: 1.45;
		}

		&__spinner {
			flex: 0 0 auto;
			color: var(--cx-green-ink);
			animation: spin 1s linear infinite;
		}

		&__reconnecting {
			margin: -8px 0 0;
			color: var(--cx-text-2);
			font-size: 12px;
		}

		&__meter {
			display: grid;
			gap: 6px;
		}

		&__meter-label {
			display: flex;
			justify-content: space-between;
			color: var(--cx-text-2);
			font-size: 12px;
		}

		&__track {
			height: 4px;
			overflow: hidden;
			border-radius: 99px;
			background: var(--cx-border);
		}

		&__track span {
			display: block;
			height: 100%;
			background: var(--cx-green-ink);
			transition: width .2s ease;
		}

		&__timeline {
			width: 100%;
		}
	}

	@keyframes spin {
		to {
			transform: rotate(360deg);
		}
	}
</style>
