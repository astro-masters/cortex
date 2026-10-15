export interface EstimateImportResource {
    id: string
    state: 'queued' | 'preview_ready' | 'publishing' | 'published' | 'failed' | string
    fileId: string
    estimateId: string | null
    contractId: string | null
    taskId: string
    rowsCount: number
    errorsCount: number
    warningsCount: number
}

export interface ContractEstimateResource {
    id: string
    contractId: string
    name: string
    currentVersionId: string
    currentVersionNumber: number
    currentVersionCreatedAt: string
}

export interface EstimatePosition {
    id: number
    versionId: string
    parentId: number | null
    sortOrder: number
    type: 'group' | 'work' | 'material' | string
    externalCode: string
    name: string
    unit: string | null
    quantity: string | null
    materialTotal: string | null
    workTotal: string | null
    total: string | null
    materialUnitPrice: string | null
    workUnitPrice: string | null
    note: string | null
}

export interface EstimateImportRow {
    id: number
    parentId: number | null
    excelRow: number
    sortOrder: number
    type: 'group' | 'work' | 'material' | string
    externalCode: string
    name: string
    unit: string | null
    quantity: string | null
    materialTotal: string | null
    workTotal: string | null
    total: string | null
    materialUnitPrice: string | null
    workUnitPrice: string | null
    executionUnitPrice: string | null
    auxiliaryMaterialsUnitPrice: string | null
    note: string | null
    accountMethod: string | null
    isNominalMaterial: boolean
    metricRate: string | null
    resolvedMetricId: string | null
    catalogProductId: string | null
    catalogProductStatus: string | null
    catalogProductReason: string | null
    catalogMetricRate: string | null
    catalogRateDecision: string | null
    catalogTargetMetricRate: string | null
}

export interface EstimateImportIssue {
    id: number
    excelRow: number | null
    columnName: string | null
    severity: 'error' | 'warning'
    code: string
    parameters: Record<string, string | number | boolean | null>
}

export interface BackgroundTaskSnapshot {
    id: string
    type: string
    state: 'queued' | 'running' | 'waiting_user' | 'succeeded' | 'failed' | string
    confirmationMode: string
    stage: string
    current: number
    total: number | null
    unit: string | null
    messageCode: string | null
    messageParameters: Record<string, string | number | boolean | null>
    errorCode: string | null
    errorMessage: string | null
    version: number
}

export interface BackgroundTaskEvent extends Omit<BackgroundTaskSnapshot, 'id' | 'type' | 'confirmationMode' | 'errorMessage'> {
    taskId: string
}

export interface TaskSubscription {
    hub: string
    topic: string
}
