<template>
	<div class="datetime-field-renderer">
		<UPopover>
			<UInputDate
				:model-value="date"
				:disabled="disabled"
				locale="ru-RU"
				class="w-full"
				@update:model-value="updateDate"
			>
				<template #trailing>
					<UIcon name="i-lucide-calendar-days" class="size-4 text-muted" />
				</template>
			</UInputDate>

			<template #content>
				<UCalendar
					:model-value="date"
					locale="ru-RU"
					@update:model-value="updateDate"
				/>
			</template>
		</UPopover>

		<UInputTime
			:model-value="time"
			:disabled="disabled"
			:hour-cycle="24"
			granularity="minute"
			locale="ru-RU"
			class="datetime-field-renderer__time"
			@update:model-value="updateTime"
		/>
	</div>
</template>

<script setup lang="ts">
	import { computed } from 'vue'
	import { CalendarDate, Time, type DateValue } from '@internationalized/date'
	import UCalendar from '@nuxt/ui/components/Calendar.vue'
	import UIcon from '@nuxt/ui/components/Icon.vue'
	import UInputDate from '@nuxt/ui/components/InputDate.vue'
	import UInputTime from '@nuxt/ui/components/InputTime.vue'
	import UPopover from '@nuxt/ui/components/Popover.vue'
	import { formFieldRendererProps } from './rendererProps'

	const props = defineProps(formFieldRendererProps)
	type TimeValue = { hour: number; minute: number }
	const emit = defineEmits<{
		'update:modelValue': [value: string]
	}>()

	const parsedValue = computed(() => parseDateTime(props.modelValue))
	const date = computed(() => parsedValue.value.date)
	const time = computed(() => parsedValue.value.time)
	const disabled = computed(() => props.disabled || props.field.disabled)

	function updateDate(value: unknown): void {
		if (!isDateValue(value)) {
			return
		}

		emitValue(value, time.value)
	}

	function isDateValue(value: unknown): value is DateValue {
		return typeof value === 'object'
			&& value !== null
			&& 'year' in value
			&& typeof value.year === 'number'
			&& 'month' in value
			&& typeof value.month === 'number'
			&& 'day' in value
			&& typeof value.day === 'number'
	}

	function updateTime(value: unknown): void {
		if (!isTimeValue(value)) {
			return
		}

		emitValue(date.value, value)
	}

	function isTimeValue(value: unknown): value is TimeValue {
		return typeof value === 'object'
			&& value !== null
			&& 'hour' in value
			&& typeof value.hour === 'number'
			&& 'minute' in value
			&& typeof value.minute === 'number'
	}

	function emitValue(selectedDate: DateValue, selectedTime: TimeValue): void {
		emit('update:modelValue', [
			String(selectedDate.year).padStart(4, '0'),
			String(selectedDate.month).padStart(2, '0'),
			String(selectedDate.day).padStart(2, '0'),
		].join('-') + 'T' + [
			String(selectedTime.hour).padStart(2, '0'),
			String(selectedTime.minute).padStart(2, '0'),
		].join(':'))
	}

	function parseDateTime(value: unknown): { date: CalendarDate; time: Time } {
		const match = typeof value === 'string'
			? /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(value)
			: null

		if (!match) {
			const now = new Date()

			return {
				date: new CalendarDate(now.getFullYear(), now.getMonth() + 1, now.getDate()),
				time: new Time(now.getHours(), now.getMinutes()),
			}
		}

		return {
			date: new CalendarDate(Number(match[1]), Number(match[2]), Number(match[3])),
			time: new Time(Number(match[4]), Number(match[5])),
		}
	}
</script>

<style scoped>
	.datetime-field-renderer {
		display: grid;
		grid-template-columns: minmax(0, 1fr) auto;
		gap: .5rem;
		align-items: center;
	}

	.datetime-field-renderer__time {
		min-width: 7.5rem;
	}

	@media (max-width: 640px) {
		.datetime-field-renderer {
			grid-template-columns: 1fr;
		}
	}
</style>
