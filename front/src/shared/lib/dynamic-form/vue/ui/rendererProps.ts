import type { PropType } from 'vue'
import type {
	FormFieldUi,
	FormJsonSchema,
	FormOptionsLoader,
	FormValue,
	JsonSchemaProperty,
} from '../../core'

export const formFieldRendererProps = {
	field: {
		type: Object as PropType<FormFieldUi>,
		required: true,
	},
	propertySchema: {
		type: Object as PropType<JsonSchemaProperty>,
		default: undefined,
	},
	modelValue: {
		type: null as unknown as PropType<FormValue>,
		default: undefined,
	},
	disabled: {
		type: Boolean,
		default: false,
	},
	optionsLoader: {
		type: Function as PropType<FormOptionsLoader>,
		default: undefined,
	},
	rootSchema: {
		type: Object as PropType<FormJsonSchema>,
		required: true,
	},
} as const
