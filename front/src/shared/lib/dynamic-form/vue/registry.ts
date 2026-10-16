import { markRaw, type Component } from 'vue'
import type { FormRendererRegistry } from './types'

export function createFormRendererRegistry(
	renderers: Record<string, Component>,
): FormRendererRegistry {
	return markRaw({ ...renderers })
}
