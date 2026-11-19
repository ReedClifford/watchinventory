<script setup>
import { computed, ref } from 'vue'
import { BookOpen, Download, Watch, X } from 'lucide-vue-next'

const props = defineProps({ watches: Array, csrfToken: String })
const dialog = ref()
const selected = ref([])
const downloading = ref(false)
const feedback = ref('')
const error = ref('')
const available = computed(() => props.watches.filter(watch => watch.status === 'on_hand'))
const allSelected = computed(() => available.value.length > 0 && selected.value.length === available.value.length)
const money = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' })

function open() {
    selected.value = []
    feedback.value = ''
    error.value = ''
    dialog.value.showModal()
}

function toggleAll() {
    selected.value = allSelected.value ? [] : available.value.map(watch => watch.id)
}

async function download() {
    if (!selected.value.length || downloading.value) return

    downloading.value = true
    feedback.value = ''
    error.value = ''

    try {
        const response = await fetch('/watches/catalog', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': props.csrfToken,
            },
            body: JSON.stringify({ watch_ids: selected.value }),
        })

        if (!response.ok || !response.headers.get('Content-Type')?.includes('application/pdf')) {
            if (response.status === 422) {
                const body = await response.json()
                throw new Error(body.errors?.watch_ids?.[0] ?? 'Please check the selected watches.')
            }
            if (response.status === 401 || response.status === 419) {
                throw new Error('Your session has expired. Refresh the page and sign in again.')
            }
            throw new Error('The catalog could not be downloaded. Please try again.')
        }

        const url = URL.createObjectURL(await response.blob())
        const link = document.createElement('a')
        link.href = url
        link.download = response.headers.get('Content-Disposition')?.match(/filename="?([^";]+)/)?.[1] ?? 'reseller-catalog.pdf'
        document.body.append(link)
        link.click()
        link.remove()
        setTimeout(() => URL.revokeObjectURL(url), 30000)
        feedback.value = 'Catalog downloaded.'
    } catch (failure) {
        error.value = failure instanceof TypeError ? 'Check your connection and try again.' : failure.message
    } finally {
        downloading.value = false
    }
}
</script>

<template>
    <button type="button" @click="open" class="inline-flex min-h-11 grow items-center justify-center gap-2 rounded-lg border border-line bg-surface px-3 text-sm font-semibold hover:bg-tint sm:px-4">
        <BookOpen :size="17" aria-hidden="true" /> Reseller catalog
    </button>

    <dialog ref="dialog" aria-labelledby="catalog-title" @cancel="downloading && $event.preventDefault()"
        class="fixed inset-0 m-0 h-dvh max-h-none w-full max-w-none bg-surface text-ink sm:m-auto sm:h-[min(660px,90dvh)] sm:max-w-xl sm:rounded-2xl">
        <div class="flex h-full flex-col">
            <header class="flex shrink-0 items-start justify-between gap-2 border-b border-line px-5 py-4">
                <div>
                    <h2 id="catalog-title" class="text-xl font-semibold tracking-tight">Reseller catalog</h2>
                    <p class="mt-1 text-sm text-muted">Choose on-hand watches to include in your PDF.</p>
                </div>
                <button type="button" @click="dialog.close()" :disabled="downloading" aria-label="Close catalog"
                    class="grid size-11 shrink-0 place-items-center rounded-lg hover:bg-paper"><X :size="21" aria-hidden="true" /></button>
            </header>
            <div v-if="available.length" class="flex shrink-0 items-center justify-between gap-2 px-5 py-2">
                <span class="text-sm text-muted" aria-live="polite">{{ selected.length }} of {{ available.length }} selected</span>
                <button type="button" @click="toggleAll" :disabled="downloading" class="min-h-11 rounded-lg px-2 text-sm font-semibold text-accent hover:bg-tint">{{ allSelected ? 'Clear selection' : 'Select all' }}</button>
            </div>
            <div class="min-h-0 flex-1 overflow-y-auto px-5 pb-4">
                <p v-if="!available.length" class="rounded-xl border border-line bg-paper p-4 text-muted">There are no on-hand watches to include yet.</p>
                <ul v-else class="grid gap-2">
                    <li v-for="watch in available" :key="watch.id">
                        <label class="flex min-h-16 cursor-pointer items-center gap-3 rounded-lg border border-line bg-paper p-2.5 hover:border-accent">
                            <input v-model="selected" type="checkbox" :value="watch.id" :disabled="downloading" class="size-5 shrink-0 accent-accent" />
                            <img v-if="watch.photo_url" :src="watch.photo_url" alt="" loading="lazy" class="size-11 shrink-0 rounded-md object-cover" />
                            <span v-else class="grid size-11 shrink-0 place-items-center rounded-md bg-tint text-accent"><Watch :size="19" aria-hidden="true" /></span>
                            <span class="min-w-0 flex-1 wrap-anywhere">
                                <span class="block font-semibold">{{ watch.name }}</span>
                                <span class="block text-sm text-muted">{{ watch.brand }} · {{ money.format(watch.reseller_price) }}</span>
                                <span v-if="watch.serial" class="block font-mono text-xs text-muted">{{ watch.serial }}</span>
                            </span>
                        </label>
                    </li>
                </ul>
            </div>
            <footer class="shrink-0 border-t border-line px-5 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                <p v-if="error" role="alert" class="mb-2 text-sm text-danger">{{ error }}</p>
                <p v-if="feedback" role="status" class="mb-2 text-sm text-accent">{{ feedback }}</p>
                <button type="button" @click="download" :disabled="!selected.length || downloading" :aria-busy="downloading"
                    class="flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-accent px-4 font-semibold text-on-accent hover:bg-accent-hover disabled:cursor-default">
                    <Download :size="18" aria-hidden="true" /> {{ downloading ? 'Preparing PDF…' : 'Download catalog PDF' }}
                </button>
            </footer>
        </div>
    </dialog>
</template>
