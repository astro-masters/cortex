<template>
	<router-view v-slot="{ Component }">
		<TransitionWrapper :Component="Component" :speed="speed" />
	</router-view>
</template>
<script lang="ts" setup>
	import TransitionWrapper from "./TransitionWrapper.vue";

	withDefaults(defineProps<{
		speed?: number | string;
	}>(), {
		speed: 0.2
	});

</script>
