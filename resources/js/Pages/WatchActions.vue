<script setup>
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'

const props = defineProps({ watch: Object })
defineEmits(['edit'])
const form = useForm({ status: '', from_status: '', reserved_by: '', buyer_name: '' })
const pending = ref(null)
const actions = {
    in_transit: [['on_hand', 'Mark as received']],
    on_hand: [['reserved', 'Reserve'], ['sold', 'Mark sold']],
    reserved: [['on_hand', 'Release reservation'], ['sold', 'Mark sold']],
    sold: [],
}
const nameField = computed(() => pending.value?.status === 'reserved' ? 'reserved_by' : 'buyer_name')
const nameLabel = computed(() => nameField.value === 'reserved_by' ? 'Reserved by' : 'Buyer name')

function choose(status, label) {
    form.clearErrors()
    if (status === 'reserved' || status === 'sold') {
        form.reset()
        pending.value = { status, label }
    } else {
        move(status)
    }
}

function move(status) {
    form.status = status
    form.from_status = props.watch.status
    form.patch('/watches/' + props.watch.id + '/status', {
        preserveScroll: true,
        onSuccess: () => {
            pending.value = null
            form.reset()
        },
    })
}
</script>

<template>
    <div>
        <form v-if="pending" @submit.prevent="move(pending.status)" class="grid gap-2 rounded-lg bg-paper p-2">
            <label class="text-sm font-semibold">{{ nameLabel }}
                <input v-model="form[nameField]" required maxlength="120" :aria-invalid="!!form.errors[nameField]"
                    class="mt-1 min-h-11 w-full rounded-lg border border-control bg-surface px-2 text-base" />
            </label>
            <p v-if="form.errors[nameField]" role="alert" class="text-sm text-danger">{{ form.errors[nameField] }}</p>
            <div class="flex flex-wrap gap-2">
                <button type="submit" :disabled="form.processing" class="min-h-11 rounded-lg bg-accent px-3 text-sm font-semibold text-on-accent hover:bg-accent-hover">{{ pending.label }}</button>
                <button type="button" :disabled="form.processing" @click="pending = null; form.clearErrors()" class="min-h-11 rounded-lg px-2 text-sm font-semibold text-muted hover:bg-surface">Cancel</button>
            </div>
        </form>
        <div v-else class="flex flex-wrap items-center gap-2">
            <button type="button" @click="$emit('edit', watch)" class="min-h-11 rounded-lg border border-line px-3 text-sm font-semibold hover:bg-paper">Edit</button>
            <button v-for="[status, label] in actions[watch.status]" :key="status" type="button" :disabled="form.processing" @click="choose(status, label)"
                class="min-h-11 rounded-lg bg-tint px-3 text-sm font-semibold text-accent hover:bg-line">{{ label }}</button>
        </div>
        <p v-if="form.errors.status || form.errors.from_status" role="alert" class="mt-2 text-sm text-danger">{{ form.errors.status || form.errors.from_status }}</p>
    </div>
</template>
