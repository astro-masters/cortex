<script setup lang="ts">
import { computed, ref } from 'vue'
import UInput from '@nuxt/ui/components/Input.vue'
import { vMaska } from 'maska/vue'
import type { MaskaDetail } from 'maska'
import { formFieldRendererProps } from './rendererProps'

const props = defineProps(formFieldRendererProps)
const emit = defineEmits(['update:modelValue'])
const passwordVisible = ref(false)

const value = computed(() => (
	typeof props.modelValue === 'string' ? props.modelValue : ''
))
const inputOptions = computed(() => {
	const {
		mask: _mask,
		showPasswordToggle: _showPasswordToggle,
		passwordStrength: _passwordStrength,
		...options
	} = props.field.rendererOptions ?? {}

	return options
})
const isPassword = computed(() => inputOptions.value.type === 'password')
const showPasswordToggle = computed(() => (
	isPassword.value && props.field.rendererOptions?.showPasswordToggle === true
))
const passwordStrengthOptions = computed(() => {
	const value = props.field.rendererOptions?.passwordStrength
	return typeof value === 'object' && value !== null
		? value as { show?: boolean; minLength?: number; requireDigit?: boolean; requireLowercase?: boolean; requireUppercase?: boolean }
		: { show: value === true }
})
const strengthRequirements = computed(() => {
	const password = value.value
	const options = passwordStrengthOptions.value
	const requirements = [
		{ text: `Не менее ${options.minLength ?? 12} символов`, met: password.length >= (options.minLength ?? 12) },
		...(options.requireDigit === false ? [] : [{ text: 'Хотя бы одна цифра', met: /\d/.test(password) }]),
		...(options.requireLowercase === false ? [] : [{ text: 'Хотя бы одна строчная буква', met: /[a-zа-яё]/.test(password) }]),
		...(options.requireUppercase === false ? [] : [{ text: 'Хотя бы одна заглавная буква', met: /[A-ZА-ЯЁ]/.test(password) }]),
	]
	return requirements
})
const strengthScore = computed(() => strengthRequirements.value.filter(requirement => requirement.met).length)
const strengthColor = computed(() => {
	if (strengthScore.value === 0) return 'neutral'
	if (strengthScore.value === strengthRequirements.value.length) return 'success'
	if (strengthScore.value <= 1) return 'error'
	return 'warning'
})
const strengthText = computed(() => {
	if (!value.value) return 'Введите пароль'
	if (strengthScore.value === strengthRequirements.value.length) return 'Надёжный пароль'
	if (strengthScore.value <= Math.ceil(strengthRequirements.value.length / 2)) return 'Слабый пароль'
	return 'Средний пароль'
})
const mask = computed(() => {
	const configuredMask = props.field.rendererOptions?.mask

	return typeof configuredMask === 'string' ? configuredMask : undefined
})
const maskOptions = computed(() => ({
	mask: mask.value,
	onMaska: (detail: MaskaDetail): void => {
		emit('update:modelValue', detail.masked)
	},
}))

function updateValue(value: string | number): void {
	emit('update:modelValue', String(value))
}
</script>

<template>
	<div v-if="isPassword && (showPasswordToggle || passwordStrengthOptions.show)" class="grid w-full gap-2">
		<UInput
			v-bind="inputOptions"
			:model-value="value"
			:type="passwordVisible ? 'text' : 'password'"
			:placeholder="props.field.placeholder"
			:disabled="props.disabled || props.field.disabled"
			:color="passwordStrengthOptions.show ? strengthColor : undefined"
			:ui="{ trailing: 'pe-1' }"
			class="w-full"
			@update:model-value="updateValue"
		>
			<template v-if="showPasswordToggle" #trailing>
				<UButton
					color="neutral"
					variant="link"
					size="sm"
					:icon="passwordVisible ? 'i-lucide-eye-off' : 'i-lucide-eye'"
					:aria-label="passwordVisible ? 'Скрыть пароль' : 'Показать пароль'"
					:aria-pressed="passwordVisible"
					@click="passwordVisible = !passwordVisible"
				/>
			</template>
		</UInput>
		<template v-if="passwordStrengthOptions.show">
			<UProgress :model-value="strengthScore" :max="strengthRequirements.length" :color="strengthColor" size="sm" />
			<p class="text-sm font-medium" aria-live="polite">{{ strengthText }}. Пароль должен содержать:</p>
			<ul class="grid gap-1" aria-label="Требования к паролю">
				<li
					v-for="requirement in strengthRequirements"
					:key="requirement.text"
					class="flex items-center gap-1 text-xs"
					:class="requirement.met ? 'text-success' : 'text-muted'"
				>
					<UIcon :name="requirement.met ? 'i-lucide-circle-check' : 'i-lucide-circle-x'" class="size-4 shrink-0" />
					{{ requirement.text }}
				</li>
			</ul>
		</template>
	</div>
	<UInput
		v-else-if="mask"
		v-maska="maskOptions"
		v-bind="inputOptions"
		:model-value="value"
		:placeholder="props.field.placeholder"
		:disabled="props.disabled || props.field.disabled"
		class="w-full"
	/>
	<UInput
		v-else
		v-bind="inputOptions"
		:model-value="value"
		:placeholder="props.field.placeholder"
		:disabled="props.disabled || props.field.disabled"
		class="w-full"
		@update:model-value="updateValue"
	/>
</template>
