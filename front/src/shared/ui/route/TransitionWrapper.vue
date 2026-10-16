<template>
	<transition name="custom-classes-transition" mode="out-in" :appear="isMounted"
		enter-active-class="fade-in-up-enter-active"
		leave-active-class="animated fadeOut"
	>
		<component :is="Component" v-bind="$attrs" :style="componentStyle" />
	</transition>
</template>

<script setup lang="ts">
	import { computed, onMounted, ref, type Component } from "vue";

	defineOptions({ inheritAttrs: false });

	const props = withDefaults(defineProps<{
		Component: Component;
		speed?: number | string | undefined;
	}>(), {
		speed: 0.2
	});

	const isMounted = ref(false);
	const speedCompile = computed(() => `${props.speed || 0.2}s`);
	const componentStyle = computed(() => ({
		'--transition-wrapper-speed': speedCompile.value,
	}));

	onMounted(() => {
		isMounted.value = true;
	});

</script>

<style scoped lang="scss">
	.fade-in-up-enter-active {
		animation-name: slideDown;
		animation-duration: var(--transition-wrapper-speed, 0.2s);
		animation-timing-function: linear;
		visibility: visible !important;
	}

	@keyframes slideDown {
		0% {
			transform: translateY(4%);
			opacity: 0;
		}
		100% {
			transform: translateY(0%);
			opacity: 1;
		}
	}
</style>
