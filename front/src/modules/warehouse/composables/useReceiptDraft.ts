import { computed, onMounted, ref } from 'vue'
import { useApiClient } from '@/shared/api'
import type { Product } from '@/modules/catalog/api'
import {
	createInventoryDocument,
	createInventoryDocumentLine,
	deleteInventoryDocumentLine,
	loadWarehouses,
	postInventoryDocument,
	searchReceiptProducts,
	updateInventoryDocument,
	updateInventoryDocumentLine,
	type Warehouse,
} from '../api'

export interface ReceiptRow {
	key: number
	lineId: string | null
	product: Product | null
	quantity: string
}

function localDate(): string {
	const date = new Date()
	const offset = date.getTimezoneOffset() * 60_000
	return new Date(date.getTime() - offset).toISOString().slice(0, 10)
}

export function useReceiptDraft() {
	const client = useApiClient()
	const warehouses = ref<Warehouse[]>([])
	const products = ref<Product[]>([])
	const productTotal = ref(0)
	const warehouseId = ref('')
	const documentNumber = ref('')
	const documentDate = ref(localDate())
	const sourceFileId = ref<string | null>(null)
	const sourceFileName = ref('')
	const rows = ref<ReceiptRow[]>([{ key: 1, lineId: null, product: null, quantity: '' }])
	const documentId = ref<string | null>(null)
	const loading = ref(true)
	const saving = ref(false)
	const posting = ref(false)
	const posted = ref(false)
	const error = ref('')
	const removedLineIds = ref<string[]>([])
	let nextRowKey = 2
	let searchRevision = 0

	const rowCount = computed(() => rows.value.filter(row => row.product).length)

	async function initialize(): Promise<void> {
		loading.value = true
		error.value = ''
		try {
			const [warehouseItems, productPage] = await Promise.all([
				loadWarehouses(client),
				searchReceiptProducts(client),
			])
			warehouses.value = warehouseItems
			warehouseId.value = warehouseItems[0]?.id ?? ''
			products.value = productPage.items
			productTotal.value = productPage.total
		} catch (cause) {
			error.value = cause instanceof Error ? cause.message : 'Не удалось загрузить данные для приёмки.'
		} finally {
			loading.value = false
		}
	}

	function addRow(): void {
		rows.value.push({ key: nextRowKey++, lineId: null, product: null, quantity: '' })
	}

	function removeRow(key: number): void {
		const row = rows.value.find(item => item.key === key)
		if (!row) return
		if (row.lineId) removedLineIds.value.push(row.lineId)
		rows.value = rows.value.filter(item => item.key !== key)
		if (rows.value.length === 0) addRow()
	}

	function selectProduct(key: number, product: Product | null): void {
		const row = rows.value.find(item => item.key === key)
		if (!row) return
		if (row.product?.id !== product?.id) row.quantity = ''
		row.product = product
	}

	async function searchProducts(query: string): Promise<{ items: Product[]; total: number }> {
		const revision = ++searchRevision
		if (query.trim().length < 2) return { items: products.value, total: productTotal.value }
		const result = await searchReceiptProducts(client, query)
		return revision === searchRevision ? result : { items: [], total: 0 }
	}

	function onFileUploaded(file: { id: string; originalName: string }): void {
		sourceFileId.value = file.id
		sourceFileName.value = file.originalName
	}

	function validate(): string {
		if (!warehouseId.value) return 'Выберите склад для приёмки.'
		if (!documentNumber.value.trim()) return 'Укажите номер документа.'
		if (!documentDate.value) return 'Укажите дату документа.'
		const activeRows = rows.value.filter(row => row.product)
		if (activeRows.some(row => !row.quantity || !Number.isFinite(Number(row.quantity)) || Number(row.quantity) <= 0)) {
			return 'Для каждой выбранной позиции укажите количество больше нуля.'
		}
		return ''
	}

	async function saveDraft(): Promise<boolean> {
		if (saving.value || posted.value) return false
		const validationError = validate()
		if (validationError) {
			error.value = validationError
			return false
		}

		saving.value = true
		error.value = ''
		try {
			const data = {
				warehouseId: warehouseId.value,
				number: documentNumber.value.trim(),
				documentDate: documentDate.value,
				sourceFileId: sourceFileId.value,
			}
			const document = documentId.value
				? await updateInventoryDocument(client, documentId.value, data)
				: await createInventoryDocument(client, data)
			documentId.value = document.id

			while (removedLineIds.value.length > 0) {
				const lineId = removedLineIds.value[0]
				if (!lineId) break
				await deleteInventoryDocumentLine(client, document.id, lineId)
				removedLineIds.value.shift()
			}

			for (const row of rows.value.filter(item => item.product)) {
				if (!row.product) continue
				const lineData = { productId: row.product.id, quantity: row.quantity }
				const line = row.lineId
					? await updateInventoryDocumentLine(client, document.id, row.lineId, lineData)
					: await createInventoryDocumentLine(client, document.id, lineData)
				row.lineId = line.id
			}
			return true
		} catch (cause) {
			error.value = cause instanceof Error ? cause.message : 'Не удалось сохранить черновик прихода.'
			return false
		} finally {
			saving.value = false
		}
	}

	async function postReceipt(): Promise<void> {
		if (posting.value || posted.value) return
		if (rowCount.value === 0) {
			error.value = 'Добавьте хотя бы один материал перед проведением прихода.'
			return
		}
		posting.value = true
		try {
			if (!await saveDraft() || !documentId.value) return
			await postInventoryDocument(client, documentId.value)
			posted.value = true
		} catch (cause) {
			error.value = cause instanceof Error ? cause.message : 'Не удалось провести приход.'
		} finally {
			posting.value = false
		}
	}

	onMounted(() => void initialize())

	return {
		warehouses, products, productTotal, warehouseId, documentNumber, documentDate, sourceFileId, documentId,
		sourceFileName, rows, rowCount, loading, saving, posting, posted, error,
		addRow, removeRow, selectProduct, searchProducts, onFileUploaded, saveDraft, postReceipt,
	}
}
