<script setup lang="ts">
	import { reactive, ref, shallowRef, useTemplateRef } from 'vue'
	import { useRoute, useRouter } from 'vue-router'
	import { z } from 'zod'
	import type { FormError, FormSubmitEvent } from '@nuxt/ui'
	import { client } from '@/shared/api/bootstrap'
	import { createUnknownApiError, isValidationApiError } from '@/shared/api'
	import { useSessionStore } from '../model/useSessionStore'
	import { useStyledToast } from '../composable/useStyledToast'

	const route = useRoute()
	const router = useRouter()
	const session = useSessionStore()
	const { apiError } = useStyledToast()
	const form = useTemplateRef<{ setErrors: (errors: FormError[]) => void }>('loginForm')
	const state = reactive({ identifier: '', password: '' })
	const isLoading = shallowRef(false)
	const show = ref(false)

	const credentialsSchema = z.object({
		identifier: z.string().trim().min(1, 'Укажите логин'),
		password: z.string().min(1, 'Укажите пароль')
	})

	type Credentials = z.output<typeof credentialsSchema>

	async function submit(event: FormSubmitEvent<Credentials>): Promise<void> {
		if (isLoading.value) return

		isLoading.value = true
		try {
			await session.login(client, event.data.identifier, event.data.password)
			const redirect = route.query.redirect
			const destination = typeof redirect === 'string' && redirect.startsWith('/') && !redirect.startsWith('//') && !redirect.startsWith('/login')
				? redirect
				: '/'
			await router.replace(destination)
		} catch (error) {
			const normalized = createUnknownApiError(error)
			if (isValidationApiError(normalized)) {
				const fieldErrors: FormError[] = []
				for (const field of ['identifier', 'password'] as const) {
					for (const message of normalized.validation?.fieldErrors[field] ?? []) {
						fieldErrors.push({ name: field, message })
					}
				}
				form.value?.setErrors(fieldErrors)

				const hasOtherErrors = Object.keys(normalized.validation?.fieldErrors ?? {}).some(
					(field) => field !== 'identifier' && field !== 'password'
				)
				if (fieldErrors.length === 0 || hasOtherErrors) apiError(normalized)
			} else {
				apiError(normalized)
			}
		} finally {
			isLoading.value = false
		}
	}
</script>

<template>
	<UCard class="login-card">
		<UForm ref="loginForm" :schema="credentialsSchema" :state="state" class="login-form" @submit="submit">
			<div class="login-form__intro">
				<span class="login-form__eyebrow">Cortex</span>
				<h1>Вход в систему</h1>
				<p>Используйте учётную запись Cortex.</p>
			</div>

			<UFormField label="Логин" name="identifier" required>
				<UInput v-model="state.identifier" name="identifier"
					autocomplete="username" class="login-form__input"
					:disabled="isLoading"
				/>
			</UFormField>

			<UFormField label="Пароль" name="password" required>
				<UInput
					v-model="state.password"
					name="password"
					:type="show ? 'text' : 'password'"
					:ui="{ trailing: 'pe-1' }"
					autocomplete="current-password"
					class="login-form__input"
					:disabled="isLoading"
				>
					<template #trailing>
						<UButton
							color="neutral"
							variant="link"
							size="sm"
							:icon="show ? 'i-lucide-eye-off' : 'i-lucide-eye'"
							:aria-label="show ? 'Hide password' : 'Show password'"
							:aria-pressed="show"
							aria-controls="password"
							@click="show = !show"
						/>
					</template>
				</UInput>
			</UFormField>

			<UButton type="submit" color="primary" block :loading="isLoading" class="login-form__submit">Войти</UButton>
		</UForm>
	</UCard>
</template>

<style scoped lang="scss">
	.login-card {
		width: min(100%, 390px);
		background: var(--cx-surface-raised);
		box-shadow: var(--cx-shadow-box);
	}

	.login-form {
		display: grid;
		gap: var(--cx-space-4);

		&__intro {
			display: grid;
			gap: var(--cx-space-2);
			margin-bottom: var(--cx-space-2);
		}

		&__eyebrow {
			color: var(--cx-text-2);
			font: 12px var(--cx-font-mono);
			letter-spacing: .1em;
			text-transform: uppercase;
		}

		h1 {
			margin: 0;
			font-size: 25px;
			line-height: 1.2;
		}

		p {
			margin: 0;
			color: var(--cx-text-2);
		}

		&__input {
			width: 100%;
		}

		&__submit {
			min-height: var(--cx-control-height);
			color: var(--cx-text);
		}
	}
</style>
