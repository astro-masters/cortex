import { computed, onMounted, ref, watch } from 'vue'
import { isAppApiError, useApiClient } from '@/shared/api'
import { useStyledToast } from '@/app/composable/useStyledToast'
import { createMeasurementUnit, loadMeasurementUnits, type MeasurementUnit, type Product } from '@/modules/catalog/api'
import { getContractEstimate, getEstimatePositions, type EstimatePosition } from '@/modules/estimates/api'
import { loadContracts, uploadStoredFile, type ContractResource } from '@/modules/projects/api'
import {
	assignReceiptEstimatePosition, confirmReceiptImport, createInventoryDocument, createInventoryDocumentLine,
	createWarehouseZone, deleteInventoryDocumentLine, loadInventoryDocument, loadInventoryDocumentLines, loadInventoryDocuments, loadWarehouses, loadWarehouseZones,
	postInventoryDocument, previewReceiptImport, searchReceiptProducts, updateInventoryDocument, updateInventoryDocumentLine,
	type InventoryDocument, type UpdPreview, type Warehouse, type WarehouseZone,
} from '../api'

export interface ReceiptRow {
	key: number
	lineId: string | null
	title: string
	productId: string | null
	metricId: string
	quantity: string
	zoneId: string | null
	estimatePositionId: string | null
	savedEstimatePositionId: string | null
	selected: boolean
	error: string
}

interface EstimateOption { id: string; label: string }

function localDate(): string {
	const date = new Date()
	return new Date(date.getTime() - date.getTimezoneOffset() * 60_000).toISOString().slice(0, 10)
}

export function useReceiptDraft() {
	const client = useApiClient()
	const { apiSuccess } = useStyledToast()
	const warehouses = ref<Warehouse[]>([])
	const contracts = ref<ContractResource[]>([])
	const contractId = ref('')
	const contractWarehouses = computed(() => warehouses.value.filter(warehouse => warehouse.contractId === contractId.value))
	const zones = ref<WarehouseZone[]>([])
	const units = ref<MeasurementUnit[]>([])
	const products = ref<Product[]>([])
	const productTotal = ref(0)
	const estimates = ref<EstimateOption[]>([])
	const positions = ref<EstimatePosition[]>([])
	const warehouseId = ref('')
	const warehouseZones = computed(() => zones.value.filter(zone => zone.warehouseId === warehouseId.value && warehouseId.value !== ''))

	const documentNumber = ref('')
	const documentDate = ref(localDate())
	const estimateVersionId = ref('')
	const savedVersionId = ref('')
	const sourceFileId = ref<string | null>(null)
	const sourceFileName = ref('')
	const importedSource = ref(false)
	const rows = ref<ReceiptRow[]>([])
	const documentId = ref<string | null>(null)
	const loading = ref(true)
	const saving = ref(false)
	const posting = ref(false)
	const posted = ref(false)
	const error = ref('')
	const estimateError = ref('')
	const removedLineIds = ref<string[]>([])
	const preview = ref<UpdPreview | null>(null)
	const previewFileId = ref('')
	const previewFileName = ref('')
	const importing = ref(false)
	const bulkPositionId = ref('')
	const latestDraft = ref<InventoryDocument | null>(null)
	const loadingDraft = ref(false)
	let draftRequest = 0
	watch(warehouseId, async value => {
		const request = ++draftRequest
		latestDraft.value = null
		for (const row of rows.value) row.zoneId = null
		for (const line of preview.value?.lines ?? []) line.zoneId = null
		if (!value) return
		try {
			const result = await loadInventoryDocuments(client, { page: 1, itemsPerPage: 1, warehouseId: value, status: 'draft', type: 'receipt', sort: 'createdAt' })
			if (request === draftRequest) latestDraft.value = result.items[0] ?? null
		} catch (cause) {
			if (request === draftRequest) error.value = cause instanceof Error ? cause.message : 'Не удалось проверить черновики склада.'
		}
	})
	let requestKey = ''
	let estimateRequest = 0
	let versionRequest = 0
	let nextRowKey = 1

	const rowCount = computed(() => rows.value.filter(row => row.title.trim()).length)
	const selectedRows = computed(() => rows.value.filter(row => row.selected))

	function blankRow(): ReceiptRow {
		return { key: nextRowKey++, lineId: null, title: '', productId: null, metricId: '', quantity: '', zoneId: null, estimatePositionId: null, savedEstimatePositionId: null, selected: false, error: '' }
	}
	function addRow(): void { rows.value.push(blankRow()) }

	async function initialize(): Promise<void> {
		try {
			const [warehouseItems, unitItems, zoneItems] = await Promise.all([loadWarehouses(client), loadMeasurementUnits(client), loadWarehouseZones(client)])
			warehouses.value = warehouseItems
			units.value = unitItems
			zones.value = zoneItems
			for (let page = 1; ; page++) {
				const items = await loadContracts(client, page)
				contracts.value.push(...items)
				if (items.length < 30) break
			}
		} catch (cause) {
			error.value = cause instanceof Error ? cause.message : 'Не удалось загрузить данные для приёмки.'
		} finally {
			if (!rows.value.length) addRow()
			loading.value = false
		}
	}

	async function changeContract(value: string): Promise<void> {
		if (value === contractId.value) return
		if (rows.value.some(row => row.estimatePositionId) && !window.confirm('При смене договора связи строк со сметой будут очищены. Продолжить?')) return
		versionRequest++
		contractId.value = value
		warehouseId.value = ''
		estimateVersionId.value = ''
		estimates.value = []
		positions.value = []
		bulkPositionId.value = ''
		estimateError.value = ''
		for (const row of rows.value) row.estimatePositionId = null
		const request = ++estimateRequest
		if (!value) return
		try {
			const estimate = await getContractEstimate(client, value)
			if (request !== estimateRequest) return
			estimates.value = [{ id: estimate.currentVersionId, label: `${estimate.name}, версия ${estimate.currentVersionNumber}` }]
			await changeVersion(estimate.currentVersionId)
		} catch (cause) {
			if (request !== estimateRequest) return
			if (isAppApiError(cause) && cause.type === 'not_found') {
				estimateError.value = 'У выбранного договора пока нет сметы.'
			} else {
				estimateError.value = cause instanceof Error ? `Смета недоступна: ${cause.message}` : 'Не удалось загрузить смету.'
			}
		}
	}

	async function changeVersion(value: string): Promise<void> {
		if (value === estimateVersionId.value) return
		if (rows.value.some(row => row.estimatePositionId) && !window.confirm('При смене версии связи строк со сметой будут очищены. Продолжить?')) return
		const request = ++versionRequest
		try {
			const next = value ? await getEstimatePositions(client, value) : []
			if (request !== versionRequest) return
			positions.value = next.filter(position => position.type === 'material')
			estimateVersionId.value = value
			for (const row of rows.value) row.estimatePositionId = null
			bulkPositionId.value = ''
		} catch (cause) { if (request === versionRequest) error.value = cause instanceof Error ? cause.message : 'Не удалось загрузить позиции сметы.' }
	}

	function removeRow(key: number): void {
		const row = rows.value.find(item => item.key === key)
		if (!row) return
		if (row.lineId) removedLineIds.value.push(row.lineId)
		rows.value = rows.value.filter(item => item.key !== key)
		if (!rows.value.length) addRow()
	}

	async function addUnit(code: string, title: string): Promise<MeasurementUnit> {
		const unit = await createMeasurementUnit(client, { code: code.trim(), title: title.trim() })
		units.value = [...units.value, unit].sort((a, b) => a.title.localeCompare(b.title, 'ru'))
		return unit
	}
	async function addZone(code: string, title: string): Promise<WarehouseZone> {
		if (!warehouseId.value) throw new Error('Выберите склад для создания зоны.')
		const zone = await createWarehouseZone(client, { warehouseId: warehouseId.value, code: code.trim(), title: title.trim() })
		zones.value = [...zones.value, zone].sort((a, b) => a.title.localeCompare(b.title, 'ru'))
		return zone
	}
	async function searchProducts(query: string): Promise<{ items: Product[]; total: number }> {
		const result = await searchReceiptProducts(client, query)
		if (!query.trim()) { products.value = result.items; productTotal.value = result.total }
		return result
	}
	function selectProduct(row: ReceiptRow, product: Product | null): void {
		if (!product) return
		row.productId = product.id
		row.title = product.title
		row.metricId = product.metricId
	}
	function onFileUploaded(file: { id: string; originalName: string }): void {
		sourceFileId.value = file.id
		sourceFileName.value = file.originalName
		importedSource.value = false
	}

	async function openImport(file: File): Promise<void> {
		if (!contractId.value) { error.value = 'Выберите договор для импорта УПД.'; return }
		if (!/\.(xml|zip)$/i.test(file.name)) { error.value = 'Выберите XML или ZIP файл ЭДО.'; return }
		if ((documentId.value || documentNumber.value.trim() || sourceFileId.value || rows.value.some(row => row.title.trim() || row.quantity || row.metricId || row.zoneId || row.estimatePositionId)) && !window.confirm('Импорт откроет новый черновик. Несохранённые изменения текущего документа будут потеряны. Продолжить?')) return
		importing.value = true
		error.value = ''
		try {
			const uploaded = await uploadStoredFile(client, file)
			const result = await previewReceiptImport(client, uploaded.id, contractId.value)
			previewFileId.value = uploaded.id
			previewFileName.value = uploaded.originalName
			requestKey = crypto.randomUUID()
			preview.value = result
		} catch (cause) { error.value = cause instanceof Error ? cause.message : 'Не удалось разобрать файл УПД.' }
		finally { importing.value = false }
	}

	async function confirmImport(): Promise<void> {
		const data = preview.value
		if (data?.importedDocumentNumber != null) { error.value = 'УПД с этим номером или идентификатором уже импортирован в рамках договора.'; return }
		if (!data || !warehouseId.value) { error.value = 'Выберите склад для приёмки.'; return }
		if (data.lines.some(line => line.validationErrors.length || !line.metricId)) { error.value = 'Исправьте ошибки строк и выберите единицы измерения.'; return }
		importing.value = true
		error.value = ''
		try {
			const unitMap: Record<string, string> = {}
			const zoneMap: Record<string, string> = {}
			for (const line of data.lines) {
				if (line.metricId) unitMap[line.sourceLineNumber] = line.metricId
				if (line.zoneId) zoneMap[line.sourceLineNumber] = line.zoneId
			}
			const document = await confirmReceiptImport(client, { fileId: previewFileId.value, fileHash: data.fileHash, warehouseId: warehouseId.value, estimateVersionId: estimateVersionId.value || null, requestKey, units: unitMap, zones: zoneMap })
			const lines = await loadInventoryDocumentLines(client, document.id)
			rows.value = lines.map(line => ({ key: nextRowKey++, lineId: line.id, title: line.title ?? line.productTitle, productId: line.productId ?? null, metricId: line.metricId, quantity: line.quantity, zoneId: line.zoneId ?? null, estimatePositionId: line.estimatePositionId ?? null, savedEstimatePositionId: line.estimatePositionId ?? null, selected: false, error: '' }))
			if (!rows.value.length) addRow()
			documentId.value = document.id
			documentNumber.value = document.number
			documentDate.value = document.documentDate
			sourceFileId.value = previewFileId.value
			sourceFileName.value = previewFileName.value
			importedSource.value = true
			savedVersionId.value = estimateVersionId.value
			removedLineIds.value = []
			preview.value = null
		} catch (cause) { error.value = cause instanceof Error ? cause.message : 'Не удалось создать черновик.' }
		finally { importing.value = false }
	}


	async function loadLatestDraft(): Promise<void> {
		const candidate = latestDraft.value
		if (!candidate || loadingDraft.value) return
		if ((documentId.value || documentNumber.value.trim() || sourceFileId.value || rows.value.some(row => row.title.trim() || row.quantity || row.metricId || row.zoneId || row.estimatePositionId)) && !window.confirm('Загрузка черновика заменит текущие данные приёмки. Продолжить?')) return
		const selectedWarehouse = warehouseId.value
		loadingDraft.value = true
		error.value = ''
		try {
			const document = await loadInventoryDocument(client, candidate.id)
			if (document.status !== 'draft' || document.type !== 'receipt' || document.warehouseId !== selectedWarehouse) throw new Error('Черновик больше недоступен для выбранного склада.')
			const versionId = document.estimateVersionId ?? ''
			const [lines, loadedPositions] = await Promise.all([
				loadInventoryDocumentLines(client, document.id),
				versionId ? getEstimatePositions(client, versionId) : Promise.resolve([]),
			])
			if (warehouseId.value !== selectedWarehouse) return
			versionRequest++
			if (versionId && !estimates.value.some(item => item.id === versionId)) estimates.value.push({ id: versionId, label: 'Версия сметы черновика' })
			estimateVersionId.value = versionId
			savedVersionId.value = versionId
			positions.value = loadedPositions.filter(position => position.type === 'material')
			rows.value = lines.map(line => ({ key: nextRowKey++, lineId: line.id, title: line.title ?? line.productTitle, productId: line.productId ?? null, metricId: line.metricId, quantity: line.quantity, zoneId: line.zoneId ?? null, estimatePositionId: line.estimatePositionId ?? null, savedEstimatePositionId: line.estimatePositionId ?? null, selected: false, error: '' }))
			if (!rows.value.length) addRow()
			documentId.value = document.id
			documentNumber.value = document.number
			documentDate.value = document.documentDate
			sourceFileId.value = document.sourceFileId
			sourceFileName.value = document.sourceFileName ?? ''
			importedSource.value = Boolean(document.sourceHash)
			removedLineIds.value = []
			bulkPositionId.value = ''
			preview.value = null
			latestDraft.value = null
		} catch (cause) { error.value = cause instanceof Error ? cause.message : 'Не удалось загрузить черновик.' }
		finally { loadingDraft.value = false }
	}

	function validate(): string {
		if (!warehouseId.value) return 'Выберите склад для приёмки.'
		if (!documentNumber.value.trim()) return 'Укажите номер документа.'
		if (!documentDate.value) return 'Укажите дату документа.'
		for (const [index, row] of rows.value.entries()) {
			row.error = ''
			if (!row.title.trim() && !row.quantity && !row.metricId && !row.lineId) continue
			if (!row.title.trim() || !row.metricId || !/^(?:0|[1-9]\d{0,13})(?:\.\d{1,4})?$/.test(row.quantity) || Number(row.quantity) <= 0) {
				row.error = 'Укажите название, единицу и положительное количество (до 4 знаков после запятой).'
				return `Проверьте строку ${index + 1}.`
			}
		}
		return ''
	}

	async function saveDraft(): Promise<boolean> {
		if (saving.value || posted.value) return false
		const validation = validate()
		if (validation) { error.value = validation; return false }
		saving.value = true
		error.value = ''
		try {
			const data = { warehouseId: warehouseId.value, number: documentNumber.value.trim(), documentDate: documentDate.value, sourceFileId: sourceFileId.value, estimateVersionId: estimateVersionId.value || null }
			const document = documentId.value ? await updateInventoryDocument(client, documentId.value, data) : await createInventoryDocument(client, data)
			documentId.value = document.id
			if (savedVersionId.value !== estimateVersionId.value) {
				for (const row of rows.value) row.savedEstimatePositionId = null
				savedVersionId.value = estimateVersionId.value
			}
			while (removedLineIds.value.length) {
				const id = removedLineIds.value[0]
				if (!id) break
				await deleteInventoryDocumentLine(client, document.id, id)
				removedLineIds.value.shift()
			}
			for (const [index, row] of rows.value.entries()) {
				if (!row.title.trim() && !row.lineId) continue
				try {
					const lineData = { productId: row.productId, title: row.title.trim(), metricId: row.metricId, quantity: row.quantity, zoneId: row.zoneId }
					const line = row.lineId ? await updateInventoryDocumentLine(client, document.id, row.lineId, lineData) : await createInventoryDocumentLine(client, document.id, lineData)
					row.lineId = line.id
					if (row.estimatePositionId !== row.savedEstimatePositionId) {
						await assignReceiptEstimatePosition(client, document.id, [line.id], row.estimatePositionId)
						row.savedEstimatePositionId = row.estimatePositionId
					}
					row.error = ''
				} catch (cause) {
					row.error = cause instanceof Error ? cause.message : 'Не удалось сохранить строку.'
					throw new Error(`Строка ${index + 1}: ${row.error}`)
				}
			}
			return true
		} catch (cause) { error.value = cause instanceof Error ? cause.message : 'Не удалось сохранить черновик.'; return false }
		finally { saving.value = false }
	}

	async function applyBulk(): Promise<void> {
		if (!estimateVersionId.value || !selectedRows.value.length) return
		if (documentId.value && savedVersionId.value !== estimateVersionId.value) { error.value = 'Сохраните документ после смены версии сметы.'; return }
		const target = bulkPositionId.value || null
		const selected = [...selectedRows.value]
		const ids = selected.flatMap(row => row.lineId ? [row.lineId] : [])
		saving.value = true
		error.value = ''
		try {
			if (documentId.value && ids.length) await assignReceiptEstimatePosition(client, documentId.value, ids, target)
			for (const row of selected) {
				row.estimatePositionId = target
				if (row.lineId) row.savedEstimatePositionId = target
			}
		} catch (cause) { error.value = cause instanceof Error ? cause.message : 'Не удалось назначить позиции сметы.' }
		finally { saving.value = false }
	}

	async function postReceipt(): Promise<void> {
		if (posting.value || posted.value) return
		if (!rowCount.value) { error.value = 'Добавьте хотя бы один материал перед проведением.'; return }
		posting.value = true
		try {
			if (!await saveDraft() || !documentId.value) return
			await postInventoryDocument(client, documentId.value)
			posted.value = true
			apiSuccess('Мы приняли все остатки по документу', 'У нас все получилось!')
		} catch (cause) {
			error.value = cause instanceof Error ? cause.message : 'Не удалось провести приход.'
			const match = /строк[аи]\s+(\d+)/i.exec(error.value)
			const row = match?.[1] ? rows.value[Number(match[1]) - 1] : undefined
			if (row) row.error = error.value
		}
		finally { posting.value = false }
	}

	onMounted(() => void initialize())
	return { warehouses, contracts, contractId, contractWarehouses, changeContract, zones: warehouseZones, units, products, productTotal, estimates, positions, warehouseId, documentNumber, documentDate, estimateVersionId, sourceFileId, importedSource, documentId, sourceFileName, rows, rowCount, selectedRows, bulkPositionId, loading, saving, posting, posted, error, estimateError, preview, previewFileName, importing, latestDraft, loadingDraft, loadLatestDraft, addRow, removeRow, addUnit, addZone, searchProducts, selectProduct, changeVersion, onFileUploaded, openImport, confirmImport, saveDraft, applyBulk, postReceipt }
}
