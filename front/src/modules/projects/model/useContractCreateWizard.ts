import { computed, ref, shallowRef } from 'vue'
import { initialContractWarehouses } from './contractWarehouses'
import { createDynamicFormValidator, createInitialFormState, type DynamicFormResponse, type FormState } from '../../../shared/lib/dynamic-form/core'
import { useApiClient } from '../../../shared/api/vue'
import { isAppApiError } from '../../../shared/api/core'
import { mapValidationErrorsToFormErrors } from '../../../shared/api/vue/useFormApi'
import {
    type ContractResource,
    createContract,
    createCustomer,
    createRequisite,
    createResponsibleUser,
    type CustomerRequisitesFormResponse,
    type CustomerResource,
    formStateToContractPayload,
    loadContracts,
    loadCustomerRequisitesForm,
    loadCustomers,
    loadDynamicForm,
    searchUsers,
    updateContract,
    updateRequisite,
    type UserResource,
} from '../api'

const requisiteTypes = ['inn', 'ogrn', 'bank', 'bik', 'settlement_account', 'correspondent_account']

type PendingWrite =
    | { kind: 'customer'; title: string; checked: boolean }
    | { kind: 'requisite'; type: string; value: string; checked: boolean }
    | { kind: 'contract'; number: string; customerId: string; knownContractIds: string[]; checked: boolean }
    | { kind: 'responsible'; email: string; checked: boolean }

export function useContractCreateWizard() {
    const client = useApiClient()
    const activeStep = ref(0)
    const completedSteps = ref([false, false, false, false])
    const contractForm = shallowRef<DynamicFormResponse | null>(null)
    const customerForm = shallowRef<DynamicFormResponse | null>(null)
    const requisiteForm = shallowRef<CustomerRequisitesFormResponse | null>(null)
    const responsibleForm = shallowRef<DynamicFormResponse | null>(null)
    const warehouses = ref(initialContractWarehouses())
    const contractState = ref<FormState>({ number: '', description: '', address: '' })
    const contractCoordinates = ref<{ latitude: string | null; longitude: string | null }>({ latitude: null, longitude: null })
    const customerState = ref<FormState>({ title: '' })
    const requisiteState = ref<FormState>({})
    const requisiteInitialState = ref<FormState>({})
    const responsibleState = ref<FormState>({})
    const customers = ref<CustomerResource[]>([])
    const existingCustomerId = ref('')
    const createCustomerMode = ref(true)
    const customerId = ref<string | null>(null)
    const savedRequisiteIdsByType = ref<Record<string, string>>({})
    const responsibleId = ref<string | null>(null)
    const selectedResponsibleId = ref('')
    const createResponsibleMode = ref(false)
    const contract = shallowRef<ContractResource | null>(null)
    const loading = ref(false)
    const saving = ref(false)
    const stepTwoSaved = ref(false)
    const error = ref('')
    const fieldErrors = ref<Record<string, string>>({})
    const pendingWrite = ref<PendingWrite | null>(null)
    const isReady = computed(() => contractForm.value !== null && customerForm.value !== null)

    async function load(): Promise<void> {
        loading.value = true
        error.value = ''
        try {
            const [contractDefinition, customerDefinition, requisiteDefinition] = await Promise.all([
                loadDynamicForm(client, 'project.contracts'),
                loadDynamicForm(client, 'project.customers'),
                loadCustomerRequisitesForm(client).catch(() => null),
            ])
            contractForm.value = contractDefinition
            customerForm.value = customerDefinition
            requisiteForm.value = requisiteDefinition
            customers.value = await loadCustomers(client).catch(() => [])
        } catch (cause) {
            error.value = cause instanceof Error ? cause.message : 'Не удалось загрузить формы договора.'
        } finally {
            loading.value = false
        }
    }

    async function selectCustomer(id: string): Promise<void> {
        existingCustomerId.value = id
        customerId.value = id || null
        savedRequisiteIdsByType.value = {}
        requisiteState.value = {}
        requisiteInitialState.value = {}
        if (!id) return

        try {
            const form = await loadCustomerRequisitesForm(client, id)
            requisiteForm.value = form
            savedRequisiteIdsByType.value = form.savedRequisiteIdsByType ?? {}
            requisiteState.value = { ...form.data }
            requisiteInitialState.value = { ...form.data }
        } catch (cause) {
            error.value = cause instanceof Error ? cause.message : 'Не удалось загрузить реквизиты заказчика.'
        }
    }

    function setCreateCustomerMode(value: boolean): void {
        createCustomerMode.value = value
        if (value) {
            existingCustomerId.value = ''
            customerId.value = null
            customerState.value = { title: '' }
            requisiteState.value = {}
            requisiteInitialState.value = {}
            savedRequisiteIdsByType.value = {}
            if (requisiteForm.value) {
                requisiteState.value = createInitialFormState(requisiteForm.value.definition)
            }
        }
    }

    async function loadResponsibleDefinition(): Promise<void> {
        if (responsibleForm.value) return
        responsibleForm.value = await loadDynamicForm(client, 'identity.responsible_users')
        responsibleState.value = createInitialFormState(responsibleForm.value.definition)
    }

    function valid(form: DynamicFormResponse | null, state: FormState): boolean {
        if (!form) return false
        const errors = createDynamicFormValidator(form.definition.schema, form.definition.ui.fields)(state)
        fieldErrors.value = Object.fromEntries(errors.map(item => [item.name, item.message]))
        return errors.length === 0
    }

    async function saveStepTwo(): Promise<boolean> {
        if (saving.value || pendingWrite.value || !contractForm.value || !customerForm.value) return false
        error.value = ''
        fieldErrors.value = {}
        if (!valid(contractForm.value, contractState.value)) return false
        if (createCustomerMode.value && !valid(customerForm.value, customerState.value)) return false
        if (!createCustomerMode.value && !existingCustomerId.value && !customerId.value) {
            error.value = 'Выберите заказчика.'
            return false
        }

        saving.value = true
        let currentWrite: PendingWrite | null = null
        try {
            if (!customerId.value) {
                const title = stringValue(customerState.value.title).trim()
                currentWrite = { kind: 'customer', title, checked: false }
                const createdCustomer = await createCustomer(client, title)
                currentWrite = null
                customerId.value = createdCustomer.id
                existingCustomerId.value = createdCustomer.id
                customers.value = [createdCustomer, ...customers.value]
            }

            if (createCustomerMode.value) {
                await saveRequisites(customerId.value, write => { currentWrite = write })
                currentWrite = null
            }
            const payload = formStateToContractPayload(contractState.value, customerId.value, null, contractCoordinates.value)
            if (contract.value) {
                contract.value = await updateContract(client, contract.value.id, payload)
            } else {
                const knownContractIds = new Set((await loadContracts(client)).map(item => item.id))
                currentWrite = {
                    kind: 'contract',
                    number: payload.number,
                    customerId: customerId.value,
                    knownContractIds: [...knownContractIds],
                    checked: false,
                }
                payload.warehouses = warehouses.value.map(warehouse => ({
                    title: warehouse.title.trim(),
                    address: warehouse.useContractAddress ? payload.address : warehouse.address.trim(),
                    latitude: warehouse.useContractAddress ? payload.latitude : warehouse.latitude,
                    longitude: warehouse.useContractAddress ? payload.longitude : warehouse.longitude,
                }))
                contract.value = await createContract(client, payload)
                currentWrite = null
            }

            completedSteps.value[0] = true
            stepTwoSaved.value = true
            return true
        } catch (cause) {
            error.value = cause instanceof Error ? cause.message : 'Не удалось сохранить данные договора.'
            if (isAmbiguousWrite(cause) && currentWrite) {
                pendingWrite.value = currentWrite
                error.value = 'Не удалось подтвердить результат запроса. Проверьте реестр перед повторным сохранением.'
            }
            if (isAppApiError(cause)) fieldErrors.value = mapValidationErrorsToFormErrors(cause.validation)
            return false
        } finally {
            saving.value = false
        }
    }

    function completeStepTwo(): boolean {
        if (!stepTwoSaved.value || !contract.value) return false
        completedSteps.value[1] = true
        activeStep.value = 2
        return true
    }

    async function saveRequisites(id: string, setCurrentWrite: (write: PendingWrite | null) => void): Promise<void> {
        for (const type of requisiteTypes) {
            const value = stringValue(requisiteState.value[type]).trim()
            if (!value) continue
            if (savedRequisiteIdsByType.value[type]) {
                if (value !== stringValue(requisiteInitialState.value[type])) {
                    await updateRequisite(client, id, savedRequisiteIdsByType.value[type], value)
                    requisiteInitialState.value[type] = value
                }
                continue
            }

            setCurrentWrite({ kind: 'requisite', type, value, checked: false })
            const created = await createRequisite(client, id, type, value)
            setCurrentWrite(null)
            savedRequisiteIdsByType.value[type] = created.id
            requisiteInitialState.value[type] = value
        }
    }

    async function saveStepThree(): Promise<boolean> {
        if (saving.value || pendingWrite.value || !contract.value || !contractForm.value || !customerId.value) return false
        error.value = ''
        fieldErrors.value = {}
        if (createResponsibleMode.value && !valid(responsibleForm.value, responsibleState.value)) return false
        if (!createResponsibleMode.value && !selectedResponsibleId.value && !responsibleId.value) {
            error.value = 'Выберите ответственного.'
            return false
        }

        saving.value = true
        let currentWrite: PendingWrite | null = null
        try {
            if (createResponsibleMode.value) {
                if (!responsibleId.value) {
                    const payload = {
                        email: stringValue(responsibleState.value.email).trim(),
                        phone: stringValue(responsibleState.value.phone).trim(),
                        fio: stringValue(responsibleState.value.fio).trim(),
                        workPosition: stringValue(responsibleState.value.workPosition).trim(),
                        roles: Array.isArray(responsibleState.value.roles)
                            ? responsibleState.value.roles.filter((role): role is string => typeof role === 'string')
                            : [],
                    }
                    currentWrite = { kind: 'responsible', email: payload.email, checked: false }
                    const created: UserResource = await createResponsibleUser(client, payload)
                    currentWrite = null
                    responsibleId.value = created.id
                }
            } else {
                responsibleId.value = selectedResponsibleId.value
            }

            contract.value = await updateContract(client, contract.value.id,
                formStateToContractPayload(contractState.value, customerId.value, responsibleId.value, contractCoordinates.value),
            )
            completedSteps.value[2] = true
            activeStep.value = 3
            return true
        } catch (cause) {
            error.value = cause instanceof Error ? cause.message : 'Не удалось назначить ответственного.'
            if (isAmbiguousWrite(cause) && currentWrite) {
                pendingWrite.value = currentWrite
                error.value = 'Не удалось подтвердить создание пользователя. Проверьте реестр перед повтором.'
            }
            if (isAppApiError(cause)) fieldErrors.value = mapValidationErrorsToFormErrors(cause.validation)
            return false
        } finally {
            saving.value = false
        }
    }

    async function checkPendingWrite(): Promise<void> {
        const write = pendingWrite.value
        if (!write) return
        saving.value = true
        error.value = ''
        try {
            if (write.kind === 'customer') {
                const refreshed = await loadCustomers(client)
                const previousIds = new Set(customers.value.map(item => item.id))
                const matches = refreshed.filter(item => item.title === write.title && !previousIds.has(item.id))
                customers.value = refreshed
                if (matches.length === 1) {
                    customerId.value = matches[0]!.id
                    existingCustomerId.value = matches[0]!.id
                    pendingWrite.value = null
                    error.value = 'Заказчик найден в реестре. Продолжите сохранение договора.'
                    return
                }
            } else if (write.kind === 'requisite' && customerId.value) {
                const refreshed = await loadCustomerRequisitesForm(client, customerId.value)
                const savedId = refreshed.savedRequisiteIdsByType?.[write.type]
                if (savedId && stringValue(refreshed.data[write.type]).trim() === write.value) {
                    savedRequisiteIdsByType.value[write.type] = savedId
                    requisiteInitialState.value[write.type] = write.value
                    pendingWrite.value = null
                    error.value = 'Реквизит найден. Продолжите сохранение договора.'
                    return
                }
            } else if (write.kind === 'contract') {
                const refreshed = await loadContracts(client)
                const matches = refreshed.filter(item =>
                    item.number === write.number && item.customerId === write.customerId && !write.knownContractIds.includes(item.id),
                )
                if (matches.length === 1) {
                    contract.value = matches[0]!
                    stepTwoSaved.value = true
                    completedSteps.value[0] = true
                    pendingWrite.value = null
                    error.value = 'Договор найден в реестре. Продолжите мастер.'
                    return
                }
            } else if (write.kind === 'responsible') {
                const refreshed = await searchUsers(client, write.email)
                const matches = refreshed.filter(item => item.email.toLowerCase() === write.email.toLowerCase())
                if (matches.length === 1) {
                    responsibleId.value = matches[0]!.id
                    pendingWrite.value = null
                    error.value = 'Пользователь найден в реестре. Продолжите сохранение назначения.'
                    return
                }
            }

            pendingWrite.value = { ...write, checked: true } as PendingWrite
            error.value = 'Созданная сущность не найдена в текущей выдаче. Сверьте реестр полностью; только после этого разрешайте повтор.'
        } catch (cause) {
            error.value = cause instanceof Error ? cause.message : 'Не удалось проверить реестр.'
        } finally {
            saving.value = false
        }
    }

    function allowPendingRetry(): void {
        pendingWrite.value = null
        error.value = ''
        if (activeStep.value === 1) void saveStepTwo()
        else if (activeStep.value === 2) void saveStepThree()
    }

    function setCreateResponsibleMode(value: boolean): void {
        createResponsibleMode.value = value
        if (value && !responsibleId.value) selectedResponsibleId.value = ''
        if (!value) responsibleId.value = null
    }

    function setSelectedResponsible(id: string): void {
        selectedResponsibleId.value = id
        responsibleId.value = id || null
    }

    function complete(): void {
        completedSteps.value[3] = true
    }

    function reset(): void {
        activeStep.value = 0
        completedSteps.value = [false, false, false, false]
        contractState.value = { number: '', description: '', address: '' }
        warehouses.value = initialContractWarehouses()
        contractCoordinates.value = { latitude: null, longitude: null }
        customerState.value = { title: '' }
        requisiteState.value = {}
        requisiteInitialState.value = {}
        responsibleState.value = {}
        existingCustomerId.value = ''
        customerId.value = null
        savedRequisiteIdsByType.value = {}
        responsibleId.value = null
        selectedResponsibleId.value = ''
        contract.value = null
        stepTwoSaved.value = false
        pendingWrite.value = null
        error.value = ''
        fieldErrors.value = {}
        createCustomerMode.value = true
        createResponsibleMode.value = false
    }

    function stringValue(value: FormState[string]): string {
        return typeof value === 'string' ? value : ''
    }

    return {
        activeStep, completedSteps, contractForm, customerForm, requisiteForm, responsibleForm,
        contractState, contractCoordinates, warehouses, customerState, requisiteState, responsibleState, customers,
        existingCustomerId, createCustomerMode, customerId, savedRequisiteIdsByType,
        responsibleId, selectedResponsibleId, createResponsibleMode, contract,
        loading, saving, stepTwoSaved, error, fieldErrors, pendingWrite, isReady,
        load, selectCustomer, setCreateCustomerMode, loadResponsibleDefinition,
        saveStepTwo, completeStepTwo, saveStepThree, checkPendingWrite, allowPendingRetry, setCreateResponsibleMode, setSelectedResponsible, complete, reset,
    }
}

function isAmbiguousWrite(error: unknown): boolean {
    return isAppApiError(error) && (error.type === 'network' || error.type === 'timeout')
}
