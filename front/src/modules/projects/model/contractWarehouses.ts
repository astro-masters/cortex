export interface ContractWarehouseDraft {
    title: string
    useContractAddress: boolean
    address: string
    latitude: string | null
    longitude: string | null
}

export function initialContractWarehouses(): ContractWarehouseDraft[] {
    return ['Основные материалы', 'Расходники', 'Инструменты'].map(title => ({
        title, useContractAddress: true, address: '', latitude: null, longitude: null,
    }))
}
