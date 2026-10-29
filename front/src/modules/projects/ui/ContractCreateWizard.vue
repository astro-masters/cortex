<script lang="ts" setup>
	import { computed, onMounted, ref } from 'vue'
	import { createAddressSuggestionLoader, useApiClient } from '@/shared/api'
	import type { FormOptionItem, FormOptionsLoader, FormState } from '@/shared/lib/dynamic-form'
	import { createDynamicFormValidator } from '@/shared/lib/dynamic-form'
	import ContractDetailsForm from './ContractDetailsForm.vue'
	import ContractWarehousesForm from './ContractWarehousesForm.vue'
	import CustomerRequisitesForm from './CustomerRequisitesForm.vue'
	import CustomerSelectOrCreate from './CustomerSelectOrCreate.vue'
	import ResponsibleSelectOrCreate from './ResponsibleSelectOrCreate.vue'
	import ContractDocumentUpload from './ContractDocumentUpload.vue'
	import ContractWizardSummary from './ContractWizardSummary.vue'
	import EstimateImportDrawer from '../../estimates/ui/EstimateImportDrawer.vue'
	import { useEstimateImport } from '../../estimates/model/useEstimateImport'
	import { useContractCreateWizard } from '../model/useContractCreateWizard'
	import type { UserResource } from '../api'

	const emit = defineEmits<{ completed: [] }>()
	const wizard = useContractCreateWizard()
	const client = useApiClient()
	const addressOptionsLoader: FormOptionsLoader = createAddressSuggestionLoader(client)
	const estimateImport = useEstimateImport()
	const importOpen = ref(false)
	const documentBusy = ref(false)
	const documentError = ref('')
	const documentLinked = ref(false)
	const documentSkipped = ref(false)
	const selectedResponsibleTitle = ref('')
	const selectedResponsible = ref<UserResource | null>(null)
	const localFieldErrors = ref<Record<string, string>>({})

	const stepItems = [
		{ value: 0, title: 'Договор', description: 'Номер, описание и адрес', icon: 'i-lucide-file-text' },
		{ value: 1, title: 'Заказчик и документ', description: 'Реквизиты и файл договора', icon: 'i-lucide-building-2' },
		{ value: 2, title: 'Ответственный', description: 'Выбор или создание пользователя', icon: 'i-lucide-user-round' },
		{ value: 3, title: 'Смета', description: 'Импорт или завершение без сметы', icon: 'i-lucide-file-spreadsheet' },
	]

	const selectedCustomerTitle = computed(() => {
		if (!wizard.createCustomerMode.value) {
			return wizard.customers.value.find(item => item.id === wizard.existingCustomerId.value)?.title ?? 'Заказчик выбран'
		}
		return stringValue(wizard.customerState.value.title) || 'Новый заказчик'
	})
	const responsibleTitle = computed(() => selectedResponsibleTitle.value || stringValue(wizard.responsibleState.value.fio) || 'Не выбран')
	const contractTitle = computed(() => stringValue(wizard.contractState.value.number) || '—')
	const contractValidationDescription = computed(() => Object.entries(localFieldErrors.value)
		.map(([name, message]) => fieldErrorDescription(name, message))
		.join(' '))
	const stepTwoValidationDescription = computed(() => {
		const errors = Object.entries(wizard.fieldErrors.value)
			.map(([name, message]) => fieldErrorDescription(name, message))
		return errors.length > 0 ? errors.join(' ') : wizard.error.value
	})

	onMounted(() => { void wizard.load() })

	function navigateStep(step: number | string | undefined): void {
		if (step === undefined) return
		const target = Number(step)
		if (target > wizard.activeStep.value && wizard.activeStep.value === 0 && !validateContractStep()) return
		if (target <= wizard.activeStep.value || wizard.completedSteps.value[target - 1]) wizard.activeStep.value = target
	}

	function nextFromContract(): void {
		if (!validateContractStep()) return
		wizard.completedSteps.value[0] = true
		wizard.activeStep.value = 1
	}

	function validateContractStep(): boolean {
		if (!wizard.contractForm.value) return false
		const normalizedState = {
			...wizard.contractState.value,
			number: stringValue(wizard.contractState.value.number).trim(),
			address: stringValue(wizard.contractState.value.address).trim(),
		}
		const fieldErrors: Record<string, string> = {}
		if (!normalizedState.number) fieldErrors.number = 'Укажите номер договора'
		if (!normalizedState.address) fieldErrors.address = 'Укажите адрес объекта, выбрав подсказку DaData'
		const schemaErrors = createDynamicFormValidator(
			wizard.contractForm.value.definition.schema,
			wizard.contractForm.value.definition.ui.fields,
		)(normalizedState)
		for (const error of schemaErrors) fieldErrors[error.name] ??= error.message
		const titles = new Set<string>()
		wizard.warehouses.value.forEach((warehouse, index) => {
			const title = warehouse.title.trim()
			if (!title) fieldErrors[`warehouse.${index}.title`] = 'Укажите название склада'
			else if (title.length > 255) fieldErrors[`warehouse.${index}.title`] = 'Название слишком длинное'
			else if (titles.has(title)) fieldErrors[`warehouse.${index}.title`] = 'Названия складов должны различаться'
			titles.add(title)
			if (!warehouse.useContractAddress && !warehouse.address.trim()) fieldErrors[`warehouse.${index}.address`] = 'Укажите адрес склада'
			else if (!warehouse.useContractAddress && warehouse.address.trim().length > 1000) fieldErrors[`warehouse.${index}.address`] = 'Адрес слишком длинный'
		})
		localFieldErrors.value = fieldErrors
		if (Object.keys(fieldErrors).length > 0) return false
		wizard.contractState.value = normalizedState
		return true
	}

	function onContractFieldSelect(name: string, item: FormOptionItem | undefined): void {
		if (name !== 'address') return
		wizard.contractCoordinates.value = {
			latitude: coordinate(item?.latitude),
			longitude: coordinate(item?.longitude),
		}
	}

	function updateContractState(state: FormState): void {
		if (state.address !== wizard.contractState.value.address) {
			wizard.contractCoordinates.value = { latitude: null, longitude: null }
		}
		wizard.contractState.value = state
	}

	function coordinate(value: unknown): string | null {
		if (typeof value !== 'string') return null
		const normalized = value.trim()
		return normalized === '' ? null : normalized
	}

	function fieldTitle(name: string): string {
		if (name.startsWith('warehouse.')) return 'Склад'
		return ({ number: 'Номер договора', address: 'Адрес объекта', title: 'Название заказчика' } as Record<string, string>)[name] ?? name
	}

	function fieldErrorDescription(name: string, message: string): string {
		const normalizedMessage = message.toLocaleLowerCase()
		if (name === 'number' && (normalizedMessage.includes('обязательно') || normalizedMessage.includes('номер договора'))) {
			return 'Укажите номер договора.'
		}
		if (name === 'address' && (normalizedMessage.includes('обязательно') || normalizedMessage.includes('адрес объекта'))) {
			return 'Укажите адрес объекта, выбрав подсказку DaData.'
		}
		if (name === 'title' && (normalizedMessage.includes('обязательно') || normalizedMessage.includes('название заказчика'))) {
			return 'Укажите название заказчика.'
		}
		return `${fieldTitle(name)}: ${message.trim().replace(/[.!?]+$/, '')}.`
	}

	function setCustomerMode(value: boolean): void {
		wizard.setCreateCustomerMode(value)
		if (!value && wizard.existingCustomerId.value) void wizard.selectCustomer(wizard.existingCustomerId.value)
	}

	async function saveCustomerAndContract(): Promise<void> {
		localFieldErrors.value = {}
		await wizard.saveStepTwo()
	}

	function continueFromCustomer(): void {
		if (documentBusy.value) return
		if (documentError.value && !documentSkipped.value) return
		wizard.completeStepTwo()
	}

	async function setResponsibleMode(value: boolean): Promise<void> {
		wizard.setCreateResponsibleMode(value)
		if (value) {
			selectedResponsibleTitle.value = ''
			selectedResponsible.value = null
			try {
				await wizard.loadResponsibleDefinition()
			} catch (error) {
				wizard.error.value = error instanceof Error ? error.message : 'Не удалось загрузить форму пользователя.'
			}
		}
	}

	function setResponsible(user: UserResource): void {
		selectedResponsible.value = user
		wizard.setSelectedResponsible(user.id)
		selectedResponsibleTitle.value = `${user.fio} · ${user.email}`
	}

	async function saveResponsible(): Promise<void> {
		await wizard.saveStepThree()
	}

	function finish(): void {
		wizard.complete()
		emit('completed')
	}

	function stringValue(value: unknown): string {
		return typeof value === 'string' ? value : ''
	}
</script>

<template>
	<section class="contract-wizard">
		<header class="contract-wizard__header">
			<div>
				<span class="contract-wizard__eyebrow">Создание договора</span>
				<h1>Новый договор</h1>
				<p>Заполните четыре шага. Данные сохраняются по мере прохождения мастера.</p>
			</div>
			<UButton aria-label="Сбросить мастер" color="neutral" icon="i-lucide-x" variant="outline" @click="wizard.reset(); selectedResponsible = null; selectedResponsibleTitle = ''">Сбросить</UButton>
		</header>

		<div v-if="wizard.loading.value" class="contract-wizard__loading">
			<USkeleton class="h-12 w-full" />
			<USkeleton class="h-64 w-full" />
		</div>
		<div v-else-if="!wizard.isReady.value" class="contract-wizard__load-error" role="alert">
			<p>{{ wizard.error.value || 'Формы недоступны для текущего пользователя.' }}</p>
			<UButton variant="outline" @click="wizard.load">Повторить загрузку</UButton>
		</div>
		<div v-else class="contract-wizard__layout">
			<div class="contract-wizard__main">
				<UStepper
					:items="stepItems"
					:linear="false"
					:model-value="wizard.activeStep.value"
					class="contract-wizard__stepper"
					orientation="vertical"
					@update:model-value="navigateStep"
				/>

				<article v-if="wizard.activeStep.value === 0" class="contract-wizard__panel">
					<div class="contract-wizard__panel-heading"><span>01</span>
						<div><h2>Договор</h2><p>{{ wizard.contract.value ? 'Договор и склады сохранены.' : 'Укажите данные объекта и проверьте склады.' }}</p></div>
					</div>
					<ContractDetailsForm
						:busy="wizard.saving.value || Boolean(wizard.contract.value) || Boolean(wizard.pendingWrite.value)"
						:errors="{ ...localFieldErrors, ...wizard.fieldErrors.value }"
						:form="wizard.contractForm.value"
						:options-loader="addressOptionsLoader"
						:state="wizard.contractState.value"
						@state="updateContractState"
						@field-select="onContractFieldSelect"
					/>
					<ContractWarehousesForm
						:warehouses="wizard.warehouses.value"
						:contract-address="stringValue(wizard.contractState.value.address)"
						:contract-coordinates="wizard.contractCoordinates.value"
						:saved="Boolean(wizard.contract.value)"
						:options-loader="addressOptionsLoader"
						:errors="localFieldErrors"
						:disabled="wizard.saving.value || Boolean(wizard.contract.value) || Boolean(wizard.pendingWrite.value)"
						@update="wizard.warehouses.value = $event"
					/>
					<UAlert
						v-if="contractValidationDescription"
						color="error"
						icon="i-lucide-circle-alert"
						title="Проверьте данные договора"
						:description="contractValidationDescription"
					/>
					<UAlert
						v-else-if="wizard.error.value"
						color="error"
						icon="i-lucide-circle-alert"
						title="Не удалось выполнить действие"
						:description="wizard.error.value"
					/>
					<div class="contract-wizard__actions">
						<UButton :disabled="wizard.saving.value" @click="nextFromContract">Продолжить</UButton>
					</div>
				</article>

				<article v-else-if="wizard.activeStep.value === 1" class="contract-wizard__panel">
					<div class="contract-wizard__panel-heading"><span>02</span>
						<div><h2>Заказчик и документ</h2><p>Заказчик обязателен. Реквизиты и документ можно добавить сейчас.</p></div>
					</div>
					<template v-if="!wizard.stepTwoSaved.value">
						<CustomerSelectOrCreate
							:busy="wizard.saving.value"
							:customers="wizard.customers.value"
							:form="wizard.customerForm.value"
							:state="wizard.customerState.value"
							@select="wizard.selectCustomer"
							@state="value => wizard.customerState.value = value"
							@create-mode="setCustomerMode"
						/>
						<div v-if="wizard.requisiteForm.value" class="contract-wizard__requisites">
							<h3>Реквизиты заказчика <span>необязательно</span></h3>
							<CustomerRequisitesForm
								:busy="wizard.saving.value"
								:form="wizard.requisiteForm.value"
								:read-only="!wizard.createCustomerMode.value"
								:state="wizard.requisiteState.value"
								@state="value => wizard.requisiteState.value = value"
							/>
						</div>
					</template>
					<template v-else>
						<div class="contract-wizard__saved">
							<UIcon name="i-lucide-circle-check" />
							<span>Заказчик {{ selectedCustomerTitle }} и договор {{ contractTitle }} сохранены.</span></div>
						<ContractDocumentUpload
							v-if="wizard.contract.value"
							:contract-id="wizard.contract.value.id"
							@busy="documentBusy = $event"
							@failed="documentError = $event"
							@linked="documentLinked = true; documentError = ''"
						/>
						<p v-if="documentLinked" class="contract-wizard__saved">Документ прикреплён к договору.</p>
						<div v-if="documentError" class="contract-wizard__error" role="alert">
							<span>{{ documentError }}</span>
							<UButton size="xs" variant="outline" @click="documentSkipped = true">Продолжить без документа</UButton>
						</div>
					</template>
					<UAlert
						v-if="stepTwoValidationDescription"
						color="error"
						icon="i-lucide-circle-alert"
						title="Проверьте данные заказчика и договора"
						:description="stepTwoValidationDescription"
					/>
					<div class="contract-wizard__actions">
						<UButton :disabled="wizard.saving.value" color="neutral" variant="outline" @click="wizard.activeStep.value = 0">Назад</UButton>
						<template v-if="wizard.pendingWrite.value">
							<UButton v-if="!wizard.pendingWrite.value.checked" :disabled="wizard.saving.value" :loading="wizard.saving.value" variant="outline" @click="wizard.checkPendingWrite">
								Проверить реестр
							</UButton>
							<UButton v-else :disabled="wizard.saving.value" :loading="wizard.saving.value" color="warning" @click="wizard.allowPendingRetry">
								Реестр проверен — повторить
							</UButton>
						</template>
						<UButton v-else-if="!wizard.stepTwoSaved.value" :disabled="wizard.saving.value" :loading="wizard.saving.value" @click="saveCustomerAndContract">
							Сохранить заказчика и договор
						</UButton>
						<UButton v-else :disabled="documentBusy || (Boolean(documentError) && !documentSkipped)" @click="continueFromCustomer">К
							ответственному
						</UButton>
					</div>
				</article>

				<article v-else-if="wizard.activeStep.value === 2" class="contract-wizard__panel">
					<div class="contract-wizard__panel-heading"><span>03</span>
						<div><h2>Ответственный</h2><p>Выберите пользователя или создайте карточку с обязательными контактами и ролью.</p></div>
					</div>
					<ResponsibleSelectOrCreate
						:selected-user="selectedResponsible"
						:create-mode="wizard.createResponsibleMode.value"
						:busy="wizard.saving.value"
						:form="wizard.responsibleForm.value"
						:state="wizard.responsibleState.value"
						@select="setResponsible"
						@state="value => wizard.responsibleState.value = value"
						@create-mode="setResponsibleMode"
					/>
					<div v-if="wizard.error.value" class="contract-wizard__error" role="alert">{{ wizard.error.value }}</div>
					<div class="contract-wizard__actions">
						<UButton :disabled="wizard.saving.value" color="neutral" variant="outline" @click="wizard.activeStep.value = 1">Назад</UButton>
						<template v-if="wizard.pendingWrite.value">
							<UButton v-if="!wizard.pendingWrite.value.checked" :disabled="wizard.saving.value" :loading="wizard.saving.value" variant="outline" @click="wizard.checkPendingWrite">
								Проверить реестр
							</UButton>
							<UButton v-else :disabled="wizard.saving.value" :loading="wizard.saving.value" color="warning" @click="wizard.allowPendingRetry">
								Реестр проверен — повторить
							</UButton>
						</template>
						<UButton v-else :disabled="wizard.saving.value" :loading="wizard.saving.value" @click="saveResponsible">Сохранить и продолжить</UButton>
					</div>
				</article>

				<article v-else class="contract-wizard__panel">
					<div class="contract-wizard__panel-heading"><span>04</span>
						<div><h2>Смета</h2><p>Загрузите XLSX для разбора и публикации новой версии либо завершите договор без сметы.</p></div>
					</div>
					<div class="contract-wizard__estimate-card">
						<UIcon name="i-lucide-file-spreadsheet" />
						<div><strong>Импорт сметы</strong><p>Файл проверяется в staging. Смета появится в договоре только после публикации.</p></div>
						<UButton @click="importOpen = true">{{ estimateImport.activeImport ? 'Открыть импорт' : 'Добавить XLSX' }}</UButton>
					</div>
					<div v-if="wizard.error.value" class="contract-wizard__error" role="alert">{{ wizard.error.value }}</div>
					<div class="contract-wizard__actions">
						<UButton color="neutral" variant="outline" @click="wizard.activeStep.value = 2">Назад</UButton>
						<UButton variant="outline" @click="finish">Завершить без сметы</UButton>
						<UButton v-if="estimateImport.activeImport?.state === 'published'" @click="finish">Завершить</UButton>
					</div>
				</article>
			</div>

			<ContractWizardSummary
				:contract="wizard.contractState.value"
				:warehouses="wizard.warehouses.value"
				:customer="wizard.customerState.value"
				:customer-title="selectedCustomerTitle"
				:responsible="wizard.responsibleState.value"
				:responsible-title="responsibleTitle"
				:step="wizard.activeStep.value"
				@edit="wizard.activeStep.value = $event"
			/>
		</div>

		<EstimateImportDrawer
			v-if="wizard.contract.value"
			v-model:open="importOpen"
			:contract-id="wizard.contract.value.id"
			:contract-number="wizard.contract.value.number"
		/>
	</section>
</template>

<style lang="scss" scoped>
	.contract-wizard {
		display: grid;
		gap: 20px;
	}

	.contract-wizard__header {
		display: flex;
		align-items: flex-start;
		justify-content: space-between;
		gap: 16px;
	}

	.contract-wizard__header h1 {
		margin: 5px 0;
		font-size: 25px;
	}

	.contract-wizard__header p {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 13px;
	}

	.contract-wizard__eyebrow {
		color: var(--cx-green-ink);
		font: 11px var(--cx-font-mono);
		letter-spacing: .1em;
		text-transform: uppercase;
	}

	.contract-wizard__layout {
		display: grid;
		grid-template-columns: minmax(0, 1fr) 280px;
		align-items: start;
		gap: 20px;
	}

	.contract-wizard__main {
		display: grid;
		grid-template-columns: 190px minmax(0, 1fr);
		align-items: start;
		gap: 18px;
		min-width: 0;
	}

	.contract-wizard__stepper {
		padding: 16px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);
	}

	.contract-wizard__panel {
		display: grid;
		gap: 18px;
		padding: 20px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
		background: var(--cx-surface-raised);
		box-shadow: var(--cx-shadow-box);
	}

	.contract-wizard__panel-heading {
		display: flex;
		gap: 12px;
		align-items: flex-start;
	}

	.contract-wizard__panel-heading > span {
		display: grid;
		place-items: center;
		width: 28px;
		height: 28px;
		flex: 0 0 auto;
		border-radius: var(--cx-radius-sm);
		background: color-mix(in srgb, var(--cx-green-ink) 10%, transparent);
		color: var(--cx-green-ink);
		font: 11px var(--cx-font-mono);
	}

	.contract-wizard__panel-heading h2 {
		margin: 0 0 4px;
		font-size: 17px;
	}

	.contract-wizard__panel-heading p {
		margin: 0;
		color: var(--cx-text-2);
		font-size: 12px;
		line-height: 1.5;
	}

	.contract-wizard__actions {
		display: flex;
		justify-content: flex-end;
		flex-wrap: wrap;
		gap: 8px;
		padding-top: 4px;
	}

	.contract-wizard__requisites {
		display: grid;
		gap: 12px;
		padding-top: 16px;
		border-top: 1px solid var(--cx-border);
	}

	.contract-wizard__requisites h3 {
		margin: 0;
		font-size: 14px;
	}

	.contract-wizard__requisites h3 span {
		margin-inline-start: 6px;
		color: var(--cx-text-2);
		font-size: 11px;
		font-weight: 400;
	}

	.contract-wizard__saved {
		display: flex;
		align-items: center;
		gap: 7px;
		margin: 0;
		color: var(--cx-green-ink);
		font-size: 13px;
	}

	.contract-wizard__error, .contract-wizard__load-error {
		display: flex;
		flex-wrap: wrap;
		align-items: center;
		justify-content: space-between;
		gap: 10px;
		color: var(--cx-danger, #a83327);
		font-size: 13px;
	}

	.contract-wizard__load-error {
		padding: 18px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-lg);
	}

	.contract-wizard__load-error p {
		margin: 0;
	}

	.contract-wizard__loading {
		display: grid;
		gap: 12px;
	}

	.contract-wizard__estimate-card {
		display: flex;
		align-items: center;
		gap: 14px;
		padding: 16px;
		border: 1px solid var(--cx-border);
		border-radius: var(--cx-radius-md);
		background: var(--cx-surface);
	}

	.contract-wizard__estimate-card > :deep(svg) {
		width: 22px;
		height: 22px;
		flex: 0 0 auto;
		color: var(--cx-green-ink);
	}

	.contract-wizard__estimate-card div {
		flex: 1;
	}

	.contract-wizard__estimate-card strong {
		font-size: 13px;
	}

	.contract-wizard__estimate-card p {
		margin: 4px 0 0;
		color: var(--cx-text-2);
		font-size: 12px;
		line-height: 1.45;
	}

	@media (max-width: 960px) {
		.contract-wizard__layout {
			grid-template-columns: 1fr;
		}
		.contract-wizard__layout > :deep(.wizard-summary) {
			display: none;
		}
	}

	@media (max-width: 640px) {
		.contract-wizard__main {
			grid-template-columns: 1fr;
		}
		.contract-wizard__header {
			flex-direction: column;
		}
		.contract-wizard__panel {
			margin-inline-start: 0;
			padding: 15px;
		}
		.contract-wizard__estimate-card {
			align-items: flex-start;
			flex-wrap: wrap;
		}
		.contract-wizard__estimate-card UButton {
			width: 100%;
			justify-content: center;
		}
	}
</style>
