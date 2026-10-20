import { z } from 'zod'
import type { DynamicFormDefinition } from './types'

const optionSchema = z.object({
	id: z.union([z.string(), z.number(), z.null()]).optional(),
	title: z.string().nullable().optional(),
	code: z.string().nullable().optional(),
}).catchall(z.unknown())

const datasourceSchema = z.object({
	url: z.string().min(1),
	queryParam: z.string().min(1).optional(),
	idKey: z.string().min(1).optional(),
	labelKey: z.string().min(1).optional(),
	minChars: z.number().int().nonnegative().optional(),
	debounceMs: z.number().int().nonnegative().optional(),
	responsePath: z.string().min(1).optional(),
})

const fieldSchema = z.object({
	name: z.string().min(1),
	widget: z.string().min(1).optional(),
	label: z.string().optional(),
	placeholder: z.string().optional(),
	help: z.string().optional(),
	disabled: z.boolean().optional(),
	items: z.array(optionSchema).optional(),
	initialItems: z.array(optionSchema).optional(),
	datasource: datasourceSchema.optional(),
	validationMessages: z.record(z.string(), z.string()).optional(),
	rendererOptions: z.record(z.string(), z.unknown()).optional(),
})

const definitionSchema = z.object({
	version: z.literal(1),
	schema: z.record(z.string(), z.unknown()),
	ui: z.object({
		fields: z.array(fieldSchema),
	}),
})

export class DynamicFormDefinitionError extends Error {
	public constructor(message: string) {
		super(message)
		this.name = 'DynamicFormDefinitionError'
	}
}

export function parseDynamicFormDefinition(input: unknown): DynamicFormDefinition {
	const result = definitionSchema.safeParse(input)

	if (!result.success) {
		throw new DynamicFormDefinitionError(`Некорректное описание формы: ${z.prettifyError(result.error)}`)
	}

	const definition = result.data as DynamicFormDefinition
	validateDefinitionRelations(definition)

	return definition
}

function validateDefinitionRelations(definition: DynamicFormDefinition): void {
	const fieldNames = new Set<string>()
	const properties = definition.schema.properties ?? {}

	for (const field of definition.ui.fields) {
		if (fieldNames.has(field.name)) {
			throw new DynamicFormDefinitionError(`Поле формы "${field.name}" объявлено повторно`)
		}

		if (!Object.hasOwn(properties, field.name)) {
			throw new DynamicFormDefinitionError(`Поле формы "${field.name}" отсутствует в JSON Schema`)
		}

		if (field.widget === 'autosuggest' && !field.datasource) {
			throw new DynamicFormDefinitionError(`Для поля "${field.name}" не указан datasource`)
		}

		fieldNames.add(field.name)
	}
}
