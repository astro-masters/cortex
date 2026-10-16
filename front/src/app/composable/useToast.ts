import { ref } from 'vue'

const activeToast = ref<string>('')
let timer: ReturnType<typeof setTimeout> | null = null

export function useToast() {
    const showToast = (message: string, duration = 2200): void => {
        activeToast.value = message
        if (timer) {
            clearTimeout(timer)
        }
        timer = setTimeout(() => {
            activeToast.value = ''
        }, duration)
    }

    return { activeToast, showToast }
}
