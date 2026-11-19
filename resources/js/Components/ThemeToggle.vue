<script setup>
import { computed, ref } from 'vue'
import { Moon, Sun } from 'lucide-vue-next'

const isLight = ref(document.documentElement.dataset.theme === 'light')
const label = computed(() => isLight.value ? 'Switch to dark mode' : 'Switch to light mode')

function toggle() {
    isLight.value = !isLight.value
    const theme = isLight.value ? 'light' : 'dark'
    document.documentElement.dataset.theme = theme
    document.querySelector('meta[name="theme-color"]').content =
        getComputedStyle(document.documentElement).getPropertyValue('--color-paper').trim()

    try {
        localStorage.setItem('watch-inventory-theme', theme)
    } catch {
        // The current page can still use the selected palette.
    }
}
</script>

<template>
    <button type="button" :aria-label="label" :title="label" @click="toggle"
        class="grid size-11 shrink-0 place-items-center rounded-lg border border-line text-accent hover:bg-tint">
        <component :is="isLight ? Moon : Sun" :size="18" :stroke-width="1.7" aria-hidden="true" />
    </button>
</template>
