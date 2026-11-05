<script setup lang="ts">
import { computed, nextTick, onMounted, ref, shallowRef } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useApiClient } from '@/shared/api'
import { loadContracts, uploadStoredFile, type ContractResource } from '@/modules/projects/api'
import { getContractEstimate, getEstimatePositions, type EstimatePosition } from '@/modules/estimates/api'
import { loadMeasurementUnits, type MeasurementUnit } from '@/modules/catalog/api'
import { createUpdDraft, createWarehouseZone, loadUpdDraft, loadWarehouses, loadWarehouseZones, postUpdDraft, saveUpdDraft, type UpdDraft, type UpdLineAssignment, type UpdPreviewLine, type Warehouse, type WarehouseZone } from '../api'

const client = useApiClient()
const route = useRoute()
const router = useRouter()
const draft = ref<UpdDraft | null>(null)
const assignments = ref<Record<string, UpdLineAssignment>>({})
const contracts = ref<ContractResource[]>([])
const warehouses = ref<Warehouse[]>([])
const zones = ref<WarehouseZone[]>([])
const units = ref<MeasurementUnit[]>([])
const positions = ref<Record<string, EstimatePosition[]>>({})
const estimateErrors = ref<Record<string, string>>({})
const selected = ref<string[]>([])
const filter = shallowRef<'all' | 'incomplete' | 'errors'>('all')
const step = shallowRef<'upload' | 'distribution' | 'review' | 'posted'>('upload')
const busy = shallowRef(false)
const loading = shallowRef(true)
const error = shallowRef('')
const fileName = shallowRef('')
const fileInput = ref<HTMLInputElement | null>(null)
const bulk = ref<UpdLineAssignment>({ contractId: null, warehouseId: null, zoneId: null, estimatePositionId: null, metricId: null })
const zoneDialogOpen = ref(false)
const zoneCode = ref('')
const zoneTitle = ref('')
const zoneError = ref('')
const zoneSaving = ref(false)
const zoneTarget = ref<{ type: 'line'; number: string } | { type: 'bulk' } | null>(null)
const zoneMenuOpen = ref<Record<string, boolean>>({})
const bulkZoneMenuOpen = ref(false)

const lines = computed(() => draft.value?.preview.lines ?? [])
const incompleteCount = computed(() => lines.value.filter(line => !complete(line)).length)
const errorCount = computed(() => lines.value.filter(line => line.validationErrors.length || !assignment(line).metricId).length)
const visibleLines = computed(() => lines.value.filter(line => filter.value === 'all' || (filter.value === 'incomplete' ? !complete(line) : line.validationErrors.length || !assignment(line).metricId)))
const contractOptions = computed(() => contracts.value.map(item => ({ label: `${item.number} — ${item.customerTitle}`, value: item.id })))
const unitOptions = computed(() => units.value.map(item => ({ label: item.title, value: item.id })))
const selectedCount = computed(() => selected.value.length)
const allSelected = computed(() => visibleLines.value.length > 0 && visibleLines.value.every(line => selected.value.includes(line.sourceLineNumber)))
const groups = computed(() => {
  const result = new Map<string, { contract: string; warehouse: string; count: number }>()
  for (const line of lines.value) {
    const item = assignment(line)
    if (!item.contractId || !item.warehouseId) continue
    const key = `${item.contractId}:${item.warehouseId}`
    const current = result.get(key)
    if (current) current.count++
    else result.set(key, {
      contract: contracts.value.find(contract => contract.id === item.contractId)?.number ?? 'Договор',
      warehouse: warehouses.value.find(warehouse => warehouse.id === item.warehouseId)?.title ?? 'Склад',
      count: 1,
    })
  }
  return [...result.values()]
})

function blankAssignment(metricId: string | null = null): UpdLineAssignment {
  return { contractId: null, warehouseId: null, zoneId: null, estimatePositionId: null, metricId }
}
function assignment(line: UpdPreviewLine): UpdLineAssignment {
  return assignments.value[line.sourceLineNumber] ?? blankAssignment(line.metricId)
}
function complete(line: UpdPreviewLine): boolean {
  const item = assignment(line)
  return !line.validationErrors.length && Boolean(item.contractId && item.warehouseId && item.estimatePositionId && item.metricId)
}
function warehousesFor(contractId: string | null) {
  return warehouses.value.filter(item => item.contractId === contractId).map(item => ({ label: item.title, value: item.id }))
}
function zonesFor(warehouseId: string | null) {
  return zones.value.filter(item => item.warehouseId === warehouseId).map(item => ({ label: `${item.code} — ${item.title}`, value: item.id }))
}
function positionsFor(contractId: string | null) {
  return (contractId ? positions.value[contractId] ?? [] : []).map(item => ({ label: `${item.externalCode} — ${item.name}`, value: String(item.id) }))
}
async function ensurePositions(contractId: string | null): Promise<void> {
  if (!contractId || positions.value[contractId] || estimateErrors.value[contractId]) return
  try {
    const estimate = await getContractEstimate(client, contractId)
    positions.value[contractId] = (await getEstimatePositions(client, estimate.currentVersionId)).filter(position => position.type === 'material')
  } catch (cause) {
    estimateErrors.value[contractId] = cause instanceof Error ? cause.message : 'Не удалось загрузить смету договора.'
  }
}
function changeContract(line: UpdPreviewLine, value: unknown): void {
  const item = assignment(line)
  item.contractId = value ? String(value) : null
  item.warehouseId = null
  item.zoneId = null
  item.estimatePositionId = null
  assignments.value[line.sourceLineNumber] = item
  void ensurePositions(item.contractId)
}
function changeWarehouse(line: UpdPreviewLine, value: unknown): void {
  const item = assignment(line)
  item.warehouseId = value ? String(value) : null
  item.zoneId = null
  assignments.value[line.sourceLineNumber] = item
}
function setField(line: UpdPreviewLine, field: 'zoneId' | 'estimatePositionId' | 'metricId', value: unknown): void {
  const item = assignment(line)
  item[field] = value ? String(value) : null
  assignments.value[line.sourceLineNumber] = item
}
function openZoneDialog(target: { type: 'line'; number: string } | { type: 'bulk' }, warehouseId: string | null): void {
  if (!warehouseId) { error.value = 'Сначала выберите склад для зоны.'; return }
  if (target.type === 'bulk') bulkZoneMenuOpen.value = false
  else zoneMenuOpen.value[target.number] = false
  zoneTarget.value = target
  zoneCode.value = ''
  zoneTitle.value = ''
  zoneError.value = ''
  void nextTick(() => { zoneDialogOpen.value = true })
}
async function createZone(): Promise<void> {
  const target = zoneTarget.value
  const warehouseId = target?.type === 'bulk'
    ? bulk.value.warehouseId
    : target?.type === 'line'
      ? assignments.value[target.number]?.warehouseId
      : null
  if (!warehouseId || !zoneCode.value.trim() || !zoneTitle.value.trim()) {
    zoneError.value = 'Укажите код и название зоны.'
    return
  }
  zoneSaving.value = true
  zoneError.value = ''
  try {
    const zone = await createWarehouseZone(client, { warehouseId, code: zoneCode.value.trim(), title: zoneTitle.value.trim() })
    zones.value = [...zones.value, zone]
    if (target.type === 'bulk') bulk.value.zoneId = zone.id
    else {
      const line = lines.value.find(item => item.sourceLineNumber === target.number)
      if (line) setField(line, 'zoneId', zone.id)
    }
    zoneDialogOpen.value = false
  } catch (cause) {
    zoneError.value = cause instanceof Error ? cause.message : 'Не удалось создать зону склада.'
  } finally {
    zoneSaving.value = false
  }
}
function selectAll(value: boolean): void {
  const visible = visibleLines.value.map(line => line.sourceLineNumber)
  selected.value = value ? [...new Set([...selected.value, ...visible])] : selected.value.filter(number => !visible.includes(number))
}
function applyBulk(): void {
  for (const number of selected.value) {
    const line = lines.value.find(item => item.sourceLineNumber === number)
    if (!line) continue
    const item = assignment(line)
    if (bulk.value.contractId && item.contractId !== bulk.value.contractId) {
      item.contractId = bulk.value.contractId
      item.warehouseId = null
      item.zoneId = null
      item.estimatePositionId = null
    }
    if (bulk.value.estimatePositionId) item.estimatePositionId = bulk.value.estimatePositionId
    if (bulk.value.warehouseId) {
      if (item.warehouseId !== bulk.value.warehouseId) item.zoneId = null
      item.warehouseId = bulk.value.warehouseId
    }
    if (bulk.value.zoneId) item.zoneId = bulk.value.zoneId
    assignments.value[number] = item
  }
  selected.value = []
}
async function chooseFile(event: Event): Promise<void> {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file) return
  if (!/\.(xml|zip)$/i.test(file.name)) { error.value = 'Выберите XML или ZIP файл ЭДО.'; return }
  busy.value = true
  error.value = ''
  try {
    const uploaded = await uploadStoredFile(client, file)
    const created = await createUpdDraft(client, uploaded.id)
    draft.value = created
    fileName.value = uploaded.originalName
    assignments.value = Object.fromEntries(created.preview.lines.map(line => [line.sourceLineNumber, blankAssignment(line.metricId)]))
    step.value = 'distribution'
    await router.replace({ query: { draft: created.id } })
  } catch (cause) { error.value = cause instanceof Error ? cause.message : 'Не удалось разобрать файл ЭДО.' }
  finally { busy.value = false }
}
async function save(): Promise<boolean> {
  if (!draft.value) return false
  busy.value = true
  error.value = ''
  try {
    draft.value = await saveUpdDraft(client, draft.value.id, assignments.value)
    return true
  } catch (cause) { error.value = cause instanceof Error ? cause.message : 'Не удалось сохранить черновик.'; return false }
  finally { busy.value = false }
}
async function review(): Promise<void> {
  if (incompleteCount.value) { error.value = `Заполните обязательные поля у ${incompleteCount.value} позиций.`; filter.value = 'incomplete'; return }
  if (await save()) step.value = 'review'
}
async function post(): Promise<void> {
  if (!draft.value) return
  busy.value = true
  error.value = ''
  try {
    draft.value = await postUpdDraft(client, draft.value.id)
    step.value = 'posted'
  } catch (cause) {
    error.value = cause instanceof Error ? cause.message : 'Не удалось провести импорт.'
    positions.value = {}
    estimateErrors.value = {}
    await Promise.all([...new Set(Object.values(assignments.value).map(item => item.contractId).filter((item): item is string => Boolean(item)))].map(ensurePositions))
  }
  finally { busy.value = false }
}
function newImport(): void {
  draft.value = null
  assignments.value = {}
  selected.value = []
  step.value = 'upload'
  fileName.value = ''
  error.value = ''
  void router.replace({ query: {} })
}
onMounted(async () => {
  try {
    const [warehouseItems, zoneItems, unitItems] = await Promise.all([loadWarehouses(client), loadWarehouseZones(client), loadMeasurementUnits(client)])
    warehouses.value = warehouseItems
    zones.value = zoneItems
    units.value = unitItems
    for (let page = 1; ; page++) {
      const items = await loadContracts(client, page)
      contracts.value.push(...items)
      if (items.length < 30) break
    }
    const id = route.query.draft
    if (typeof id === 'string') {
      const loaded = await loadUpdDraft(client, id)
      draft.value = loaded
      assignments.value = Object.fromEntries(loaded.preview.lines.map(line => [line.sourceLineNumber, loaded.assignments[line.sourceLineNumber] ?? blankAssignment(line.metricId)]))
      step.value = loaded.documentIds.length ? 'posted' : 'distribution'
      await Promise.all([...new Set(Object.values(assignments.value).map(item => item.contractId).filter((item): item is string => Boolean(item)))].map(ensurePositions))
    }
  } catch (cause) { error.value = cause instanceof Error ? cause.message : 'Не удалось загрузить данные приёмки.' }
  finally { loading.value = false }
})
</script>

<template>
  <main class="upd-page">
    <nav class="upd-page__crumbs"><RouterLink :to="{ name: 'warehouse-documents' }">Документы</RouterLink><span>›</span><span>Импорт ЭДО</span></nav>
    <header class="upd-page__header"><div><h1>{{ step === 'upload' ? 'Импорт материалов из ЭДО' : step === 'distribution' ? 'Распределение товаров' : step === 'review' ? 'Проверка распределения' : 'Импорт проведён' }}</h1><p>{{ step === 'upload' ? 'Загрузите накладную: сначала разберём файл, затем распределим товары.' : 'Для каждой позиции укажите договор, строку сметы и склад. Зона склада выбирается при необходимости.' }}</p></div><UButton v-if="step === 'distribution'" color="neutral" variant="outline" :loading="busy" @click="save">Сохранить черновик</UButton></header>
    <div v-if="loading" class="upd-page__loading"><USkeleton class="h-32 w-full" /><USkeleton class="h-80 w-full" /></div>
    <template v-else>
      <div class="upd-page__steps"><span :class="{ active: step === 'upload' }">1&nbsp; Проверка файла</span><span :class="{ active: step === 'distribution' }">2&nbsp; Распределение</span><span :class="{ active: step === 'review' || step === 'posted' }">3&nbsp; Проведение</span></div>
      <UAlert v-if="error" color="error" icon="i-lucide-circle-alert" :description="error" class="upd-page__alert" />
      <section v-if="step === 'upload'" class="upd-page__upload"><UIcon name="i-lucide-file-up" class="upd-page__upload-icon" /><h2>Загрузите файл ЭДО</h2><p>Поддерживаются XML и ZIP с одним УПД. Договор и склад выберите после разбора файла.</p><UButton :loading="busy" @click="fileInput?.click()">Выбрать файл</UButton><input ref="fileInput" type="file" accept=".xml,.zip,application/xml,application/zip" hidden @change="chooseFile" /><div class="upd-page__manual">Нет файла ЭДО? <RouterLink :to="{ name: 'warehouse-document-manual' }">Создать приход вручную</RouterLink></div></section>
      <template v-if="draft && step === 'distribution'">
        <div class="upd-page__summary"><div><strong>УПД № {{ draft.preview.number }} от {{ draft.preview.date }}</strong><small>{{ fileName || 'Файл ЭДО' }} · {{ lines.length }} товарных строк</small></div><span v-if="incompleteCount" class="upd-page__badge">{{ incompleteCount }} строк требуют привязки</span><span v-else class="upd-page__ready">Все строки готовы</span></div>
        <section class="upd-page__bulk"><div class="upd-page__section-head"><h2>Массово назначить выбранным</h2><span>Выбрано: {{ selectedCount }} строк</span></div><div class="upd-page__bulk-fields"><USelectMenu :model-value="bulk.contractId" :items="contractOptions" value-key="value" placeholder="Договор" class="w-full min-w-0" :search-input="{ placeholder: 'Поиск договора' }" @update:model-value="value => { bulk.contractId = value ? String(value) : null; bulk.warehouseId = null; bulk.zoneId = null; bulk.estimatePositionId = null; void ensurePositions(bulk.contractId) }" /><USelectMenu :model-value="bulk.estimatePositionId" :items="positionsFor(bulk.contractId)" value-key="value" placeholder="Строка сметы" class="w-full min-w-0" :disabled="!bulk.contractId" :search-input="{ placeholder: 'Код или название' }" :ui="{ content: 'min-w-[350px]' }" @update:model-value="value => bulk.estimatePositionId = value ? String(value) : null" /><USelectMenu :model-value="bulk.warehouseId" :items="warehousesFor(bulk.contractId)" value-key="value" placeholder="Склад" class="w-full min-w-0" :disabled="!bulk.contractId" @update:model-value="value => { bulk.warehouseId = value ? String(value) : null; bulk.zoneId = null }" /><USelectMenu :model-value="bulk.zoneId" :items="zonesFor(bulk.warehouseId)" value-key="value" placeholder="Зона" class="w-full min-w-0" :disabled="!bulk.warehouseId" :ui="{ content: 'min-w-[220px]' }" :open="bulkZoneMenuOpen" @update:open="value => bulkZoneMenuOpen = value" @update:model-value="value => bulk.zoneId = value ? String(value) : null"><template #content-bottom><button type="button" class="reference-add" @click.stop.prevent="openZoneDialog({ type: 'bulk' }, bulk.warehouseId)">Добавить +</button></template></USelectMenu><UButton color="neutral" variant="outline" :disabled="!selectedCount" @click="applyBulk">Применить к выбранным</UButton></div><p>Применяются только заполненные поля. Строки сметы берутся из последней версии выбранного договора.</p></section>
        <section class="upd-page__table-card"><div class="upd-page__section-head"><h2>Позиции УПД</h2><div class="upd-page__filters"><button :class="{ active: filter === 'all' }" @click="filter = 'all'">Все {{ lines.length }}</button><span>·</span><button :class="{ active: filter === 'incomplete' }" @click="filter = 'incomplete'">Без привязки {{ incompleteCount }}</button><span>·</span><button :class="{ active: filter === 'errors' }" @click="filter = 'errors'">Ошибок {{ errorCount }}</button></div></div><div class="upd-page__table-scroll"><table><thead><tr><th><UCheckbox :model-value="allSelected" aria-label="Выбрать видимые строки" @update:model-value="value => selectAll(value === true)" /></th><th>№</th><th>Товар / количество</th><th>Договор</th><th>Строка сметы</th><th>Склад</th><th>Зона</th><th>Проверка</th></tr></thead><tbody><tr v-for="line in visibleLines" :key="line.sourceLineNumber"><td><UCheckbox :model-value="selected.includes(line.sourceLineNumber)" :aria-label="`Выбрать строку ${line.sourceLineNumber}`" @update:model-value="value => selected = value === true ? [...selected, line.sourceLineNumber] : selected.filter(number => number !== line.sourceLineNumber)" /></td><td>{{ line.sourceLineNumber }}</td><td><strong>{{ line.title }}</strong><small>{{ line.quantity }} {{ line.sourceUnit }} · из файла</small><USelectMenu v-if="!assignment(line).metricId" :model-value="assignment(line).metricId" :items="unitOptions" value-key="value" placeholder="Единица измерения" class="w-full min-w-0" @update:model-value="value => setField(line, 'metricId', value)" /></td><td><USelectMenu :model-value="assignment(line).contractId" :items="contractOptions" value-key="value" placeholder="Выбрать" class="w-full min-w-0" :search-input="{ placeholder: 'Поиск договора' }" @update:model-value="value => changeContract(line, value)" /></td><td><USelectMenu :model-value="assignment(line).estimatePositionId" :items="positionsFor(assignment(line).contractId)" value-key="value" placeholder="Выбрать" class="w-full min-w-0" :disabled="!assignment(line).contractId" :search-input="{ placeholder: 'Код или название' }" :ui="{ content: 'min-w-[350px]' }" @update:model-value="value => setField(line, 'estimatePositionId', value)" /><small v-if="assignment(line).contractId && estimateErrors[assignment(line).contractId!]" class="upd-page__field-error">{{ estimateErrors[assignment(line).contractId!] }}</small></td><td><USelectMenu :model-value="assignment(line).warehouseId" :items="warehousesFor(assignment(line).contractId)" value-key="value" placeholder="Выбрать" class="w-full min-w-0" :disabled="!assignment(line).contractId" @update:model-value="value => changeWarehouse(line, value)" /></td><td><USelectMenu :model-value="assignment(line).zoneId" :items="zonesFor(assignment(line).warehouseId)" value-key="value" placeholder="Выбрать" class="w-full min-w-0" :disabled="!assignment(line).warehouseId" :ui="{ content: 'min-w-[220px]' }" :open="zoneMenuOpen[line.sourceLineNumber] ?? false" @update:open="value => zoneMenuOpen[line.sourceLineNumber] = value" @update:model-value="value => setField(line, 'zoneId', value)"><template #content-bottom><button type="button" class="reference-add" @click.stop.prevent="openZoneDialog({ type: 'line', number: line.sourceLineNumber }, assignment(line).warehouseId)">Добавить +</button></template></USelectMenu></td><td><span :class="complete(line) ? 'upd-page__ready' : 'upd-page__pending'">{{ complete(line) ? 'Готово' : 'Назначить' }}</span><small v-for="issue in line.validationErrors" :key="issue" class="upd-page__field-error">{{ issue }}</small></td></tr></tbody></table></div><p class="upd-page__table-note">Показано {{ visibleLines.length }} из {{ lines.length }} строк</p></section>
        <footer class="upd-page__footer"><span>Черновик можно сохранить без полной привязки. Для проведения нужна строка сметы у каждой позиции.</span><UButton :disabled="busy || Boolean(incompleteCount)" @click="review">Проверить распределение</UButton></footer>
      </template>
      <template v-if="draft && step === 'review'"><section class="upd-page__review"><h2>Проверьте распределение</h2><p>УПД № {{ draft.preview.number }} от {{ draft.preview.date }} · {{ lines.length }} позиций. Все позиции привязаны к строкам последних версий смет договоров.</p><div v-for="group in groups" :key="`${group.contract}:${group.warehouse}`" class="upd-page__review-row"><div><strong>{{ group.contract }}</strong><span>{{ group.warehouse }}</span></div><strong>{{ group.count }} поз.</strong></div><UAlert color="info" icon="i-lucide-info" description="После проведения остатки поступят на выбранные склады. Если какой-то договор или строка сметы изменились, API попросит исправить распределение." /></section><footer class="upd-page__footer"><UButton color="neutral" variant="outline" @click="step = 'distribution'">Вернуться к позициям</UButton><UButton :loading="busy" @click="post">Провести приход</UButton></footer></template>
      <section v-if="draft && step === 'posted'" class="upd-page__review"><UIcon name="i-lucide-circle-check" class="upd-page__success-icon" /><h2>Приход проведён</h2><p>Создано приходных документов: {{ draft.documentIds.length }}. Остатки распределены по выбранным складам.</p><div class="upd-page__done-actions"><UButton :to="{ name: 'warehouse-documents' }">К документам</UButton><UButton color="neutral" variant="outline" @click="newImport">Загрузить ещё файл</UButton></div></section>
    </template>
    <UDrawer v-model:open="zoneDialogOpen" direction="right" title="Новая зона склада" description="Укажите код и название зоны" :ui="{ overlay: 'z-[100]', content: 'cortex-grid-drawer z-[101]' }">
      <template #body>
        <form class="zone-form" @submit.prevent="createZone">
          <label>Название<input v-model="zoneTitle" maxlength="255" required /></label>
          <label>Код<input v-model="zoneCode" maxlength="100" required /></label>
          <p v-if="zoneError" class="upd-page__field-error" role="alert">{{ zoneError }}</p>
          <div class="zone-form__actions"><UButton type="button" color="neutral" variant="outline" :disabled="zoneSaving" @click="zoneDialogOpen = false">Отмена</UButton><UButton type="submit" :loading="zoneSaving">Добавить</UButton></div>
        </form>
      </template>
    </UDrawer>
  </main>
</template>

<style scoped lang="scss">
.upd-page { max-width: 1500px; margin: 0 auto; padding: 24px 28px 32px; color: #203a31; font-family: 'IBM Plex Sans', sans-serif; }
.upd-page__crumbs { display: flex; gap: 12px; margin-bottom: 26px; color: #71877b; font-size: 13px; }
.upd-page__crumbs a { color: inherit; text-decoration: none; }
.upd-page__header { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; margin-bottom: 16px; }
.upd-page h1 { margin: 0 0 12px; font-size: 30px; line-height: 1.2; font-weight: 600; }
.upd-page__header p, .upd-page__bulk p, .upd-page__review p { margin: 0; color: #72877c; font-size: 14px; }
.upd-page__steps { display: flex; gap: 14px; margin: 20px 0; }
.upd-page__steps span { min-width: 200px; padding: 10px 14px; border: 1px solid #dce6df; border-radius: 6px; background: #fff; color: #71877b; font-size: 13px; }
.upd-page__steps .active { border-color: #cfe4d8; background: #e8f2ec; color: #1d6a4c; }
.upd-page__alert { margin: 14px 0; }
.upd-page__loading { display: grid; gap: 20px; }
.upd-page__upload, .upd-page__summary, .upd-page__bulk, .upd-page__table-card, .upd-page__footer, .upd-page__review { border: 1px solid #dce6df; border-radius: 8px; background: white; }
.upd-page__upload { display: flex; flex-direction: column; align-items: center; gap: 14px; padding: 70px 20px; text-align: center; }
.upd-page__upload h2, .upd-page__review h2 { margin: 0; font-size: 22px; font-weight: 600; }
.upd-page__upload p { max-width: 500px; margin: 0; color: #72877c; }
.upd-page__upload-icon { width: 40px; height: 40px; color: #267254; }
.upd-page__manual { margin-top: 12px; color: #72877c; font-size: 13px; }
.upd-page__manual a { color: #176748; }
.upd-page__summary { display: flex; justify-content: space-between; align-items: center; padding: 16px 22px; margin-bottom: 18px; }
.upd-page__summary div { display: grid; gap: 5px; }
.upd-page__summary strong { font-size: 16px; }
.upd-page__summary small, .upd-page td small { color: #789084; font-size: 12px; }
.upd-page__badge { padding: 10px 14px; border-radius: 5px; background: #fff3d9; color: #8c5b14; font-size: 13px; }
.upd-page__ready { color: #216d4d; font-size: 13px; }
.upd-page__pending { color: #956112; font-size: 13px; }
.upd-page__bulk { padding: 18px 22px 12px; margin-bottom: 18px; }
.upd-page__section-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 14px; }
.upd-page__section-head h2 { margin: 0; font-size: 18px; font-weight: 600; }
.upd-page__section-head span { color: #789084; font-size: 12px; }
.upd-page__bulk-fields { display: grid; grid-template-columns: 1.1fr 1.35fr 1fr .9fr auto; gap: 10px; align-items: center; }
.upd-page__bulk p { margin-top: 7px; font-size: 12px; }
.upd-page__table-card { overflow: hidden; }
.upd-page__table-card > .upd-page__section-head { padding: 18px 22px 0; }
.upd-page__filters { display: flex; align-items: center; gap: 12px; }
.upd-page__filters button { padding: 0; border: 0; background: none; color: #176748; cursor: pointer; font-size: 12px; }
.upd-page__filters button.active { font-weight: 700; }
.upd-page__table-scroll { overflow-x: auto; padding: 0 22px; }
.upd-page table { width: 100%; min-width: 1180px; border-collapse: collapse; table-layout: fixed; }
.upd-page th { padding: 11px 9px; background: #e8f2ec; color: #688073; text-align: left; font-size: 12px; font-weight: 500; }
.upd-page th:nth-child(1) { width: 42px; }.upd-page th:nth-child(2) { width: 40px; }.upd-page th:nth-child(3) { width: 24%; }.upd-page th:nth-child(4) { width: 14%; }.upd-page th:nth-child(5) { width: 20%; }.upd-page th:nth-child(6) { width: 13%; }.upd-page th:nth-child(7) { width: 10%; }.upd-page th:nth-child(8) { width: 9%; }
.upd-page td { padding: 10px 8px; border-bottom: 1px solid #e7eee9; vertical-align: middle; font-size: 13px; }
.upd-page tbody tr:nth-child(odd) { background: #f8faf9; }
.upd-page td strong, .upd-page td small { display: block; }
.upd-page td strong { font-weight: 500; }
.zone-form { display: grid; gap: 16px; }.zone-form label { display: grid; gap: 6px; font-size: 13px; }.zone-form input { min-height: 38px; padding: 8px 11px; border: 1px solid #d8dfdb; border-radius: 5px; }.zone-form__actions { display: flex; justify-content: flex-end; gap: 8px; }
.reference-add { display: block; width: 100%; padding: 10px 12px; border: 0; border-top: 1px solid #dce3df; background: white; color: #286b55; text-align: left; cursor: pointer; }
.upd-page__field-error { display: block; color: #b33429 !important; }
.upd-page__table-note { margin: 0; padding: 16px 22px; color: #789084; font-size: 12px; }
.upd-page__footer { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 22px; margin-top: 18px; color: #72877c; font-size: 12px; }
.upd-page__review { display: grid; gap: 18px; padding: 24px; }
.upd-page__review-row { display: flex; justify-content: space-between; padding: 14px 16px; border: 1px solid #e2ebe5; border-radius: 6px; }
.upd-page__review-row div { display: grid; gap: 4px; }.upd-page__review-row span { color: #72877c; }
.upd-page__success-icon { width: 40px; height: 40px; color: #267254; }.upd-page__done-actions { display: flex; gap: 10px; }
@media (max-width: 900px) { .upd-page__bulk-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); }.upd-page__header, .upd-page__footer { flex-direction: column; align-items: stretch; } }
@media (max-width: 600px) { .upd-page { padding: 16px; }.upd-page__steps { gap: 5px; }.upd-page__steps span { min-width: 0; flex: 1; font-size: 11px; }.upd-page__bulk-fields { grid-template-columns: 1fr; }.upd-page__section-head { flex-direction: column; align-items: flex-start; } }
</style>
