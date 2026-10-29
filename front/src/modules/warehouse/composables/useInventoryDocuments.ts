import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useApiClient } from '@/shared/api'
import {
	loadInventoryDocument,
	loadInventoryDocumentLines,
	loadInventoryDocuments,
	reverseInventoryDocument,
	type InventoryDocument,
	type InventoryDocumentLine,
} from '../api'

export type DocumentTab = 'all' | 'drafts' | 'posted' | 'reversals'

export type InventoryDocumentRow = InventoryDocument & {
	dateLabel: string
	operation: string
}

const PAGE_SIZE = 10

function dateLabel(value: string): string {
	const [year, month, day] = value.split('-')
	return year && month && day ? `${day}.${month}.${year}` : value
}

function displayDocumentNumber(value: string): string {
	return value.replace(/^СТОРНО-/i, 'ОТМЕНА-ПРИХОДА-')
}

export function useInventoryDocuments() {
	const client = useApiClient()
	const route = useRoute()
	const router = useRouter()
	const documents = ref<InventoryDocumentRow[]>([])
	const total = ref(0)
	const initialNumber = typeof route.query.number === 'string' ? route.query.number : ''
	const search = ref(initialNumber)
	const appliedNumber = ref(initialNumber.trim())
	const activeTab = ref<DocumentTab>('all')
	const loading = ref(false)
	const error = ref('')
	const drawerOpen = ref(false)
	const selectedDocument = ref<InventoryDocument | null>(null)
	const lines = ref<InventoryDocumentLine[]>([])
	const loadingDetails = ref(false)
	const detailsError = ref('')
	const reversalModalOpen = ref(false)
	const reversalReason = ref('')
	const reversalError = ref('')
	const reversing = ref(false)
	let listRequest = 0
	let detailRequest = 0
	let debounceTimer: ReturnType<typeof setTimeout> | undefined

	const page = computed(() => {
		const value = typeof route.query.page === 'string' ? Number(route.query.page) : 1
		return Number.isSafeInteger(value) && value > 0 ? value : 1
	})

	async function refresh(): Promise<void> {
		const request = ++listRequest
		loading.value = true
		error.value = ''
		const params: { page: number; itemsPerPage: number; number?: string; status?: string; type?: string } = {
			page: page.value,
			itemsPerPage: PAGE_SIZE,
		}
		if (appliedNumber.value) params.number = appliedNumber.value
		if (activeTab.value === 'drafts') params.status = 'draft'
		if (activeTab.value === 'posted') {
			params.status = 'posted'
			params.type = 'receipt'
		}
		if (activeTab.value === 'reversals') params.type = 'receipt_reversal'

		try {
			const result = await loadInventoryDocuments(client, params)
			if (request !== listRequest) return
			documents.value = result.items.map(document => ({
				...document,
				number: displayDocumentNumber(document.number),
				dateLabel: dateLabel(document.documentDate),
				operation: document.type === 'receipt_reversal' ? 'Отмена прихода' : 'Приход',
			}))
			total.value = result.total
		} catch (cause) {
			if (request !== listRequest) return
			error.value = cause instanceof Error ? cause.message : 'Не удалось загрузить документы.'
		} finally {
			if (request === listRequest) loading.value = false
		}
	}

	watch(() => [route.query.page, appliedNumber.value, activeTab.value] as const, () => void refresh(), { immediate: true })
	watch(() => route.query.number, value => {
		const number = typeof value === 'string' ? value : ''
		if (debounceTimer) clearTimeout(debounceTimer)
		search.value = number
		appliedNumber.value = number.trim()
	})
	watch(search, value => {
		if (debounceTimer) clearTimeout(debounceTimer)
		debounceTimer = setTimeout(() => {
			const number = value.trim()
			if (number === appliedNumber.value) return
			appliedNumber.value = number
			const query = { ...route.query }
			delete query.page
			if (number) query.number = number
			else delete query.number
			void router.replace({ query })
		}, 300)
	})

	function resetPage(): void {
		if (route.query.page === undefined) return
		const query = { ...route.query }
		delete query.page
		void router.replace({ query })
	}

	function setTab(tab: DocumentTab): void {
		activeTab.value = tab
		resetPage()
	}

	async function openDocument(row: InventoryDocumentRow): Promise<void> {
		const request = ++detailRequest
		selectedDocument.value = row
		lines.value = []
		detailsError.value = ''
		drawerOpen.value = true
		loadingDetails.value = true
		reversalModalOpen.value = false
		reversalReason.value = ''
		reversalError.value = ''
		try {
			const [document, documentLines] = await Promise.all([
				loadInventoryDocument(client, row.id),
				loadInventoryDocumentLines(client, row.id),
			])
			if (request !== detailRequest) return
			selectedDocument.value = { ...document, number: displayDocumentNumber(document.number) }
			lines.value = documentLines
		} catch (cause) {
			if (request !== detailRequest) return
			detailsError.value = cause instanceof Error ? cause.message : 'Не удалось открыть документ.'
		} finally {
			if (request === detailRequest) loadingDetails.value = false
		}
	}

	function openReversal(): void {
		reversalReason.value = ''
		reversalError.value = ''
		reversalModalOpen.value = true
        drawerOpen.value = false
	}

	async function confirmReversal(): Promise<void> {
		const document = selectedDocument.value
		const reason = reversalReason.value.trim()
		if (!document) return
		if (!reason) {
			reversalError.value = 'Укажите причину отмены проведения.'
			return
		}
		if (reason.length > 1000) {
			reversalError.value = 'Причина не должна превышать 1000 символов.'
			return
		}

		reversing.value = true
		reversalError.value = ''
		try {
			const reversal = await reverseInventoryDocument(client, document.id, reason)
			selectedDocument.value = {
				...document,
				reversalDocumentId: reversal.id,
				reversalDocumentNumber: displayDocumentNumber(reversal.number),
			}
			reversalModalOpen.value = false
			reversalReason.value = ''
			void refresh()
		} catch (cause) {
			reversalError.value = cause instanceof Error ? cause.message : 'Не удалось отменить проведение документа.'
		} finally {
			reversing.value = false
		}
	}

	function formatQuantity(value: string): string {
		return value.replace(/(\.\d*?[1-9])0+$|\.0+$/, '$1')
	}

	onBeforeUnmount(() => {
		listRequest += 1
		detailRequest += 1
		if (debounceTimer) clearTimeout(debounceTimer)
	})

	return {
		documents, total, search, activeTab, page, loading, error, drawerOpen,
		selectedDocument, lines, loadingDetails, detailsError, reversalModalOpen, reversalReason,
		reversalError, reversing, refresh, setTab, openDocument, openReversal, confirmReversal,
		formatQuantity, pageSize: PAGE_SIZE,
	}
}
