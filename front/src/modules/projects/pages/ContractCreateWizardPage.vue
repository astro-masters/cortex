<script setup lang="ts">
import { useRouter } from 'vue-router'
import ContractCreateWizard from '../ui/ContractCreateWizard.vue'

const router = useRouter()

function complete(): void {
    void router.replace({ name: 'overview' })
}
</script>

<template>
	<ContractCreateWizard @completed="complete" />
</template>
