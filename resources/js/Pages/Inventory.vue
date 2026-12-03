<script setup>
import { computed, nextTick, ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { Watch, Plus, Search, Package, Truck, X, Check, ImagePlus, Bookmark, FileText, LogIn, LogOut, ShieldCheck, Eye, ZoomIn } from 'lucide-vue-next'
import WatchActions from './WatchActions.vue'
import ThemeToggle from '../Components/ThemeToggle.vue'
import ResellerCatalog from '../Components/ResellerCatalog.vue'

const props = defineProps({ watches: Array, saved: String, canManage: Boolean, signedIn: Boolean, catalogCsrfToken: String })
const tabs = [
    { key: 'on_hand', label: 'On hand', icon: Package },
    { key: 'in_transit', label: 'In transit', icon: Truck },
    { key: 'reserved', label: 'Reserved', icon: Bookmark },
    { key: 'sold', label: 'Sold', icon: Check },
]
const tab = ref('on_hand')
const query = ref('')
const dialog = ref()
const photoDialog = ref()
const previewWatch = ref(null)
const previewState = ref('loading')
const editing = ref(null)
const photoInput = ref()
const photoError = ref('')
const form = useForm({ brand: '', name: '', serial: '', rfid: '', reseller_price: '', status: 'on_hand', eta: '', photo: null, reserved_by: '', buyer_name: '', owner_name: '', remarks: '', reference_number: '' })
const maxPhotoBytes = 20 * 1024 * 1024
const photoSize = computed(() => form.photo ? (form.photo.size / 1024 / 1024).toFixed(1) : '')
const fields = [
    { key: 'brand', label: 'Brand', placeholder: 'Tissot', max: 80 },
    { key: 'name', label: 'Watch name', placeholder: 'PRX', max: 100 },
    { key: 'serial', label: 'Serial number', placeholder: 'Enter serial number', max: 100, optional: true },
    { key: 'rfid', label: 'RFID', placeholder: 'Enter RFID tag', max: 100, optional: true },
    { key: 'reference_number', label: 'Reference number', placeholder: 'Enter reference number', max: 100, optional: true },
]
const counts = computed(() => Object.fromEntries(tabs.map(item => [
    item.key, props.watches.filter(watch => watch.status === item.key).length,
])))
const canAdd = computed(() => props.canManage && ['on_hand', 'in_transit'].includes(tab.value))
const activeTab = computed(() => tabs.find(item => item.key === tab.value))
const rows = computed(() => {
    const term = query.value.trim().toLowerCase()
    return props.watches.filter(watch => watch.status === tab.value &&
        [watch.brand, watch.name, watch.serial, watch.rfid, watch.reference_number].some(value => value?.toLowerCase().includes(term)))
})
const money = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' })
const dates = new Intl.DateTimeFormat('en-PH', { dateStyle: 'medium', timeZone: 'UTC' })
const eta = value => value ? dates.format(new Date(value)) : '—'
const inputClass = 'mt-1.5 min-h-12 w-full rounded-xl border border-control bg-paper px-3 text-base focus:border-accent'
async function openPhoto(watch) {
    previewState.value = 'loading'
    previewWatch.value = watch
    await nextTick()
    if (!photoDialog.value.open) photoDialog.value.showModal()
}

function openForm(watch = null) {
    editing.value = watch
    form.reset()
    form.clearErrors()
    photoError.value = ''
    dialog.value.querySelector('form').reset()
    form.status = watch?.status ?? (tab.value === 'in_transit' ? 'in_transit' : 'on_hand')
    if (watch) {
        for (const field of fields) form[field.key] = watch[field.key] ?? ''
        form.reseller_price = watch.reseller_price
        form.eta = watch.eta ?? ''
        form.reserved_by = watch.reserved_by ?? ''
        form.buyer_name = watch.buyer_name ?? ''
        form.owner_name = watch.owner_name ?? ''
        form.remarks = watch.remarks ?? ''
    }
    dialog.value.showModal()
}
function selectPhoto(event) {
    const file = event.target.files[0] ?? null
    form.clearErrors('photo')
    form.photo = file
    photoError.value = file?.size > maxPhotoBytes ? 'Choose a photo that is 20 MB or smaller.' : ''
}
function clearPhoto() {
    photoInput.value.value = ''
    form.photo = null
    form.clearErrors('photo')
    photoError.value = ''
}
function save() {
    if (photoError.value || form.processing) return

    const id = editing.value?.id
    form.transform(data => id ? { ...data, from_status: editing.value.status, _method: 'PATCH' } : data).post(id ? '/watches/' + id : '/watches', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            tab.value = form.status
            query.value = ''
            dialog.value.close()
        },
        onError: () => dialog.value.querySelector('[aria-invalid="true"]')?.focus(),
    })
}
</script>

<template>
    <Head title="Watch Inventory" />
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex max-w-7xl items-center gap-2.5 px-4 py-3 sm:gap-3 sm:px-8">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-tint text-accent sm:size-10"><Watch :size="20" :stroke-width="1.6" aria-hidden="true" /></span>
            <span class="flex-1 text-base font-semibold tracking-tight sm:text-lg">Watch Inventory</span>
            <ThemeToggle />
            <Link v-if="signedIn" href="/logout" method="post" as="button" class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-muted hover:bg-paper">
                <LogOut :size="16" aria-hidden="true" /> Sign out
            </Link>
            <Link v-else href="/login" class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-lg border border-line px-3 text-sm font-semibold hover:bg-paper sm:px-4">
                <LogIn :size="16" aria-hidden="true" /> Sign in
            </Link>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-7 sm:px-8 sm:py-12">
        <div class="mb-6 flex flex-col gap-4 sm:mb-8 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="mb-2 inline-flex items-center gap-1.5 text-sm font-medium text-muted">
                    <component :is="canManage ? ShieldCheck : Eye" :size="15" aria-hidden="true" /> {{ canManage ? 'Admin access' : 'View only' }}
                </span>
                <h1 class="display-title text-[2.65rem] leading-none font-semibold sm:text-6xl">Inventory</h1>
            </div>
            <div v-if="canManage" class="flex flex-wrap gap-2">
                <a href="/watches/report" class="inline-flex min-h-11 grow items-center justify-center gap-2 rounded-lg border border-line bg-surface px-3 text-sm font-semibold hover:bg-tint sm:px-4"><FileText :size="17" /> Export PDF</a>
                <ResellerCatalog :watches="watches" :csrf-token="catalogCsrfToken" />
                <button type="button" @click="openForm()" class="inline-flex min-h-11 grow items-center justify-center gap-2 rounded-lg bg-accent px-3 text-sm font-semibold text-on-accent hover:bg-accent-hover sm:px-4">
                    <Plus :size="19" /> Add watch
                </button>
            </div>
        </div>
        <p v-if="saved" role="status" class="mb-4 flex items-center gap-2 rounded-xl bg-tint px-4 py-3 text-accent"><Check :size="18" /> {{ saved }}</p>

        <nav aria-label="Stock status" class="mb-5 grid grid-cols-2 gap-2 sm:mb-7 sm:grid-cols-4 sm:gap-3">
            <button v-for="item in tabs" :key="item.key" type="button" @click="tab = item.key"
                :aria-pressed="tab === item.key"
                class="flex min-h-[4.5rem] min-w-0 flex-col justify-between gap-2 rounded-xl border px-3 py-2.5 text-left transition-colors sm:min-h-24 sm:px-4 sm:py-3"
                :class="tab === item.key ? 'border-accent bg-tint text-ink' : 'border-line bg-surface hover:border-accent/60 hover:bg-tint/40'">
                <span class="flex w-full items-center justify-between gap-1.5 text-sm leading-tight font-medium">
                    {{ item.label }}
                    <component :is="item.icon" :size="17" :stroke-width="1.65" aria-hidden="true" class="shrink-0 text-accent" />
                </span>
                <span class="display-title text-2xl leading-none font-semibold tabular-nums sm:text-[2rem]">{{ counts[item.key] }}</span>
            </button>
        </nav>

        <section aria-label="Inventory records" class="overflow-hidden rounded-xl border border-line bg-surface">
            <div class="flex flex-col gap-3 border-b border-line p-3.5 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                <div class="px-1">
                    <h2 class="text-xl leading-tight font-semibold tracking-tight">{{ activeTab.label }}</h2>
                    <p class="text-sm text-muted">{{ rows.length }} {{ rows.length === 1 ? 'watch' : 'watches' }}{{ query.trim() ? ' found' : '' }}</p>
                </div>
                <div class="relative sm:w-72">
                    <Search :size="18" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted" />
                    <input v-model="query" type="search" aria-label="Search watches" placeholder="Search inventory" class="min-h-11 w-full rounded-lg border border-control bg-paper pr-3 pl-10 text-base" />
                </div>
            </div>

            <div v-if="!rows.length" class="grid justify-items-center px-5 py-12 text-center sm:py-20">
                <span class="mb-4 grid size-14 place-items-center rounded-2xl bg-tint text-accent"><component :is="query.trim() ? Search : activeTab.icon" :size="24" /></span>
                <h3 class="text-xl font-semibold">{{ query.trim() ? 'No matching watches' : 'No watches here yet' }}</h3>
                <p v-if="query.trim() || canAdd" class="mt-1 text-muted">{{ query.trim() ? (signedIn ? 'Try a different name, brand, serial number, or RFID.' : 'Try a different watch name or brand.') : 'Add a watch to start tracking it here.' }}</p>
                <button v-if="query.trim()" type="button" @click="query = ''" class="mt-3 min-h-11 px-4 font-semibold text-accent underline">Clear search</button>
                <button v-else-if="canAdd" type="button" @click="openForm()" class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-xl border border-line px-4 font-semibold text-accent hover:bg-tint"><Plus :size="17" /> Add watch</button>
            </div>

            <table v-else-if="signedIn" class="hidden w-full table-fixed text-left lg:table">
                <thead class="bg-paper text-sm text-muted [&_th]:font-medium">
                    <tr><th scope="col" class="w-[25%] px-5 py-3">Watch</th><th scope="col" class="px-4 py-3">Serial number</th><th scope="col" class="px-4 py-3">RFID</th><th scope="col" class="px-4 py-3 text-right">Reseller price</th><th v-if="tab === 'in_transit'" scope="col" class="px-4 py-3">ETA</th><th v-if="canManage" scope="col" class="w-[24%] px-4 py-3">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="watch in rows" :key="watch.id" class="hover:bg-paper/50">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <button v-if="watch.photo_url" type="button" @click="openPhoto(watch)" :aria-label="'Enlarge photo of ' + watch.name"
                                    class="relative size-12 shrink-0 cursor-zoom-in overflow-hidden rounded-lg bg-paper hover:ring-2 hover:ring-accent">
                                    <img :src="watch.photo_url" alt="" loading="lazy" class="size-full object-cover" />
                                    <ZoomIn :size="18" aria-hidden="true" class="absolute right-0.5 bottom-0.5 rounded bg-black/75 p-0.5 text-white" />
                                </button>
                                <span v-else class="grid size-12 shrink-0 place-items-center rounded-lg bg-tint text-accent"><Watch :size="20" /></span>
                                <div class="min-w-0 wrap-anywhere">
                                    <p class="font-semibold">{{ watch.name }}</p>
                                    <p class="text-sm text-muted">{{ watch.brand }}</p>
                                    <p v-if="watch.reference_number" class="text-sm text-muted">Ref. <span class="font-mono text-ink">{{ watch.reference_number }}</span></p>
                                    <p v-if="watch.owner_name" class="text-sm text-muted">Owner: {{ watch.owner_name }}</p>
                                    <details v-if="watch.remarks" class="mt-1 text-sm">
                                        <summary class="cursor-pointer font-medium text-accent">Remarks</summary>
                                        <p class="mt-1 whitespace-pre-wrap text-muted">{{ watch.remarks }}</p>
                                    </details>
                                    <p v-if="watch.received_on" class="text-sm text-muted">Received {{ eta(watch.received_on) }}</p>
                                    <p v-if="watch.reserved_by" class="text-sm text-muted">Reserved by {{ watch.reserved_by }}</p>
                                    <p v-if="watch.buyer_name" class="text-sm text-muted">Buyer {{ watch.buyer_name }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="wrap-anywhere px-4 py-3 font-mono text-sm">{{ watch.serial ?? '—' }}</td>
                        <td class="wrap-anywhere px-4 py-3 font-mono text-sm">{{ watch.rfid ?? '—' }}</td>
                        <td class="wrap-anywhere px-4 py-3 text-right font-mono text-sm font-semibold">{{ money.format(watch.reseller_price) }}</td>
                        <td v-if="tab === 'in_transit'" class="px-4 py-3">{{ eta(watch.eta) }}</td>
                        <td v-if="canManage" class="px-4 py-3"><WatchActions :watch="watch" @edit="openForm" /></td>
                    </tr>
                </tbody>
            </table>
            <ul v-if="rows.length" class="grid gap-3 bg-paper/45 p-3 sm:grid-cols-2 sm:p-4" :class="signedIn ? 'lg:hidden' : 'lg:grid-cols-3'">
                <li v-for="watch in rows" :key="watch.id" class="min-w-0 rounded-xl border border-line bg-surface p-4">
                    <div class="flex items-center gap-3">
                        <button v-if="watch.photo_url" type="button" @click="openPhoto(watch)" :aria-label="'Enlarge photo of ' + watch.name"
                            class="relative size-16 shrink-0 cursor-zoom-in overflow-hidden rounded-lg bg-paper hover:ring-2 hover:ring-accent">
                            <img :src="watch.photo_url" alt="" loading="lazy" class="size-full object-cover" />
                            <ZoomIn :size="20" aria-hidden="true" class="absolute right-0.5 bottom-0.5 rounded bg-black/75 p-0.5 text-white" />
                        </button>
                        <span v-else class="grid size-14 shrink-0 place-items-center rounded-lg bg-tint text-accent"><Watch :size="22" /></span>
                        <div class="min-w-0 wrap-anywhere">
                            <p class="text-sm text-muted">{{ watch.brand }}</p>
                            <h3 class="text-lg leading-snug font-semibold tracking-tight">{{ watch.name }}</h3>
                            <p v-if="watch.reference_number" class="mt-1 text-sm text-muted">Ref. <span class="font-mono text-ink">{{ watch.reference_number }}</span></p>
                        </div>
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-line pt-3">
                        <div v-if="signedIn" class="min-w-0"><dt class="text-sm text-muted">Serial number</dt><dd class="wrap-anywhere font-mono text-sm">{{ watch.serial ?? '—' }}</dd></div>
                        <div v-if="signedIn" class="min-w-0"><dt class="text-sm text-muted">RFID</dt><dd class="wrap-anywhere font-mono text-sm">{{ watch.rfid ?? '—' }}</dd></div>
                        <div><dt class="text-sm text-muted">Reseller price</dt><dd class="wrap-anywhere font-semibold tabular-nums">{{ money.format(watch.reseller_price) }}</dd></div>
                        <div v-if="tab === 'in_transit'"><dt class="text-sm text-muted">ETA</dt><dd>{{ eta(watch.eta) }}</dd></div>
                        <div v-if="watch.received_on"><dt class="text-sm text-muted">Received on</dt><dd>{{ eta(watch.received_on) }}</dd></div>
                        <div v-if="watch.owner_name" class="min-w-0"><dt class="text-sm text-muted">Owner</dt><dd class="wrap-anywhere">{{ watch.owner_name }}</dd></div>
                        <div v-if="watch.reserved_by" class="min-w-0"><dt class="text-sm text-muted">Reserved by</dt><dd class="wrap-anywhere">{{ watch.reserved_by }}</dd></div>
                        <div v-if="watch.buyer_name" class="min-w-0"><dt class="text-sm text-muted">Buyer</dt><dd class="wrap-anywhere">{{ watch.buyer_name }}</dd></div>
                    </dl>
                    <details v-if="watch.remarks" :open="!signedIn" class="mt-3 wrap-anywhere border-t border-line pt-2 text-sm">
                        <summary class="min-h-11 cursor-pointer content-center font-medium text-accent">Remarks</summary>
                        <p class="whitespace-pre-wrap text-muted">{{ watch.remarks }}</p>
                    </details>
                    <WatchActions v-if="canManage" :watch="watch" class="mt-4 border-t border-line pt-3" @edit="openForm" />
                </li>
            </ul>
        </section>
    </main>

    <dialog ref="photoDialog" aria-labelledby="watch-photo-title" @close="previewWatch = null"
        class="fixed inset-0 m-auto max-h-[92dvh] w-[calc(100%_-_2rem)] max-w-4xl overflow-auto rounded-2xl border border-line bg-surface text-ink">
        <header class="flex items-center justify-between gap-3 border-b border-line px-4 py-2">
            <h2 id="watch-photo-title" class="min-w-0 truncate font-semibold">{{ previewWatch?.brand }} {{ previewWatch?.name }}</h2>
            <button type="button" @click="photoDialog.close()" aria-label="Close photo" autofocus
                class="grid size-11 shrink-0 place-items-center rounded-lg hover:bg-paper"><X :size="22" aria-hidden="true" /></button>
        </header>
        <div v-if="previewWatch" class="relative grid h-[min(74dvh,48rem)] place-items-center bg-paper">
            <img v-if="previewState !== 'error'" :src="previewWatch.photo_url" :alt="previewWatch.brand + ' ' + previewWatch.name"
                @load="previewState = 'ready'" @error="previewState = 'error'"
                class="absolute inset-0 size-full object-contain" :class="{ invisible: previewState !== 'ready' }" />
            <p v-if="previewState === 'loading'" role="status" class="p-4 text-muted">Loading photo…</p>
            <p v-if="previewState === 'error'" role="alert" class="p-4 text-center text-muted">This photo couldn’t load.</p>
        </div>
    </dialog>

    <dialog v-if="canManage" ref="dialog" aria-labelledby="add-title" @cancel="form.processing && $event.preventDefault()"
        class="fixed inset-0 m-0 h-dvh max-h-none w-full max-w-none bg-surface text-ink sm:m-auto sm:h-fit sm:max-h-[90dvh] sm:max-w-xl sm:rounded-2xl">
        <form @submit.prevent="save" class="flex h-full max-h-[inherit] flex-col">
            <div class="flex shrink-0 items-center justify-between border-b border-line px-5 py-3">
                <h2 id="add-title" class="text-xl font-semibold">{{ editing ? 'Edit watch' : 'Add watch' }}</h2>
                <button type="button" @click="dialog.close()" :disabled="form.processing" aria-label="Close" class="grid size-11 place-items-center rounded-xl hover:bg-paper"><X :size="22" /></button>
            </div>
            <div class="grid flex-1 gap-4 overflow-y-auto px-5 py-5 sm:grid-cols-2">
                <p v-if="editing && form.errors.status" role="alert" class="text-sm text-danger sm:col-span-2">{{ form.errors.status }}</p>
                <label v-if="!editing" class="block text-sm font-medium sm:col-span-2">Stock status
                    <div class="relative">
                        <select v-model="form.status" :class="inputClass" class="appearance-none pr-9">
                            <option value="on_hand">On hand</option><option value="in_transit">In transit</option>
                        </select>
                        <span aria-hidden="true" class="pointer-events-none absolute right-4 top-5 size-2 rotate-45 border-r-2 border-b-2 border-muted"></span>
                    </div>
                    <span v-if="form.errors.status" class="mt-1 block text-danger">{{ form.errors.status }}</span>
                </label>
                <label v-for="field in fields" :key="field.key" class="block text-sm font-medium">{{ field.label }}
                    <span v-if="field.optional" class="font-normal text-muted">(optional)</span>
                    <input v-model="form[field.key]" :required="!field.optional" :maxlength="field.max" :placeholder="field.placeholder" :class="inputClass" :aria-invalid="!!form.errors[field.key]" />
                    <span v-if="form.errors[field.key]" class="mt-1 block text-danger">{{ form.errors[field.key] }}</span>
                </label>
                <label class="block text-sm font-medium">Reseller price (PHP)
                    <input v-model="form.reseller_price" type="number" inputmode="decimal" min="0" max="9999999999.99" step="0.01" required placeholder="0.00" :class="inputClass" :aria-invalid="!!form.errors.reseller_price" />
                    <span v-if="form.errors.reseller_price" class="mt-1 block text-danger">{{ form.errors.reseller_price }}</span>
                </label>
                <label v-if="form.status === 'in_transit'" class="block text-sm font-medium">ETA
                    <input v-model="form.eta" type="date" required :class="inputClass" :aria-invalid="!!form.errors.eta" />
                    <span v-if="form.errors.eta" class="mt-1 block text-danger">{{ form.errors.eta }}</span>
                </label>
                <label class="block text-sm font-medium">Owner name <span class="font-normal text-muted">(optional)</span>
                    <input v-model="form.owner_name" maxlength="120" :class="inputClass" :aria-invalid="!!form.errors.owner_name" />
                    <span v-if="form.errors.owner_name" class="mt-1 block text-danger">{{ form.errors.owner_name }}</span>
                </label>
                <label v-if="editing && ['reserved', 'sold'].includes(form.status)" class="block text-sm font-medium">Reserved by
                    <input v-model="form.reserved_by" :required="form.status === 'reserved'" maxlength="120" :class="inputClass" :aria-invalid="!!form.errors.reserved_by" />
                    <span v-if="form.errors.reserved_by" class="mt-1 block text-danger">{{ form.errors.reserved_by }}</span>
                </label>
                <label v-if="editing && form.status === 'sold'" class="block text-sm font-medium">Buyer name
                    <input v-model="form.buyer_name" required maxlength="120" :class="inputClass" :aria-invalid="!!form.errors.buyer_name" />
                    <span v-if="form.errors.buyer_name" class="mt-1 block text-danger">{{ form.errors.buyer_name }}</span>
                </label>
                <label class="block text-sm font-medium sm:col-span-2">Remarks <span class="font-normal text-muted">(optional)</span>
                    <textarea v-model="form.remarks" rows="3" maxlength="1000" placeholder="Condition, included accessories, or other notes"
                        :class="inputClass" class="py-2.5" :aria-invalid="!!form.errors.remarks" aria-describedby="remarks-help" />
                    <span id="remarks-help" class="block font-normal text-muted">Visible to anyone browsing the inventory. Max 1,000 characters.</span>
                    <span v-if="form.errors.remarks" class="mt-1 block text-danger">{{ form.errors.remarks }}</span>
                </label>
                <div class="min-w-0 text-sm font-medium sm:col-span-2">
                    <label for="watch-photo" class="flex items-center gap-2"><ImagePlus :size="17" /> {{ editing?.photo_url ? 'Replace photo' : 'Watch photo' }} <span class="font-normal text-muted">(optional)</span></label>
                    <input id="watch-photo" ref="photoInput" type="file" accept="image/jpeg,image/png,image/webp" @change="selectPhoto" :aria-invalid="!!(photoError || form.errors.photo)" aria-describedby="watch-photo-help"
                        class="mt-2 w-full rounded-xl border border-dashed border-line p-2 text-base file:mr-2 file:rounded-lg file:bg-tint file:px-3 file:py-2 file:text-sm file:font-semibold file:text-accent" />
                    <p id="watch-photo-help" class="mt-1 font-normal text-muted">JPG, PNG, or WebP up to 20 MB</p>
                    <div v-if="form.photo" class="mt-1 flex items-center justify-between gap-2">
                        <p class="min-w-0 wrap-anywhere font-normal text-muted">{{ form.photo.name }} · {{ photoSize }} MB</p>
                        <button type="button" @click="clearPhoto" :disabled="form.processing" class="min-h-11 shrink-0 rounded-lg px-2 font-semibold text-accent hover:bg-tint">Clear selection</button>
                    </div>
                    <p v-if="photoError || form.errors.photo" role="alert" class="mt-1 text-danger">{{ photoError || form.errors.photo }}</p>
                </div>
            </div>
            <div class="flex shrink-0 justify-end gap-2 border-t border-line px-5 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                <button type="button" @click="dialog.close()" :disabled="form.processing" class="min-h-12 rounded-xl border border-line px-4 font-semibold hover:bg-paper">Cancel</button>
                <button type="submit" :disabled="form.processing || !!photoError" class="min-h-12 flex-1 rounded-xl bg-accent px-5 font-semibold text-on-accent hover:bg-accent-hover sm:flex-none">{{ form.progress && form.photo ? `Uploading ${form.progress.percentage}%` : form.processing ? 'Saving…' : 'Save watch' }}</button>
            </div>
        </form>
    </dialog>
</template>
