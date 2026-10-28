<script lang="ts" setup>
	import type { ContractWarehouseDraft } from '../model/contractWarehouses'
	import type { FormState } from '../../../shared/lib/dynamic-form/core'

	defineProps<{
		step: number
		contract: FormState
		warehouses: ContractWarehouseDraft[]
		customer: FormState
		responsible: FormState
		customerTitle?: string
		responsibleTitle?: string
	}>()

	const emit = defineEmits<{ edit: [step: number] }>()

	function value(state: FormState, key: string): string {
		const item = state[key]
		return typeof item === 'string' && item.trim() ? item : '—'
	}
</script>

<template>
	<aside aria-label="Сводка договора" class="wizard-summary">
		<div class="wizard-summary__heading">
			<UIcon aria-hidden="true" name="i-lucide-clipboard-list" />
			<strong>Сводка</strong>
		</div>
		<section>
			<div class="wizard-summary__section-heading">
				<strong>Договор</strong>
				<UButton :disabled="step === 0" size="xs" variant="ghost" @click="emit('edit', 0)">Изменить</UButton>
			</div>
			<dl>
				<dt>Номер</dt>
				<dd>{{ value(contract, 'number') }}</dd>
				<dt>Адрес</dt>
				<dd>{{ value(contract, 'address') }}</dd>
			</dl>
		</section>
		<section>
			<div class="wizard-summary__section-heading"><strong>Склады · 3</strong></div>
			<div v-for="(warehouse, index) in warehouses" :key="index" class="wizard-summary__warehouse">
				<strong>{{ warehouse.title.trim() || 'Без названия' }}</strong>
				<span v-if="!warehouse.useContractAddress">{{ warehouse.address || 'Адрес не указан' }}</span>
			</div>
		</section>
		<section>
			<div class="wizard-summary__section-heading">
				<strong>Заказчик</strong>
				<UButton :disabled="step < 2" size="xs" variant="ghost" @click="emit('edit', 1)">Изменить</UButton>
			</div>
			<p>{{ customerTitle || value(customer, 'title') }}</p>
		</section>
		<section>
			<div class="wizard-summary__section-heading">
				<strong>Ответственный</strong>
				<UButton :disabled="step < 3" size="xs" variant="ghost" @click="emit('edit', 2)">Изменить</UButton>
			</div>
			<p>{{ responsibleTitle || value(responsible, 'fio') }}</p>
		</section>
		<p class="wizard-summary__note">Смету можно добавить сейчас или позже из раздела «Сметы».</p>
	</aside>
</template>

<style lang="scss" scoped>
	.wizard-summary {
		position: sticky;
		top: 18px;
		align-self: start;
		display: grid;
		gap: 18px;
		padding: 18px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);
		box-shadow: var(--cx-shadow-box);

		section {
			display: grid;
			gap: 8px;
			padding-top: 12px;
			border-top: 1px solid var(--cx-border);
		}

		section p {
			margin: 0;
			color: var(--cx-text-2);
			font-size: 13px;
		}

		&__heading, &__section-heading {
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 8px;
		}

		&__heading {
			justify-content: flex-start;
			color: var(--cx-text);
		}

		&__heading :deep(svg) {
			color: var(--cx-green-ink);
		}

		dl {
			display: grid;
			grid-template-columns: 72px minmax(0, 1fr);
			gap: 6px 10px;
			margin: 0;
			font-size: 12px;
		}

		dt {
			color: var(--cx-text-2);
		}

		dd {
			overflow-wrap: anywhere;
			margin: 0;
			color: var(--cx-text);
		}

		&__warehouse { display: grid; gap: 3px; font-size: 12px; overflow-wrap: anywhere; }
		&__warehouse span { color: var(--cx-text-2); }

		&__note {
			margin: 0;
			color: var(--cx-text-2);
			font-size: 12px;
			line-height: 1.5;
		}
	}
</style>
