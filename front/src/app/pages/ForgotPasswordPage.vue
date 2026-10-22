<script setup lang="ts">
	import { computed, reactive, ref, useTemplateRef } from 'vue'
	import { z } from 'zod'
	import type { FormError, FormSubmitEvent } from '@nuxt/ui'
	import { vMaska } from 'maska/vue'
	import { client } from '@/shared/api/bootstrap'
	import { createUnknownApiError } from '@/shared/api'
	import { RouteNames } from '@/app/router/RouteNames'

	type ContactMethod = 'email' | 'phone'

	const method = ref<ContactMethod>('email')
	const state = reactive({ contact: '' })
	const submitted = ref(false)
	const isLoading = ref(false)
	const errorMessage = ref('')
	const successMessage = ref('')
	const form = useTemplateRef<{ setErrors: (errors: FormError[]) => void }>('forgotForm')

	const contactSchema = computed(() => z.object({
		contact: method.value === 'email'
			? z.string().trim().email('Введите корректный email, например name@company.ru')
			: z.string().refine(value => value.replace(/\D/g, '').length === 11, 'Введите телефон в формате +7 (###) ###-##-##')
	}))

	function selectMethod(nextMethod: ContactMethod): void {
		method.value = nextMethod
		state.contact = ''
		resetFeedback()
	}

	function resetFeedback(): void {
		submitted.value = false
		errorMessage.value = ''
		successMessage.value = ''
	}

	async function submit(event: FormSubmitEvent<{ contact: string }>): Promise<void> {
		if (isLoading.value) return

		isLoading.value = true
		errorMessage.value = ''
		try {
			const response = await client.post<{ message: string }>('/auth/password-reset/request', {
				method: method.value,
				contact: event.data.contact
			})
			successMessage.value = response.message
			submitted.value = true
		} catch (error) {
			const normalized = createUnknownApiError(error)
			if (normalized.type === 'validation') {
				form.value?.setErrors((normalized.validation?.fieldErrors.contact ?? []).map(message => ({ name: 'contact', message })))
				errorMessage.value = normalized.validation?.formErrors[0] ?? ''
			}
		} finally {
			isLoading.value = false
		}
	}
</script>

<template>
	<UCard class="forgot-card" :ui="{ body: 'p-5 sm:p-12' }">
		<UForm ref="forgotForm" :key="method" :schema="contactSchema" :state="state" class="forgot-form" @submit="submit">
			<div class="forgot-form__intro">
				<div class="forgot-form__brand" aria-label="Cortex Control system">
					<span class="forgot-form__mark">CX</span>
					<span><strong>CORTEX</strong><small>Control system</small></span>
				</div>
				<h1>Восстановление доступа</h1>
				<p>Укажите email или телефон учётной записи</p>
			</div>

			<div class="forgot-form__switch" role="group" aria-label="Способ восстановления">
				<UButton type="button" block :color="method === 'email' ? 'primary' : 'neutral'"
					:variant="method === 'email' ? 'solid' : 'outline'"
					:aria-pressed="method === 'email'"
					:disabled="isLoading"
					@click="selectMethod('email')"
				>
					Email
				</UButton>
				<UButton type="button" block :color="method === 'phone' ? 'primary' : 'neutral'"
					:variant="method === 'phone' ? 'solid' : 'outline'"
					:aria-pressed="method === 'phone'"
					:disabled="isLoading"
					@click="selectMethod('phone')"
				>
					Телефон
				</UButton>
			</div>

			<UFormField :label="method === 'email' ? 'Электронная почта' : 'Номер телефона'" name="contact" required>
				<UInput
					v-if="method === 'email'"
					v-model="state.contact"
					name="contact"
					type="email"
					placeholder="name@company.ru"
					size="xl"
					autocomplete="email"
					class="forgot-form__input"
					:disabled="isLoading"
					@update:model-value="resetFeedback"
				/>
				<UInput
					v-else
					v-model="state.contact"
					v-maska="'+7 (###) ###-##-##'"
					name="contact"
					type="tel"
					placeholder="+7 (___) ___-__-__"
					size="xl"
					autocomplete="tel"
					class="forgot-form__input"
					:disabled="isLoading"
					@update:model-value="resetFeedback"
				/>
			</UFormField>
			<UAlert v-if="errorMessage" :title="errorMessage" role="alert" color="error" />
			<UAlert v-if="submitted" role="status"
				:title="successMessage"
			/>
			<UButton v-if="!submitted" type="submit" color="primary" block class="forgot-form__submit" :loading="isLoading">Отправить инструкцию</UButton>
			<RouterLink class="forgot-form__back" :to="{ name: RouteNames.LOGIN }">← Вернуться ко входу</RouterLink>
			<div class="forgot-form__note">Инструкция придёт на email, указанный в учётной записи. Ссылка действует 2 часа.</div>
		</UForm>
	</UCard>
</template>

<style scoped lang="scss">
	.forgot-card {
		width: min(100%, 520px);
		background: var(--cx-surface-raised);
		border: 1px solid var(--cx-border);
		border-radius: 12px;
		box-shadow: 0 16px 48px #0000001a;
	}

	.forgot-form {
		display: grid;
		gap: var(--cx-space-4);

		&__intro {
			display: grid;
			gap: var(--cx-space-2);
			margin-bottom: var(--cx-space-2);
		}

		&__brand {
			display: flex;
			align-items: center;
			gap: 12px;
			margin-bottom: 18px;

			> span:last-child {
				display: grid;
				gap: 2px;
			}

			strong {
				font-size: 14px;
				letter-spacing: .02em;
			}

			small {
				color: var(--cx-muted);
				font-size: 12px;
			}
		}

		&__mark {
			display: grid;
			width: 40px;
			height: 40px;
			place-items: center;
			border-radius: 7px;
			background: var(--cx-green-ink);
			color: var(--cx-surface-raised);
			font-size: 17px;
			font-weight: 700;
		}

		h1 {
			margin: 0;
			font-size: 26px;
			line-height: 1.2;
		}

		p {
			margin: 0;
			color: var(--cx-muted);
			font-size: 14px;
		}

		&__input {
			width: 100%;
		}

		&__switch {
			display: grid;
			grid-template-columns: 1fr 1fr;
			gap: 4px;

			:deep(button) {
				min-height: 40px;
			}
		}

		&__hint {
			margin-top: -8px !important;
			font-size: 12px !important;
		}

		&__notice {
			padding: 10px 12px;
			border: 1px solid var(--cx-border);
			border-radius: 4px;
			background: var(--cx-surface);
			color: var(--cx-text-2) !important;
			font-size: 13px !important;
		}

		&__submit {
			min-height: 48px;
			color: var(--cx-surface-raised);
		}

		&__back {
			width: fit-content;
			color: var(--cx-green-ink);
			font-size: 14px;
			font-weight: 600;
			text-decoration: none;

			&:hover {
				text-decoration: underline;
			}
		}

		&__note {
			padding-top: 16px;
			border-top: 1px solid var(--cx-border);
			color: var(--cx-muted);
			font-size: 12px;
		}
	}
</style>
