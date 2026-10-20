import { useToast, type Toast } from '@nuxt/ui/composables/useToast'
import type { ToastProps } from '@nuxt/ui'
import { isAppApiError } from "@/shared/api";

type ToastColor = NonNullable<ToastProps['color']>

type ToastUi = Partial<Record<'root' | 'title' | 'description' | 'icon' | 'wrapper' | 'actions' | 'progress' | 'close', string>>

export interface StyledToastOptions {
    title?: string
    description?: string
    color?: ToastColor
    icon?: string
    duration?: number
    close?: Toast['close']
    class?: Toast['class']
    progress?: Toast['progress']
    ui?: ToastProps['ui']
}

/**
 * Класс	blur
 * backdrop-blur-sm	    4px
 * backdrop-blur	    8px
 * backdrop-blur-md	    12px
 * backdrop-blur-lg	    16px
 * backdrop-blur-xl	    24px
 * backdrop-blur-2xl    40px
 * backdrop-blur-3xl    64px
 * @type {{error: {root: string, title: string, description: string}, warning: {root: string, title: string, description: string}, success: {root: string, title: string, description: string}, info: {root: string, title: string, description: string}, primary: {root: string, title: string, description: string}, neutral: {root: string, title: string, description: string}}}
 */
const toastUiByColor: Partial<Record<ToastColor, ToastUi>> = {
    error: {
        root: 'bg-error/15 ring-error/30 backdrop-blur',
        title: 'text-md font-semibold text-error',
        description: 'text-sm text-error/80 font-semibold',
    },
    warning: {
        root: 'bg-warning/15 ring-warning/30 backdrop-blur',
        title: 'text-sm font-semibold text-warning',
        description: 'text-sm text-warning/80',
    },
    success: {
        root: 'bg-success/15 ring-success/30 backdrop-blur',
        title: 'text-sm font-semibold text-success',
        description: 'text-sm text-success/80',
    },
    info: {
        root: 'bg-info/15 ring-info/30 backdrop-blur',
        title: 'text-sm font-semibold text-info',
        description: 'text-sm text-info/80',
    },
    primary: {
        root: 'bg-primary/15 ring-primary/30 backdrop-blur',
        title: 'text-sm font-semibold text-primary',
        description: 'text-sm text-primary/80',
    },
    neutral: {
        root: 'bg-inverted/10 ring-inverted/20 backdrop-blur',
        title: 'text-sm font-semibold text-highlighted',
        description: 'text-sm text-muted',
    },
}

export const useStyledToast = () => {
    const toast = useToast()

    const styledOptions = (options: StyledToastOptions): ToastProps => {
        const color = options.color ?? 'primary'
        const colorUi = toastUiByColor[color as ToastColor] ?? {}

        return {
            ...options,
            ui: {
                ...colorUi,
                ...options.ui,
            },
        } as ToastProps
    }

    const add = (options: StyledToastOptions): Toast['id'] => {
        return toast.add(styledOptions(options)).id
    }

    const update = (id: Toast['id'], options: StyledToastOptions): void => {
        toast.update(id, styledOptions(options))
    }

    const remove = (id: Toast['id']): void => {
        toast.remove(id)
    }

    const apiError = (e: unknown): void => {
        if (!isAppApiError(e)) {
            throw e;
        }

        add({
            title: 'Ошибка!',
            description: e.message,
            color: 'error',
            icon: 'i-lucide-circle-x',
        });
    }

    const apiSuccess = (msg: string, title = 'Всё получилось!'): void => {
        add({
            title,
            description: msg,
            color: 'success',
            icon: 'i-lucide-circle-check',
        });
    }

    return { add, update, remove, apiError, apiSuccess }
}
