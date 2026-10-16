import type { RouteMiddleware } from '@/app/router/middleware'
import { loadContracts, type ContractResource } from '../../../projects/api'

declare module 'vue-router' {
    interface RouteMeta {
        contracts?: ContractResource[]
        contractsResolved?: boolean
        contractsLoadFailed?: boolean
    }
}

export const contractRegistryMiddleware: RouteMiddleware = async (_from, to, _pinia, client) => {
    try {
        const contracts = await loadContracts(client)

        if (contracts.length === 0) {
            return { name: 'contract-create-wizard' }
        }

        to.meta.contracts = contracts
        to.meta.contractsResolved = true
    } catch {
        to.meta.contracts = undefined
        to.meta.contractsResolved = true
        to.meta.contractsLoadFailed = true
    }

    return true
}
