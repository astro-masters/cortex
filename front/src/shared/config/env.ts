import { z } from 'zod'

const envSchema = z.object({
  apiBaseUrl: z.url()
})

export const env = envSchema.parse({
  apiBaseUrl: import.meta.env.VITE_API_BASE_URL || 'https://api.cortex.local'
})
