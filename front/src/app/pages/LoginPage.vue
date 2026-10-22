<script setup lang="ts">
	import { reactive, ref, shallowRef, useTemplateRef } from 'vue'
	import { useRoute, useRouter } from 'vue-router'
	import { z } from 'zod'
	import type { FormError, FormSubmitEvent } from '@nuxt/ui'
	import { client } from '@/shared/api/bootstrap'
	import { createUnknownApiError } from '@/shared/api'
	import { useSessionStore } from '../model/useSessionStore'
	import { RouteNames } from '@/app/router/RouteNames'

	const route = useRoute()
	const router = useRouter()
	const session = useSessionStore()
	const form = useTemplateRef<{ setErrors: (errors: FormError[]) => void }>('loginForm')
	const state = reactive({ identifier: '', password: '' })
	const isLoading = shallowRef(false)
	const show = ref(false)
	const loginError = ref('')

	const credentialsSchema = z.object({
		identifier: z.string().trim().min(1, 'Укажите логин'),
		password: z.string().min(1, 'Укажите пароль')
	})

	type Credentials = z.output<typeof credentialsSchema>

	async function submit(event: FormSubmitEvent<Credentials>): Promise<void> {
		if (isLoading.value) return

		loginError.value = ''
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
			if (normalized.type === 'unauthorized') {
				loginError.value = 'Неверный логин или пароль'
			} else if (normalized.type === 'validation') {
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
				if (fieldErrors.length === 0 || hasOtherErrors) {
					loginError.value = normalized.validation?.formErrors[0] ?? 'Проверьте введённые данные'
				}
			}
		} finally {
			isLoading.value = false
		}
	}
</script>

<template>
	<UCard class="login-card" :ui="{ body: 'p-5 sm:p-12' }">
		<UForm ref="loginForm" :schema="credentialsSchema" :state="state" class="login-form" @submit="submit">
			<div class="login-form__intro">
				<div class="login-form__brand" aria-label="Cortex Control system">
					<span class="login-form__mark">CX</span>
					<span><strong>CORTEX</strong><small>Control system</small></span>
				</div>
				<h1>Вход в систему</h1>
				<p>Введите данные учётной записи</p>
			</div>

			<UFormField label="Логин" name="identifier" required>
				<UInput v-model="state.identifier" name="identifier"
					placeholder="Введите логин" autocomplete="username" size="xl" class="login-form__input"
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
					placeholder="Введите пароль"
					size="xl"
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
			<UAlert v-if="loginError" :title="loginError" role="alert" color="error" />
			<UButton type="submit" color="primary" block :loading="isLoading" class="login-form__submit">Войти</UButton>
			<RouterLink class="login-form__forgot" :to="{ name: RouteNames.FORGOT_PASSWORD }">Забыли пароль?</RouterLink>
			<div class="login-form__note">Доступ выдаёт администратор системы</div>
		</UForm>
	</UCard>
</template>

<style scoped lang="scss">
	.login-card {
		width: min(100%, 520px);
		background: var(--cx-surface-raised);
		border: 1px solid var(--cx-border);
		border-radius: 12px;
		box-shadow: 0 16px 48px #0000001a;
	}

	.login-form {
		display: grid;
		gap: var(--cx-space-4);

		&__intro {
			display: grid;
			gap: var(--cx-space-2);
			margin-bottom: var(--cx-space-3);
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

		h1 {
			margin: 0;
			font-size: 25px;
			line-height: 1.2;
		}

		&__input {
			width: 100%;
		}

		&__submit {
			min-height: 48px;
			color: var(--cx-surface-raised);
		}

		&__error {
			margin: 0;
			color: var(--cx-red-ink);
			font-size: 12px;
		}

		&__forgot {
			width: fit-content;
			color: var(--cx-green-ink);
			font-size: 14px;
			font-weight: 600;
			text-decoration: none;
			&:hover { text-decoration: underline; }
		}

		&__note {
			padding-top: 16px;
			border-top: 1px solid var(--cx-border);
			color: var(--cx-muted);
			font-size: 12px;
		}

		p {
			margin: 0;
			color: var(--cx-text-2);
		}
	}
</style>
