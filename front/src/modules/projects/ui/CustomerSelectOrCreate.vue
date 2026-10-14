<script lang="ts" setup>
	import { computed, ref, watch } from 'vue'
	import type { FormState } from '../../../shared/lib/dynamic-form/core'
	import type { CustomerResource } from '../api'
	import CustomerForm from './CustomerForm.vue'

	const props = defineProps<{
		customers: CustomerResource[]
		form: import('../../../shared/lib/dynamic-form/core').DynamicFormResponse | null
		state: FormState
		busy?: boolean
	}>()
	const emit = defineEmits<{
		select: [customerId: string]
		createMode: [value: boolean]
		state: [state: FormState, dirtyFields: string[]]
	}>()
	const createNew = ref(true)
	const customerId = ref('')
	const filter = ref('')
	const filteredCustomers = computed(() => props.customers.filter(customer => customer.title.toLocaleLowerCase().includes(filter.value.trim().toLocaleLowerCase())))

	watch(createNew, value => emit('createMode', value))
	watch(customerId, value => { if (value) emit('select', value) })
</script>

<template>
	<div class="customer-select">
		<div aria-label="Режим выбора заказчика" class="customer-select__mode" role="group">
			<UButton :disabled="busy" :variant="createNew ? 'solid' : 'outline'" @click="createNew = true">Новый заказчик</UButton>
			<UButton :disabled="busy" :variant="!createNew ? 'solid' : 'outline'" @click="createNew = false">Выбрать существующего</UButton>
		</div>
		<CustomerForm
			v-if="createNew"
			:busy="busy"
			:form="form"
			:state="state"
			@state="(value, dirty) => emit('state', value, dirty)"
		/>
		<div v-else class="customer-select__existing">
			<UInput v-model="filter" :disabled="busy" placeholder="Фильтр загруженного списка заказчиков" />
			<select v-model="customerId" :disabled="busy" aria-label="Заказчик">
				<option value="">Выберите заказчика</option>
				<option v-for="customer in filteredCustomers" :key="customer.id" :value="customer.id">{{ customer.title }}</option>
			</select>
			<p>Поиск выполняется по загруженной странице, глобальный поиск заказчиков API пока не предоставляет.</p>
		</div>
	</div>
</template>

<style lang="scss" scoped>
	.customer-select {
		display: grid;
		gap: 14px;
	}

	.customer-select__mode {
		display: flex;
		flex-wrap: wrap;
		gap: 8px;
	}

	.customer-select__existing {
		display: grid;
		gap: 10px;
	}

	.customer-select__existing select {
		min-height: 36px;
		padding: 6px 10px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-md);
		background: var(--cx-surface-raised);
		color: var(--cx-text);
	}

	.customer-select__existing p {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 12px;
	}
</style>
