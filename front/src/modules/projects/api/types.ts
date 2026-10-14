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
    createdAt: string
    updatedAt: string
    userCreatedId: string
    userUpdatedId: string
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
