<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useSessionStore } from '@/app/model/useSessionStore'
import { useApiClient } from '@/shared/api'
import AlertModal from '@/shared/ui/AlertModal.vue'
import StoredFileUpload from '@/shared/ui/StoredFileUpload.vue'
import { attachContractDocument, changeContractStatus, deleteContract, detachContractDocument, downloadContractDocument, loadContract, loadContractDocuments, loadContractOverview, loadAllContractWorks, loadCustomerProfile, saveCustomerProfile, updateContract, type ContractDocumentResource, type ContractOverviewResource, type ContractPayload, type ContractResource, type CustomerProfileResource, type FileResource, type WorkResource } from '../api'

type Tab = 'overview' | 'works' | 'documents' | 'customer'
type Action = 'status' | 'delete' | 'detach' | 'discard' | null
const route = useRoute()
const router = useRouter()
const client = useApiClient()
const session = useSessionStore()
const id = computed(() => String(route.params.id))
const contract = ref<ContractResource | null>(null)
const overview = ref<ContractOverviewResource | null>(null)
const works = ref<WorkResource[]>([])
const documents = ref<ContractDocumentResource[]>([])
const profile = ref<CustomerProfileResource | null>(null)
const profileForm = ref<CustomerProfileResource | null>(null)
const profileErrors = ref<string[]>([])
const contractForm = ref<ContractPayload | null>(null)
const tab = ref<Tab>('overview')
const loading = ref(false)
const tabLoading = ref(false)
const saving = ref(false)
const error = ref('')
const tabError = ref('')
const notice = ref('')
const editor = ref<'contract' | 'customer' | 'file' | null>(null)
const action = ref<Action>(null)
const targetDocument = ref<ContractDocumentResource | null>(null)
const uploadedFile = ref<FileResource | null>(null)
const uploadKey = ref(0)
const category = ref<ContractDocumentResource['category']>('other')
const categoryItems = [
    { label: 'Договор', value: 'contract' }, { label: 'Смета', value: 'estimate' },
    { label: 'Акт', value: 'act' }, { label: 'Счёт', value: 'invoice' }, { label: 'Другое', value: 'other' },
]
const categoryNames: Record<ContractDocumentResource['category'], string> = { contract: 'Договор', estimate: 'Смета', act: 'Акт', invoice: 'Счёт', other: 'Другое' }

const isCompleted = computed(() => contract.value?.status === 'completed')
const dirty = computed(() => editor.value === 'customer' && profileForm.value && profile.value
    ? JSON.stringify(profileForm.value) !== JSON.stringify(profile.value)
    : editor.value === 'contract' && contractForm.value && contract.value
        ? contractForm.value.number !== contract.value.number || contractForm.value.address !== contract.value.address || contractForm.value.description !== contract.value.description
        : false)

function can(permission: string): boolean {
    return Boolean(session.user?.permissions.includes('*') || session.user?.permissions.includes(permission))
}
function message(cause: unknown): string { return cause instanceof Error ? cause.message : 'Запрос не выполнен.' }
function date(value: string): string { return new Date(value).toLocaleDateString('ru-RU') }
function size(value: number): string { return value < 1024 * 1024 ? `${Math.ceil(value / 1024)} КБ` : `${(value / 1024 / 1024).toFixed(1)} МБ` }

async function load(): Promise<void> {
    loading.value = true
    error.value = ''
    try {
        contract.value = await loadContract(client, id.value)
        await loadOverview()
        await loadTab()
    } catch (cause) { error.value = message(cause) }
    finally { loading.value = false }
}
async function loadOverview(): Promise<void> {
    overview.value = await loadContractOverview(client, id.value)
}
async function loadTab(): Promise<void> {
    tabLoading.value = true
    tabError.value = ''
    try {
        if (tab.value === 'documents') documents.value = await loadContractDocuments(client, id.value)
        if (tab.value === 'works') works.value = overview.value?.estimateVersionId && can('work.view') ? await loadAllContractWorks(client, overview.value.estimateVersionId) : []
        if (tab.value === 'customer' && contract.value) profile.value = await loadCustomerProfile(client, contract.value.customerId)
    } catch (cause) { tabError.value = message(cause) }
    finally { tabLoading.value = false }
}
watch(tab, () => void loadTab())
watch(id, () => void load())
onMounted(() => void load())

function openContract(): void {
    if (!contract.value) return
    contractForm.value = { number: contract.value.number, address: contract.value.address, description: contract.value.description, customerId: contract.value.customerId, responsibleId: contract.value.responsibleId, latitude: contract.value.latitude, longitude: contract.value.longitude }
    editor.value = 'contract'
}
async function openCustomer(): Promise<void> {
    if (!contract.value) return
    saving.value = true
    try { profile.value = await loadCustomerProfile(client, contract.value.customerId); profileForm.value = { ...profile.value }; profileErrors.value = []; tabError.value = ''; editor.value = 'customer' }
    catch (cause) { tabError.value = message(cause) }
    finally { saving.value = false }
}
function closeEditor(): void {
    if (dirty.value) { action.value = 'discard'; return }
    editor.value = null
}
async function saveContract(): Promise<void> {
    if (!contractForm.value) return
    if (!contractForm.value.number.trim() || !contractForm.value.address.trim()) { tabError.value = 'Укажите номер и адрес договора.'; return }
    saving.value = true
    try { contract.value = await updateContract(client, id.value, contractForm.value); editor.value = null; notice.value = 'Договор сохранён.'; await loadOverview() }
    catch (cause) { tabError.value = message(cause) }
    finally { saving.value = false }
}
async function saveCustomer(): Promise<void> {
    if (!profileForm.value || !contract.value) return
    const fields = profileForm.value
    profileErrors.value = []
    if (!fields.title.trim()) profileErrors.value.push('Укажите название заказчика.')
    for (const [label, value, limit] of [
        ['Название', fields.title, 255], ['ИНН', fields.inn, 1000], ['КПП', fields.kpp, 20],
        ['ОГРН', fields.ogrn, 1000], ['Юридический адрес', fields.legalAddress, 1000],
        ['Контактное лицо', fields.contactName, 255], ['Телефон', fields.phone, 32],
        ['Электронная почта', fields.email, 254],
    ] as const) {
        if (value && value.length > limit) profileErrors.value.push(`${label}: не более ${limit} символов.`)
    }
    if (fields.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(fields.email)) profileErrors.value.push('Укажите корректную электронную почту.')
    if (profileErrors.value.length) return
    saving.value = true
    try { profile.value = await saveCustomerProfile(client, contract.value.customerId, profileForm.value); contract.value = await loadContract(client, id.value); editor.value = null; notice.value = 'Карточка заказчика сохранена.' }
    catch (cause) { tabError.value = message(cause) }
    finally { saving.value = false }
}
async function attach(): Promise<void> {
    if (!uploadedFile.value) { tabError.value = 'Выберите файл.'; return }
    saving.value = true
    try { await attachContractDocument(client, id.value, uploadedFile.value.id, category.value); editor.value = null; uploadedFile.value = null; notice.value = 'Файл добавлен.'; await Promise.all([loadOverview(), loadTab()]) }
    catch (cause) { tabError.value = message(cause) }
    finally { saving.value = false }
}
async function download(file: ContractDocumentResource): Promise<void> {
    try { await downloadContractDocument(file.fileId, file.fileName) }
    catch (cause) { tabError.value = message(cause) }
}
async function confirm(): Promise<void> {
    if (action.value === 'discard') { editor.value = null; action.value = null; tabError.value = ''; return }
    saving.value = true
    try {
        if (action.value === 'status' && contract.value) { contract.value = await changeContractStatus(client, id.value, contract.value.status === 'completed' ? 'active' : 'completed'); notice.value = contract.value.status === 'completed' ? 'Проект завершён.' : 'Проект возвращён в работу.' }
        if (action.value === 'delete') { await deleteContract(client, id.value); await router.replace({ name: 'projects' }); return }
        if (action.value === 'detach' && targetDocument.value) { await detachContractDocument(client, id.value, targetDocument.value.id); notice.value = 'Файл откреплён.'; await Promise.all([loadOverview(), loadTab()]) }
        action.value = null
    } catch (cause) { tabError.value = message(cause) }
    finally { saving.value = false }
}
</script>

<template>
    <section class="project-detail">
        <UButton color="neutral" variant="ghost" icon="i-lucide-arrow-left" @click="router.push({ name: 'projects' })">Проекты</UButton>
        <div v-if="loading && !contract" class="project-detail__card">Загружаем проект…</div>
        <div v-else-if="error || !contract" class="project-detail__card" role="alert">{{ error || 'Проект не найден.' }} <UButton @click="load">Повторить</UButton></div>
        <template v-else>
            <header class="project-detail__header"><div><h1>Договор № {{ contract.number }}</h1><p>{{ contract.address }}</p></div><div class="project-detail__header-actions"><span class="project-detail__badge">{{ isCompleted ? 'Завершён' : 'В работе' }}</span><UButton v-if="can('project.update') && !isCompleted" color="neutral" variant="outline" icon="i-lucide-pencil" @click="openContract">Редактировать</UButton><UButton v-if="can('project.update')" color="neutral" variant="outline" @click="action = 'status'">{{ isCompleted ? 'Вернуть в работу' : 'Завершить' }}</UButton><UButton v-if="can('project.delete') && !isCompleted" color="error" variant="ghost" icon="i-lucide-trash-2" aria-label="Удалить проект" @click="action = 'delete'" /></div></header>
            <p v-if="notice" class="project-detail__notice" role="status">{{ notice }}</p>
            <nav class="project-detail__tabs" aria-label="Разделы проекта"><button v-for="item in [{ id: 'overview', label: 'Обзор' }, { id: 'works', label: 'Плановые работы' }, { id: 'documents', label: 'Документы' }, { id: 'customer', label: 'Заказчик' }] as const" :key="item.id" :class="{ active: tab === item.id }" @click="tab = item.id">{{ item.label }}</button></nav>
            <p v-if="tabError" class="project-detail__error" role="alert">{{ tabError }} <UButton color="neutral" variant="outline" @click="loadTab">Повторить</UButton></p>
            <div v-if="tabLoading" class="project-detail__card">Загружаем данные…</div>
            <template v-else-if="tab === 'overview'"><div class="project-detail__stats"><div><span>Версия сметы</span><strong>{{ overview?.estimateVersionNumber ?? '—' }}</strong></div><div><span>Позиций</span><strong>{{ overview?.positionCount ?? 0 }}</strong></div><div><span>Плановых работ</span><strong>{{ overview?.plannedWorkCount ?? 0 }}</strong></div><div><span>Документов</span><strong>{{ overview?.documentCount ?? 0 }}</strong></div></div><div class="project-detail__grid"><div class="project-detail__card"><h2>Данные проекта</h2><p><b>Заказчик:</b> {{ contract.customerTitle }}</p><p><b>Ответственный:</b> {{ contract.responsibleName }}</p><p><b>Адрес:</b> {{ contract.address }}</p><p><b>Склады:</b> {{ overview?.warehouseCount ?? 0 }}</p></div><div class="project-detail__card"><h2>Последние документы</h2><p v-if="!overview?.recentDocuments.length">Документов пока нет.</p><p v-for="file in overview?.recentDocuments" :key="file.id">{{ file.fileName }} · {{ date(file.createdAt) }}</p><UButton color="neutral" variant="link" @click="tab = 'documents'">Все документы</UButton></div></div></template>
            <div v-else-if="tab === 'works'" class="project-detail__card"><h2>Плановые работы</h2><p v-if="!can('work.view')">Нет доступа к работам.</p><p v-else-if="!overview?.estimateVersionId">Смета ещё не добавлена.</p><p v-else-if="!works.length">Работы не найдены.</p><div v-else class="project-detail__table"><table><thead><tr><th>Позиция</th><th>Работа</th><th>Количество</th><th>Статус</th></tr></thead><tbody><tr v-for="work in works" :key="work.id"><td>{{ work.positionNumber }}</td><td>{{ work.title }}</td><td>{{ work.plannedQuantity }} {{ work.metricTitle }}</td><td>{{ work.status === 'planned' ? 'Запланирована' : work.status }}</td></tr></tbody></table></div></div>
            <div v-else-if="tab === 'documents'" class="project-detail__card"><div class="project-detail__section-heading"><h2>Документы проекта</h2><UButton v-if="can('project.update') && can('file.upload') && !isCompleted" icon="i-lucide-plus" @click="uploadedFile = null; uploadKey++; category = 'other'; editor = 'file'">Добавить документ</UButton></div><p v-if="!documents.length">Документы пока не добавлены.</p><div v-else class="project-detail__table"><table><thead><tr><th>Название</th><th>Тип</th><th>Добавлен</th><th>Загрузил</th><th>Размер</th><th></th></tr></thead><tbody><tr v-for="file in documents" :key="file.id"><td>{{ file.fileName }}</td><td>{{ categoryNames[file.category] }}</td><td>{{ date(file.createdAt) }}</td><td>{{ file.attachedByName }}</td><td>{{ size(file.size) }}</td><td class="project-detail__file-actions"><UButton v-if="can('file.view')" color="neutral" variant="ghost" icon="i-lucide-download" aria-label="Скачать файл" @click="download(file)" /><UButton v-if="can('project.update') && !isCompleted" color="error" variant="ghost" icon="i-lucide-trash-2" aria-label="Открепить файл" @click="targetDocument = file; action = 'detach'" /></td></tr></tbody></table></div></div>
            <div v-else class="project-detail__card"><div class="project-detail__section-heading"><h2>Информация о заказчике</h2><UButton v-if="can('project.update') && !isCompleted" color="neutral" variant="outline" :loading="saving" @click="openCustomer">Редактировать</UButton></div><template v-if="profile"><h3>{{ profile.title }}</h3><div class="project-detail__grid"><div><p><b>ИНН:</b> {{ profile.inn || 'Не указан' }}</p><p><b>КПП:</b> {{ profile.kpp || 'Не указан' }}</p><p><b>ОГРН:</b> {{ profile.ogrn || 'Не указан' }}</p><p><b>Юридический адрес:</b> {{ profile.legalAddress || 'Не указан' }}</p></div><div><p><b>Контактное лицо:</b> {{ profile.contactName || 'Не указано' }}</p><p><b>Телефон:</b> {{ profile.phone || 'Не указан' }}</p><p><b>Почта:</b> {{ profile.email || 'Не указана' }}</p></div></div></template></div>
        </template>
        <UDrawer :open="editor !== null" direction="right" :title="editor === 'contract' ? 'Редактировать договор' : editor === 'customer' ? 'Редактировать заказчика' : 'Добавить документ'" :dismissible="false" :ui="{ overlay: 'z-[100]', content: 'cortex-grid-drawer z-[101]' }"><template #body><div class="project-detail__form"><template v-if="editor === 'contract' && contractForm"><label>Номер договора <UInput v-model="contractForm.number" class="w-full" /></label><label>Адрес объекта <UInput v-model="contractForm.address" class="w-full" /></label><label>Описание <UTextarea v-model="contractForm.description" class="w-full" /></label></template><template v-else-if="editor === 'customer' && profileForm"><p>Изменения общей карточки будут видны в других проектах.</p><label>Заказчик * <UInput v-model="profileForm.title" class="w-full" /></label><label>ИНН <UInput v-model="profileForm.inn" class="w-full" /></label><label>КПП <UInput v-model="profileForm.kpp" class="w-full" /></label><label>ОГРН <UInput v-model="profileForm.ogrn" class="w-full" /></label><label>Юридический адрес <UInput v-model="profileForm.legalAddress" class="w-full" /></label><label>Контактное лицо <UInput v-model="profileForm.contactName" class="w-full" /></label><label>Телефон <UInput v-model="profileForm.phone" class="w-full" /></label><label>Электронная почта <UInput v-model="profileForm.email" type="email" class="w-full" /></label></template><template v-else-if="editor === 'file'"><StoredFileUpload :key="uploadKey" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg" @uploaded="uploadedFile = $event" @error="tabError = $event" /><label>Категория документа <USelect v-model="category" :items="categoryItems" class="w-full" /></label></template><p v-for="fieldError in profileErrors" :key="fieldError" class="project-detail__error" role="alert">{{ fieldError }}</p><p v-if="tabError" role="alert">{{ tabError }}</p></div></template><template #footer><div class="project-detail__footer"><UButton color="neutral" variant="outline" :disabled="saving" @click="closeEditor">Отмена</UButton><UButton :loading="saving" @click="editor === 'contract' ? saveContract() : editor === 'customer' ? saveCustomer() : attach()">Сохранить</UButton></div></template></UDrawer>
        <AlertModal :model-value="action !== null" :title="action === 'status' ? (isCompleted ? 'Вернуть проект в работу?' : 'Завершить проект?') : action === 'delete' ? 'Удалить проект?' : action === 'detach' ? 'Открепить файл?' : 'Закрыть без сохранения?'" :message="action === 'status' ? (isCompleted ? 'После возобновления редактирование снова станет доступным.' : 'Завершённый проект будет доступен только для просмотра.') : action === 'delete' ? 'Проект будет скрыт из реестра.' : action === 'detach' ? 'Файл будет удалён из списка документов проекта.' : 'Несохранённые изменения будут потеряны.'" icon="i-lucide-circle-alert" :busy="saving" :error="tabError" @update:model-value="action = null" @accept="confirm" />
    </section>
</template>

<style scoped lang="scss">
.project-detail { display: grid; gap: 20px; }
.project-detail__header, .project-detail__header-actions, .project-detail__section-heading, .project-detail__footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.project-detail__header h1 { margin: 0; font-size: 30px; font-weight: 600; }.project-detail__header p { margin: 5px 0 0; color: var(--cx-muted); }.project-detail__header-actions { flex-wrap: wrap; }
.project-detail__badge { padding: 6px 12px; border-radius: 20px; background: var(--cx-bg); color: var(--cx-green-ink); }
.project-detail__tabs { display: flex; gap: 24px; border-bottom: 1px solid var(--cx-border); overflow-x: auto; }.project-detail__tabs button { padding: 12px 2px; white-space: nowrap; cursor: pointer; }.project-detail__tabs .active { color: var(--cx-green-ink); border-bottom: 2px solid currentColor; }
.project-detail__stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }.project-detail__stats div, .project-detail__card { background: var(--cx-surface-raised); border: 1px solid var(--cx-border); border-radius: var(--cx-radius-lg); padding: 22px; }.project-detail__stats div { display: grid; gap: 8px; }.project-detail__stats span { color: var(--cx-muted); font-size: 13px; }.project-detail__stats strong { font-size: 28px; }.project-detail__grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }.project-detail__card h2 { margin: 0 0 16px; font-size: 18px; }.project-detail__card p { font-size: 14px; }.project-detail__notice { color: var(--cx-green-ink); }.project-detail__error { color: var(--cx-danger); }.project-detail__table { overflow-x: auto; }table { width: 100%; border-collapse: collapse; text-align: left; }th, td { border-bottom: 1px solid var(--cx-border); padding: 12px; }th { color: var(--cx-muted); font-size: 12px; }.project-detail__file-actions { white-space: nowrap; }.project-detail__form { display: grid; gap: 16px; padding: 20px; }.project-detail__form label { display: grid; gap: 6px; font-size: 13px; }.project-detail__footer { padding: 16px 20px; justify-content: flex-end; }
@media (max-width: 800px) { .project-detail__header { align-items: flex-start; flex-direction: column; }.project-detail__grid { grid-template-columns: 1fr; }.project-detail__stats { grid-template-columns: repeat(2, 1fr); } }
</style>
