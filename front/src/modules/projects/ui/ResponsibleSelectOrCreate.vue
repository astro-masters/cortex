<script lang="ts" setup>
	import { computed, onBeforeUnmount, ref, watch } from 'vue'
	import { useApiClient } from '../../../shared/api/vue'
	import type { FormState } from '../../../shared/lib/dynamic-form/core'
	import { searchUsers, type UserResource } from '../api'
	import DynamicForm from '../../../shared/ui/DynamicForm.vue'

	const props = defineProps<{
		form: import('../../../shared/lib/dynamic-form/core').DynamicFormResponse | null
		state: FormState
		busy?: boolean
		selectedUser?: UserResource | null
		createMode?: boolean
	}>()
	const emit = defineEmits<{
		select: [user: UserResource]
		createMode: [value: boolean]
		state: [state: FormState, dirtyFields: string[]]
	}>()
	const client = useApiClient()
	const query = ref('')
	const matches = ref<UserResource[]>([])
	const selectedId = ref(props.selectedUser?.id ?? '')
	const selectedUser = ref<UserResource | null>(props.selectedUser ?? null)
	const createNew = ref(props.createMode ?? false)
	const searchError = ref('')
	const options = computed(() => matches.value.map(user => ({ label: `${user.fio} — ${user.email}`, value: user.id })))
	const loading = ref(false)
	let debounce: ReturnType<typeof setTimeout> | undefined
	let request: AbortController | undefined

	watch(query, value => {
		if (debounce) clearTimeout(debounce)
		request?.abort()
		matches.value = []
		searchError.value = ''
		loading.value = false
		if (value.trim().length < 2) return
		debounce = setTimeout(() => { void loadMatches(value.trim()) }, 300)
	})
	watch(createNew, value => {
		if (value) { selectedId.value = ''; selectedUser.value = null }
		emit('createMode', value)
	})
	function selectUser(value: string | undefined): void {
		selectedId.value = value ?? ''
		const selected = matches.value.find(user => user.id === value)
		if (selected) { selectedUser.value = selected; emit('select', selected) }
	}
	onBeforeUnmount(() => {
		if (debounce) clearTimeout(debounce);
		request?.abort()
	})

	async function loadMatches(value: string): Promise<void> {
		const controller = new AbortController()
		request = controller
		loading.value = true
		try {
			const users = await searchUsers(client, value, controller.signal)
			if (request === controller && !controller.signal.aborted) matches.value = users
		} catch {
			if (request === controller && !controller.signal.aborted) {
				matches.value = []
				searchError.value = 'Не удалось загрузить пользователей. Попробуйте ещё раз.'
			}
		} finally {
			if (request === controller) loading.value = false
		}
	}
</script>

<template>
	<div class="responsible-select">
		<div class="responsible-select__mode">
			<UButton :disabled="busy" :variant="!createNew ? 'solid' : 'outline'" @click="createNew = false">Выбрать сотрудника</UButton>
			<UButton :disabled="busy" :variant="createNew ? 'solid' : 'outline'" @click="createNew = true">Создать пользователя</UButton>
		</div>
		<div v-if="!createNew" class="responsible-select__search">
			<USelectMenu
				:model-value="selectedId"
				@update:model-value="selectUser"
				v-model:search-term="query"
				:items="options"
				:loading="loading"
				:disabled="busy"
				:ignore-filter="true"
				:ui="{ base: 'cursor-pointer', item: 'cursor-pointer' }"
				:search-input="{ placeholder: 'ФИО или email' }"
				value-key="value"
				placeholder="Выберите ответственного"
				aria-label="Ответственный"
				class="w-full"
			>
				<template #default>{{ selectedUser ? `${selectedUser.fio} — ${selectedUser.email}` : 'Выберите ответственного' }}</template>
				<template #empty>
					{{ searchError || (loading ? 'Ищем пользователей…' : query.trim().length < 2 ? 'Введите минимум 2 символа' : 'Пользователи не найдены') }}
				</template>
			</USelectMenu>
		</div>
		<DynamicForm
			v-else-if="form"
			:busy="busy"
			:definition="form.definition"
			:state="state"
			@state="(value, dirty) => emit('state', value, dirty)"
		/>
		<p v-if="createNew" class="responsible-select__hint">Для нового пользователя пароль создаётся сервером; письмо-приглашение сейчас не отправляется.</p>
	</div>
</template>

<style lang="scss" scoped>
	.responsible-select {
		display: grid;
		gap: 14px;
	}

	.responsible-select__mode {
		display: flex;
		flex-wrap: wrap;
		gap: 8px;
	}

	.responsible-select__search {
		display: grid;
		gap: 10px;
	}


	.responsible-select__search p, .responsible-select__hint {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 12px;
	}
</style>
