import { acceptHMRUpdate, defineStore } from 'pinia'
import { shallowRef } from 'vue'

export const useAppShellStore = defineStore('app-shell', () => {
    const sidebarOpen = shallowRef(false)

    function toggleSidebar(): void {
        sidebarOpen.value = !sidebarOpen.value
    }

    function closeSidebar(): void {
        sidebarOpen.value = false
    }

    return { sidebarOpen, toggleSidebar, closeSidebar }
})

if (import.meta.hot) {
    import.meta.hot.accept(acceptHMRUpdate(useAppShellStore, import.meta.hot))
}
