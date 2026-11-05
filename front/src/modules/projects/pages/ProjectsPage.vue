<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useSessionStore } from '@/app/model/useSessionStore'
import { useApiClient } from '@/shared/api'
import AlertModal from '@/shared/ui/AlertModal.vue'
import { deleteContract, loadContracts, type ContractResource } from '../api'

const client = useApiClient()
const router = useRouter()
const session = useSessionStore()
const items = ref<ContractResource[]>([])
const query = ref('')
const page = ref(1)
const loading = ref(false)
const more = ref(false)
const error = ref('')
const notice = ref('')
const confirmOpen = ref(false)
const selected = ref<ContractResource | null>(null)
let timer: ReturnType<typeof setTimeout> | undefined
let requestId = 0

function can(permission: string): boolean {
    return Boolean(session.user?.permissions.includes('*') || session.user?.permissions.includes(permission))
}

async function load(reset = true): Promise<void> {
    const current = ++requestId
    if (reset) page.value = 1
    loading.value = true
    error.value = ''
    try {
        const result = await loadContracts(client, page.value, query.value.trim())
        if (current !== requestId) return
        items.value = reset ? result : [...items.value, ...result]
        more.value = result.length === 30
    } catch (cause) {
        if (current === requestId) error.value = cause instanceof Error ? cause.message : 'Не удалось загрузить проекты.'
    } finally {
        if (current === requestId) loading.value = false
    }
}

watch(query, () => {
    if (timer) clearTimeout(timer)
    timer = setTimeout(() => void load(), 300)
})
onMounted(() => void load())

async function loadMore(): Promise<void> {
    page.value += 1
    await load(false)
}

async function remove(): Promise<void> {
    if (!selected.value) return
    loading.value = true
    try {
        await deleteContract(client, selected.value.id)
        confirmOpen.value = false
        notice.value = 'Проект удалён.'
        await load()
    } catch (cause) {
        error.value = cause instanceof Error ? cause.message : 'Не удалось удалить проект.'
        loading.value = false
    }
}
</script>

<template>
    <section class="projects-page">
        <header class="projects-page__header">
            <div><span class="projects-page__eyebrow">Рабочее пространство</span><h1>Проекты</h1><p>Договоры, работы, документы и заказчики.</p></div>
            <UButton v-if="can('project.create')" icon="i-lucide-plus" @click="router.push({ name: 'contract-create-wizard' })">Новый договор</UButton>
        </header>
        <p v-if="notice" role="status">{{ notice }}</p>
        <div class="projects-page__panel">
            <div class="projects-page__toolbar"><UInput v-model="query" icon="i-lucide-search" placeholder="Номер, адрес или заказчик" aria-label="Поиск проектов" class="projects-page__search" /><UButton color="neutral" variant="outline" :loading="loading" @click="load()">Обновить</UButton></div>
            <div v-if="error" class="projects-page__state" role="alert">{{ error }} <UButton variant="outline" @click="load()">Повторить</UButton></div>
            <div v-else-if="loading && !items.length" class="projects-page__state">Загружаем проекты…</div>
            <div v-else-if="!items.length" class="projects-page__state">Проекты не найдены.</div>
            <div v-else class="projects-page__table-wrap"><table><thead><tr><th>Договор</th><th>Заказчик</th><th>Адрес объекта</th><th>Статус</th><th></th></tr></thead>
                <tbody><tr v-for="item in items" :key="item.id"><td><button class="projects-page__link" @click="router.push({ name: 'project-detail', params: { id: item.id } })">№ {{ item.number }}</button></td><td>{{ item.customerTitle }}</td><td>{{ item.address }}</td><td><span class="projects-page__status">{{ item.status === 'completed' ? 'Завершён' : 'В работе' }}</span></td><td class="projects-page__actions"><UButton size="sm" color="neutral" variant="ghost" @click="router.push({ name: 'project-detail', params: { id: item.id } })">Открыть</UButton><UButton v-if="can('project.delete') && item.status === 'active'" size="sm" color="error" variant="ghost" icon="i-lucide-trash-2" aria-label="Удалить проект" @click="selected = item; confirmOpen = true" /></td></tr></tbody>
            </table></div>
            <div v-if="more && !error" class="projects-page__state"><UButton color="neutral" variant="outline" :loading="loading" @click="loadMore">Показать ещё</UButton></div>
        </div>
        <AlertModal v-model="confirmOpen" title="Удалить проект?" :message="`Договор № ${selected?.number ?? ''} будет скрыт из реестра.`" icon="i-lucide-trash-2" accept-label="Удалить" accept-color="error" :busy="loading" :error="error" @accept="remove" />
    </section>
</template>

<style scoped lang="scss">
.projects-page { display: grid; gap: 24px; }
.projects-page__header, .projects-page__toolbar { display: flex; justify-content: space-between; align-items: center; gap: 16px; }
.projects-page__header h1 { margin: 7px 0; font-size: 32px; font-weight: 600; }
.projects-page__header p { color: var(--cx-muted); margin: 0; }
.projects-page__eyebrow { color: var(--cx-green-ink); text-transform: uppercase; font-size: 11px; letter-spacing: .08em; }
.projects-page__panel { background: var(--cx-surface-raised); border: 1px solid var(--cx-border); border-radius: var(--cx-radius-lg); overflow: hidden; }
.projects-page__toolbar { padding: 20px 24px; }
.projects-page__search { width: min(100%, 420px); }
.projects-page__table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th { background: var(--cx-bg); color: var(--cx-muted); font-size: 12px; }
th, td { padding: 15px 20px; border-top: 1px solid var(--cx-border); }
.projects-page__link { color: var(--cx-green-ink); font-weight: 600; cursor: pointer; }
.projects-page__actions { white-space: nowrap; text-align: right; }
.projects-page__status { border-radius: 20px; background: var(--cx-bg); padding: 4px 10px; white-space: nowrap; }
.projects-page__state { padding: 24px; display: flex; align-items: center; gap: 12px; }
@media (max-width: 700px) { .projects-page__header { align-items: flex-start; flex-direction: column; } }
</style>
