<script setup lang="ts">
import { ref } from 'vue'
import DynamicForm from '@/shared/ui/DynamicForm.vue'
import type { DynamicFormDefinition, FormOptionItem, FormOptionsLoader, FormState } from '@/shared/lib/dynamic-form/core'
import type { ContractWarehouseDraft } from '../model/contractWarehouses'

const props = defineProps<{
    warehouses: ContractWarehouseDraft[]
    contractAddress: string
    contractCoordinates: { latitude: string | null; longitude: string | null }
    saved: boolean
    optionsLoader: FormOptionsLoader
    errors: Record<string, string>
    disabled: boolean
}>()
const emit = defineEmits<{ update: [warehouses: ContractWarehouseDraft[]] }>()
const editing = ref<number[]>(props.warehouses.flatMap((warehouse, index) => warehouse.useContractAddress ? [] : [index]))

const addressDefinition: DynamicFormDefinition = {
    version: 1,
    schema: { type: 'object', required: ['address'], properties: { address: { type: 'string', minLength: 1, maxLength: 1000 } } },
    ui: { fields: [{
        name: 'address', widget: 'autosuggest', label: 'Адрес склада', placeholder: 'Город, улица, дом',
        datasource: { url: '/address-suggestions', queryParam: 'query', idKey: 'value', labelKey: 'value', minChars: 3, debounceMs: 400 },
    }] },
}

function update(index: number, patch: Partial<ContractWarehouseDraft>): void {
    emit('update', props.warehouses.map((warehouse, i) => i === index ? { ...warehouse, ...patch } : warehouse))
}

function editAddress(index: number): void {
    const warehouse = props.warehouses[index]
    if (!warehouse) return
    if (!editing.value.includes(index)) editing.value.push(index)
    if (warehouse.useContractAddress) update(index, { useContractAddress: false, address: props.contractAddress, ...props.contractCoordinates })
}

function useObjectAddress(index: number): void {
    update(index, { useContractAddress: true, address: '', latitude: null, longitude: null })
    editing.value = editing.value.filter(item => item !== index)
}

function updateAddress(index: number, state: FormState): void {
    const address = typeof state.address === 'string' ? state.address : ''
    if (address !== props.warehouses[index]?.address) update(index, { address, latitude: null, longitude: null })
}

function selectAddress(index: number, name: string, item: FormOptionItem | undefined): void {
    if (name !== 'address' || !item) return
    const coordinate = (value: unknown): string | null => typeof value === 'string' && value.trim() ? value.trim() : null
    update(index, { ...(item?.id != null ? { address: String(item.id) } : {}), latitude: coordinate(item?.latitude), longitude: coordinate(item?.longitude) })
}
</script>

<template>
    <section class="contract-warehouses" aria-labelledby="contract-warehouses-title">
        <div>
            <h3 id="contract-warehouses-title">Склады договора</h3>
            <p>Создадим три склада. По умолчанию их адрес — адрес объекта.</p>
        </div>
        <div v-for="(warehouse, index) in warehouses" :key="index" class="contract-warehouses__item">
            <UFormField :label="`Название склада ${index + 1}`" :error="errors[`warehouse.${index}.title`]" required>
                <UInput :model-value="warehouse.title" :disabled="disabled" maxlength="255" class="w-full" @update:model-value="value => update(index, { title: String(value) })" />
            </UFormField>
            <template v-if="!warehouse.useContractAddress && editing.includes(index) && !disabled">
                <DynamicForm :definition="addressDefinition" :state="{ address: warehouse.address }" :errors="{ address: errors[`warehouse.${index}.address`] ?? '' }" :options-loader="optionsLoader" @state="state => updateAddress(index, state)" @field-select="(name, item) => selectAddress(index, name, item)" />
                <UButton color="neutral" variant="link" size="xs" @click="useObjectAddress(index)">Вернуть адрес объекта</UButton>
            </template>
            <div v-else class="contract-warehouses__address">
                <div><span>Адрес склада</span><p>{{ warehouse.useContractAddress ? (contractAddress || 'Адрес объекта ещё не указан') : warehouse.address }}</p></div>
                <UButton v-if="!disabled" variant="link" size="xs" @click="editAddress(index)">Изменить</UButton>
            </div>
        </div>
        <p v-if="saved">Договор и склады сохранены. Изменить склады можно в разделе «Склады».</p>
    </section>
</template>

<style scoped lang="scss">
.contract-warehouses { display: grid; gap: 12px; border-top: 1px solid var(--cx-border); padding-top: 18px; }
.contract-warehouses h3 { margin: 0; font-size: 15px; }
.contract-warehouses p { margin: 5px 0 0; color: var(--cx-text-2); font-size: 12px; line-height: 1.5; }
.contract-warehouses__item { display: grid; gap: 12px; padding: 14px; border: 1px solid var(--cx-border); border-radius: var(--cx-radius-md); background: var(--cx-surface); }
.contract-warehouses__address { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.contract-warehouses__address span { color: var(--cx-text-2); font-size: 12px; }
.contract-warehouses__address p { color: var(--cx-text); overflow-wrap: anywhere; }
</style>
