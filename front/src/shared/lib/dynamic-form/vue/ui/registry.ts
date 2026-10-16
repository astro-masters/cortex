import { createFormRendererRegistry } from '../registry'
import AutosuggestFieldRenderer from './AutosuggestFieldRenderer.vue'
import CheckboxFieldRenderer from './CheckboxFieldRenderer.vue'
import ChoiceFieldRenderer from './ChoiceFieldRenderer.vue'
import DateTimeFieldRenderer from './DateTimeFieldRenderer.vue'
import NumberFieldRenderer from './NumberFieldRenderer.vue'
import TextareaFieldRenderer from './TextareaFieldRenderer.vue'
import TextFieldRenderer from './TextFieldRenderer.vue'

export const nuxtUiFormRenderers = createFormRendererRegistry({
	text: TextFieldRenderer,
	textarea: TextareaFieldRenderer,
	number: NumberFieldRenderer,
	checkbox: CheckboxFieldRenderer,
	select: ChoiceFieldRenderer,
	multiselect: ChoiceFieldRenderer,
	autosuggest: AutosuggestFieldRenderer,
	datetime: DateTimeFieldRenderer,
})
