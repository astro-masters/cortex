import { consola } from 'consola'

export const log = import.meta.env.DEV ? consola.withTag('Cortex') : console;
