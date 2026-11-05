export interface ContractResource {
    id: string
    number: string
    customerId: string
    customerTitle: string
    address: string
    description: string | null
    latitude: string | null
    longitude: string | null
    responsibleId: string
    responsibleName: string
    createdAt: string
    updatedAt: string
    userCreatedId: string
    userUpdatedId: string
    status: 'active' | 'completed'
    completedAt: string | null
}

export interface CustomerResource {
    id: string
    title: string
    createdAt: string
    updatedAt: string
    userCreatedId: string
    userUpdatedId: string
}

export interface CustomerRequisiteResource {
    id: string
    customerId: string
    type: string
    value: string
}

export interface FileResource {
    id: string
    originalName: string
    mediaType: string
    size: number
    checksumSha256: string
    uploadedById: string
    createdAt: string
}

export interface ContractDocumentResource {
    id: string
    contractId: string
    fileId: string
    fileName: string
    mediaType: string
    createdAt: string
    attachedById: string
    attachedByName: string
    category: 'contract' | 'estimate' | 'act' | 'invoice' | 'other'
    size: number
}

export interface ContractOverviewResource {
    id: string
    estimateVersionId: string | null
    estimateVersionNumber: number | null
    positionCount: number
    plannedWorkCount: number
    warehouseCount: number
    documentCount: number
    recentDocuments: ContractDocumentResource[]
}

export interface CustomerProfileResource {
    id: string
    title: string
    inn: string | null
    kpp: string | null
    ogrn: string | null
    legalAddress: string | null
    contactName: string | null
    phone: string | null
    email: string | null
}

export interface WorkResource {
    id: string
    title: string
    plannedQuantity: string
    metricTitle: string
    status: string
    positionNumber: string
    note: string | null
}

export interface UserResource {
    id: string
    email: string
    phone: string
    fio: string
    workPosition: string
    status: string
    roles: string[]
    permissions: string[]
    lastLoginAt: string | null
    createdAt: string
    updatedAt: string
}
