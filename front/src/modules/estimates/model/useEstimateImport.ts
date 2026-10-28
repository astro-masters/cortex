import { computed, ref, shallowRef } from 'vue'
import { acceptHMRUpdate, defineStore } from 'pinia'
import { useSessionStore } from '../../../app/model/useSessionStore'
import { useApiClient } from '../../../shared/api/vue'
import { isAppApiError } from '../../../shared/api'
import {
    type BackgroundTaskEvent,
    type BackgroundTaskSnapshot,
    confirmEstimateImport,
    createEstimateImport,
    createTaskSubscription,
    deleteEstimateImport,
    type EstimateImportIssue,
    type EstimateImportResource,
    type EstimateImportRow,
    getBackgroundTask,
    getEstimateImport,
    getImportIssues,
    getImportRows,
    updateImportRow,
    refreshImportPreview,
    retryBackgroundTask,
} from '../api'

interface StoredFlow {
    importId: string
    taskId: string
    fileId: string
}

const importOrder: Record<string, number> = {
    queued: 0,
    preview_ready: 1,
    publishing: 2,
    published: 3,
    failed: 4,
}

export const useEstimateImportStore = defineStore('estimateImport', () => {
    const client = useApiClient()
    const session = useSessionStore()
    const activeContractId = ref('')
    const activeImport = shallowRef<EstimateImportResource | null>(null)
    const task = shallowRef<BackgroundTaskSnapshot | BackgroundTaskEvent | null>(null)
    const rows = ref<EstimateImportRow[]>([])
    const issues = ref<EstimateImportIssue[]>([])
    const localStage = ref<'idle' | 'uploading' | 'queued' | 'loading_preview'>('idle')
    const isLoading = ref(false)
    const isConfirming = ref(false)
    const isClearing = ref(false)
    const isConnected = ref(false)
    const isReconnecting = ref(false)
    const error = ref('')
    const fileId = ref('')
    const importId = computed(() => activeImport.value?.id ?? '')
    const taskId = computed(() => activeImport.value?.taskId ?? '')
    const canConfirm = computed(() => activeImport.value?.state === 'preview_ready' && activeImport.value.errorsCount === 0 && localStage.value !== 'loading_preview')
    const isTerminal = computed(() => activeImport.value?.state === 'published' || activeImport.value?.state === 'failed')
    const currentMessage = computed(() => resolveTaskMessage(task.value))

    let source: EventSource | null = null
    let connectionTaskId = ''
    let subscriptionRenewing = false
    let subscriptionRenewTimer: ReturnType<typeof setTimeout> | undefined
    let reconnectAttempt = 0
    let previewRefresh: Promise<void> | null = null

    function storageKey(contractId = activeContractId.value): string {
        return `cortex.estimate-import.v1:${session.user?.id ?? 'unknown'}:${contractId}`
    }

    function persist(): void {
        if (!activeContractId.value || !activeImport.value || typeof sessionStorage === 'undefined') return
        const data: StoredFlow = { importId: activeImport.value.id, taskId: activeImport.value.taskId, fileId: activeImport.value.fileId }
        sessionStorage.setItem(storageKey(), JSON.stringify(data))
    }

    async function restore(contractId: string): Promise<void> {
        activeContractId.value = contractId
        if (!contractId || typeof sessionStorage === 'undefined') return
        const raw = sessionStorage.getItem(storageKey(contractId))
        if (!raw) {
            reset()
            activeContractId.value = contractId
            return
        }
        let saved: StoredFlow
        try {
            saved = JSON.parse(raw) as StoredFlow
        } catch {
            sessionStorage.removeItem(storageKey(contractId))
            return
        }
        if (!saved.importId || !saved.taskId) {
            sessionStorage.removeItem(storageKey(contractId))
            return
        }

        isLoading.value = true
        try {
            const [importSnapshot, taskSnapshot] = await Promise.all([
                getEstimateImport(client, saved.importId),
                getBackgroundTask(client, saved.taskId),
            ])
            activeImport.value = importSnapshot
            fileId.value = saved.fileId || importSnapshot.fileId
            applyTaskSnapshot(taskSnapshot)
            if (importSnapshot.state === 'preview_ready' || importSnapshot.state === 'publishing' || importSnapshot.state === 'published') {
                await refreshPreview()
            }
            if (!isTerminal.value) await connect(saved.taskId)
        } catch (cause) {
            if (isAppApiError(cause) && cause.type === 'not_found') {
                reset()
                return
            }
            error.value = messageOf(cause, 'Не удалось восстановить состояние импорта.')
        } finally {
            isLoading.value = false
        }
    }

    function prepareContract(contractId: string): void {
        clearState()
        activeContractId.value = contractId
    }

    async function startFromStoredFile(storedFileId: string, contractId: string, contractNumber: string): Promise<void> {
        if (activeImport.value && !isTerminal.value) {
            error.value = 'Для этого договора уже выполняется импорт. Откройте его состояние или дождитесь завершения.'
            return
        }
        activeContractId.value = contractId
        error.value = ''
        localStage.value = 'queued'
        isLoading.value = true
        try {
            fileId.value = storedFileId
            const created = await createEstimateImport(client, {
                fileId: storedFileId,
                contractId,
                name: `Смета договора ${contractNumber}`,
            })
            activeImport.value = created
            localStage.value = 'queued'
            persist()
            await connect(created.taskId)
            await refreshSnapshots()
        } catch (cause) {
            error.value = messageOf(cause, 'Не удалось начать импорт сметы.')
        } finally {
            isLoading.value = false
        }
    }

    function setUploading(value: boolean): void {
        localStage.value = value ? 'uploading' : (activeImport.value ? 'queued' : 'idle')
    }

    async function connect(id: string): Promise<void> {
        if (typeof window === 'undefined' || connectionTaskId === id && source) return
        if (connectionTaskId !== id) reconnectAttempt = 0
        closeSource()
        connectionTaskId = id
        const subscription = await createTaskSubscription(client, id)
        if (connectionTaskId !== id || taskId.value !== id || isClearing.value) return
        const url = new URL(subscription.hub)
        url.searchParams.append('match', subscription.topic)
        const eventSource = new EventSource(url, { withCredentials: true })
        source = eventSource
        eventSource.addEventListener('background-task.updated', event => {
            if (source !== eventSource || taskId.value !== id) return
            const payload = parseTaskEvent((event as MessageEvent<string>).data)
            if (!payload || payload.taskId !== id) return
            applyTaskEvent(payload)
        })
        eventSource.onopen = () => {
            if (source !== eventSource || taskId.value !== id) return
            isConnected.value = true
            isReconnecting.value = false
            subscriptionRenewing = false
            reconnectAttempt = 0
            if (subscriptionRenewTimer) clearTimeout(subscriptionRenewTimer)
            subscriptionRenewTimer = undefined
            void refreshSnapshots().catch(cause => {
                error.value = messageOf(cause, 'Не удалось обновить состояние импорта.')
            })
        }
        eventSource.onerror = () => {
            if (source !== eventSource || connectionTaskId !== id) return
            isConnected.value = false
            isReconnecting.value = true
            if (!subscriptionRenewing) {
                subscriptionRenewing = true
                eventSource.close()
                source = null
                const delay = Math.min(5000 * 2 ** reconnectAttempt, 60_000)
                reconnectAttempt = Math.min(reconnectAttempt + 1, 4)
                subscriptionRenewTimer = setTimeout(() => {
                    subscriptionRenewTimer = undefined
                    subscriptionRenewing = false
                    void renewSubscription(id)
                }, delay)
            }
        }
    }

    async function renewSubscription(id: string): Promise<void> {
        if (connectionTaskId !== id || isTerminal.value) return
        try {
            await connect(id)
        } catch {
            isReconnecting.value = true
            subscriptionRenewing = false
            if (connectionTaskId === id && !isTerminal.value && !subscriptionRenewTimer) {
                subscriptionRenewing = true
                const delay = Math.min(5000 * 2 ** reconnectAttempt, 60_000)
                reconnectAttempt = Math.min(reconnectAttempt + 1, 4)
                subscriptionRenewTimer = setTimeout(() => {
                    subscriptionRenewTimer = undefined
                    subscriptionRenewing = false
                    void renewSubscription(id)
                }, delay)
            }
        }
    }

    async function refreshSnapshots(): Promise<void> {
        if (!activeImport.value || !taskId.value) return
        const currentId = activeImport.value.id
        const [importSnapshot, taskSnapshot] = await Promise.all([
            getEstimateImport(client, currentId),
            getBackgroundTask(client, taskId.value),
        ])
        if (isClearing.value || activeImport.value?.id !== currentId) return
        applyImportSnapshot(importSnapshot)
        applyTaskSnapshot(taskSnapshot)
        if (['preview_ready', 'publishing', 'published'].includes(activeImport.value?.state ?? '')) await refreshPreview()
    }

    function applyTaskSnapshot(snapshot: BackgroundTaskSnapshot): void {
        if (task.value && snapshot.version < task.value.version) return
        if (snapshot.state === 'cancelled') { reset(); return }
        task.value = snapshot
        if (snapshot.state === 'failed' || snapshot.state === 'succeeded') closeSource()
    }

    function applyTaskEvent(event: BackgroundTaskEvent): void {
        const previous = task.value
        if (previous && event.version <= previous.version) return
        if (event.state === 'cancelled') { reset(); return }
        task.value = event
        if (event.state === 'failed' || event.state === 'succeeded') closeSource()
        if (!previous || previous.state !== event.state || previous.stage !== event.stage) {
            void refreshImportAfterEvent()
        }
    }

    async function refreshImportAfterEvent(): Promise<void> {
        try {
            await refreshSnapshots()
        } catch (cause) {
            if (isAppApiError(cause) && cause.type === 'not_found') { reset(); return }
            error.value = messageOf(cause, 'Не удалось сверить состояние импорта.')
        }
    }

    function applyImportSnapshot(snapshot: EstimateImportResource): void {
        const current = activeImport.value
        if (current) {
            const before = importOrder[current.state] ?? -1
            const after = importOrder[snapshot.state] ?? -1
            if (current.state === 'failed' || after < before) return
        }
        activeImport.value = snapshot
        persist()
        if (snapshot.state === 'preview_ready' || snapshot.state === 'publishing' || snapshot.state === 'published') void refreshPreview()
        if (snapshot.state === 'failed' || snapshot.state === 'published') closeSource()
    }

    async function refreshPreview(): Promise<void> {
        if (!activeImport.value || previewRefresh) return previewRefresh ?? Promise.resolve()
        localStage.value = 'loading_preview'
        const importId = activeImport.value.id
        previewRefresh = (async () => {
            const [nextRows, nextIssues] = await Promise.all([
                getImportRows(client, importId),
                getImportIssues(client, importId),
            ])
            if (isClearing.value || activeImport.value?.id !== importId) return
            if (activeImport.value?.state === 'preview_ready' && nextIssues.some(issue => issue.code === 'estimate_import_total_recalculated' || (issue.code.startsWith('catalog_') && nextRows.some(row => row.type === 'material' && row.excelRow === issue.excelRow)))) {
                applyImportSnapshot(await refreshImportPreview(client, importId))
                const [refreshedRows, refreshedIssues] = await Promise.all([
                    getImportRows(client, importId),
                    getImportIssues(client, importId),
                ])
                if (isClearing.value || activeImport.value?.id !== importId) return
                rows.value = refreshedRows
                issues.value = refreshedIssues
            } else {
                rows.value = nextRows
                issues.value = nextIssues
            }
        })().finally(() => {
            localStage.value = activeImport.value?.state === 'queued' ? 'queued' : 'idle'
            previewRefresh = null
        })
        return previewRefresh
    }

    async function confirm(): Promise<void> {
        if (!activeImport.value || !canConfirm.value || isConfirming.value) return
        isConfirming.value = true
        error.value = ''
        try {
            const result = await confirmEstimateImport(client, activeImport.value.id)
            applyImportSnapshot(result)
            await refreshSnapshots()
        } catch (cause) {
            error.value = messageOf(cause, 'Не удалось отправить импорт на публикацию.')
        } finally {
            isConfirming.value = false
        }
    }

    async function saveRow(row: EstimateImportRow, data: Record<string, unknown>): Promise<void> {
        if (!activeImport.value) return
        const result = await updateImportRow(client, activeImport.value.id, row.id, data)
        applyImportSnapshot(result)
        await refreshPreview()
    }

    async function retry(): Promise<void> {
        if (!taskId.value) return
        error.value = ''
        try {
            const snapshot = await retryBackgroundTask(client, taskId.value)
            applyTaskSnapshot(snapshot)
            if (activeImport.value) applyImportSnapshot(await getEstimateImport(client, activeImport.value.id))
            if (!isTerminal.value) await connect(taskId.value)
        } catch (cause) {
            error.value = messageOf(cause, 'Не удалось повторить фоновую задачу.')
        }
    }

    async function clearImport(): Promise<boolean> {
        if (!activeImport.value || isClearing.value) return false
        isClearing.value = true
        error.value = ''
        try {
            await deleteEstimateImport(client, activeImport.value.id)
            reset()
            return true
        } catch (cause) {
            if (isAppApiError(cause) && cause.type === 'not_found') {
                reset()
                return true
            }
            error.value = messageOf(cause, 'Не удалось очистить результаты разбора.')
            return false
        } finally {
            isClearing.value = false
        }
    }

    function reset(): void {
        if (typeof sessionStorage !== 'undefined' && activeContractId.value) sessionStorage.removeItem(storageKey())
        clearState()
    }

    function clearState(): void {
        closeSource()
        activeImport.value = null
        task.value = null
        rows.value = []
        issues.value = []
        fileId.value = ''
        error.value = ''
        localStage.value = 'idle'
    }

    function closeSource(): void {
        source?.close()
        source = null
        connectionTaskId = ''
        isConnected.value = false
        subscriptionRenewing = false
        if (subscriptionRenewTimer) clearTimeout(subscriptionRenewTimer)
        subscriptionRenewTimer = undefined
    }

    return {
        activeContractId, activeImport, task, rows, issues, localStage, isLoading, isConfirming, isClearing,
        isConnected, isReconnecting, error, fileId, importId, taskId, canConfirm, isTerminal, currentMessage,
        restore, prepareContract, startFromStoredFile, setUploading, confirm, saveRow, retry, clearImport, reset, refreshSnapshots,
    }
})

if (import.meta.hot) import.meta.hot.accept(acceptHMRUpdate(useEstimateImportStore, import.meta.hot))

export function useEstimateImport() {
    return useEstimateImportStore()
}

function parseTaskEvent(data: string): BackgroundTaskEvent | null {
    try {
        const parsed = JSON.parse(data) as Partial<BackgroundTaskEvent>
        if (typeof parsed.taskId !== 'string' || typeof parsed.version !== 'number' || typeof parsed.state !== 'string') return null
        return parsed as BackgroundTaskEvent
    } catch {
        return null
    }
}

function resolveTaskMessage(task: BackgroundTaskSnapshot | BackgroundTaskEvent | null): string {
    if (!task) return ''
    const messages: Record<string, string> = {
        'estimate.import.parsing': 'Разбираем файл сметы…',
        'estimate.import.preview_ready': 'Проверьте результат и подтвердите импорт.',
        'estimate.import.publishing': 'Публикуем новую версию сметы…',
    }
    if (task.state === 'failed' && 'errorMessage' in task && task.errorMessage) return task.errorMessage
    if (task.messageCode && messages[task.messageCode]) {
        return (messages[task.messageCode] ?? '').replace(/\{([A-Za-z0-9_]+)\}/g, (_match, key: string) => {
            const value = task.messageParameters[key]
            return value === null || value === undefined ? '' : String(value)
        })
    }
    if (task.state === 'waiting_user') return 'Проверьте результат и подтвердите импорт.'
    if (task.state === 'failed') return 'Не удалось обработать смету.'
    if (task.state === 'succeeded') return 'Смета опубликована.'
    if (task.stage === 'parsing') return 'Разбираем файл сметы…'
    if (task.stage === 'publishing') return 'Публикуем новую версию сметы…'
    return 'Смета загружена. Ожидаем начала обработки…'
}

function messageOf(error: unknown, fallback: string): string {
    return error instanceof Error ? error.message : fallback
}
