<script setup lang="ts">
	import { reactive, ref, useTemplateRef } from 'vue'
	import { useRoute } from 'vue-router'
	import { z } from 'zod'
	import type { FormError, FormSubmitEvent } from '@nuxt/ui'
	import { client } from '@/shared/api/bootstrap'
	import { createUnknownApiError } from '@/shared/api'
	import { RouteNames } from '@/app/router/RouteNames'

	const route = useRoute()
	const token = ref(typeof route.query.token === 'string' ? route.query.token : '')
	const state = reactive({ newPassword: '', confirmPassword: '' })
	const form = useTemplateRef<{ setErrors: (errors: FormError[]) => void }>('resetForm')
	const isLoading = ref(false)
	const submitted = ref(false)
	const errorMessage = ref('')
	const showPassword = ref(false)

	const schema = z.object({
		newPassword: z.string().min(12, 'Пароль должен содержать не менее 12 символов'),
		confirmPassword: z.string().min(1, 'Повторите новый пароль')
	}).refine(value => value.newPassword === value.confirmPassword, {
		path: ['confirmPassword'],
		message: 'Пароли не совпадают'
	})

	type ResetForm = z.output<typeof schema>

	async function submit(event: FormSubmitEvent<ResetForm>): Promise<void> {
		if (isLoading.value || !token.value) return

		isLoading.value = true
		errorMessage.value = ''
		try {
			await client.post<void>('/auth/password-reset/confirm', {
				token: token.value,
				newPassword: event.data.newPassword
			})
			submitted.value = true
		} catch (error) {
			const normalized = createUnknownApiError(error)
			if (normalized.type === 'validation') {
				form.value?.setErrors((normalized.validation?.fieldErrors.newPassword ?? []).map(message => ({ name: 'newPassword', message })))
				errorMessage.value = normalized.validation?.formErrors[0] ?? normalized.message
			}
		} finally {
			isLoading.value = false
		}
	}
</script>

<template>
	<UCard class="reset-card" :ui="{ body: 'p-5 sm:p-12' }">
		<UForm ref="resetForm" :schema="schema" :state="state" class="reset-form" @submit="submit">
			<div class="reset-form__intro">
				<div class="reset-form__brand" aria-label="Cortex Control system">
					<span class="reset-form__mark">CX</span>
					<span><strong>CORTEX</strong><small>Control system</small></span>
				</div>
				<h1>Новый пароль</h1>
				<p>Придумайте пароль для своей учётной записи</p>
			</div>

			<UAlert v-if="!token" color="error" role="alert" title="Ссылка восстановления недействительна." />
			<UAlert v-else-if="submitted" role="status" title="Пароль изменён. Теперь можно войти." />
			<template v-else>
				<UFormField label="Новый пароль" name="newPassword" required>
					<UInput v-model="state.newPassword" :type="showPassword ? 'text' : 'password'" autocomplete="new-password"
						placeholder="Не менее 12 символов" size="xl" class="reset-form__input" :disabled="isLoading"
					/>
				</UFormField>
				<UFormField label="Повторите пароль" name="confirmPassword" required>
					<UInput v-model="state.confirmPassword" :type="showPassword ? 'text' : 'password'" autocomplete="new-password"
						placeholder="Повторите новый пароль" size="xl" class="reset-form__input" :disabled="isLoading"
					/>
				</UFormField>
				<UButton type="button" variant="link" color="neutral" class="reset-form__visibility" @click="showPassword = !showPassword">
					{{ showPassword ? 'Скрыть пароль' : 'Показать пароль' }}
				</UButton>
				<UAlert v-if="errorMessage" :title="errorMessage" color="error" role="alert" />
				<UButton type="submit" color="primary" block class="reset-form__submit" :loading="isLoading">Сохранить пароль</UButton>
			</template>
			<RouterLink class="reset-form__back" :to="{ name: RouteNames.LOGIN }">← Вернуться ко входу</RouterLink>
		</UForm>
	</UCard>
</template>

<style scoped lang="scss">
	.reset-card {
		width: min(100%, 520px);
		background: var(--cx-surface-raised);
		border: 1px solid var(--cx-border);
		border-radius: 12px;
		box-shadow: 0 16px 48px #0000001a;
	}

	.reset-form {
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

			> span:last-child { display: grid; gap: 2px; }
			strong { font-size: 14px; letter-spacing: .02em; }
			small { color: var(--cx-muted); font-size: 12px; }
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

		h1 { margin: 0; font-size: 26px; line-height: 1.2; }
		p { margin: 0; color: var(--cx-muted); font-size: 14px; }
		&__input { width: 100%; }
		&__visibility { width: fit-content; padding: 0; }
		&__submit { min-height: 48px; color: var(--cx-surface-raised); }

		&__back {
			width: fit-content;
			color: var(--cx-green-ink);
			font-size: 14px;
			font-weight: 600;
			text-decoration: none;
			&:hover { text-decoration: underline; }
		}
	}
</style>
