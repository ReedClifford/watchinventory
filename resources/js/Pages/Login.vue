<script setup>
import { ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import { Watch, LogIn, Eye, EyeOff } from 'lucide-vue-next'
import ThemeToggle from '../Components/ThemeToggle.vue'

const form = useForm({ email: '', password: '' })
const reveal = ref(false)
</script>

<template>
    <Head title="Sign in · Watch Inventory" />
    <main class="login-backdrop grid min-h-dvh place-items-center px-4 py-6">
        <section class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface">
            <header class="flex items-center gap-3 border-b border-line px-6 py-4 sm:px-9">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-tint text-accent"><Watch :size="20" :stroke-width="1.6" aria-hidden="true" /></span>
                <span class="flex-1 font-semibold tracking-tight">Watch Inventory</span>
                <ThemeToggle />
            </header>
            <div class="p-6 sm:p-9">
            <h1 class="display-title text-[2.5rem] leading-tight font-semibold">Sign in</h1>
            <form class="mt-5 grid gap-4" @submit.prevent="form.post('/login', { onFinish: () => { form.reset('password'); reveal = false } })">
                <div>
                    <label for="email" class="text-sm font-semibold">Email</label>
                    <input id="email" v-model="form.email" required type="email" autocomplete="username" autocapitalize="none" class="mt-1.5 min-h-12 w-full rounded-xl border border-control bg-paper px-3 text-base" :aria-invalid="!!form.errors.email" />
                    <p v-if="form.errors.email" role="alert" class="mt-1 text-sm text-danger">{{ form.errors.email }}</p>
                </div>
                <div>
                    <label for="password" class="text-sm font-semibold">Password</label>
                    <div class="relative mt-1.5">
                        <input id="password" v-model="form.password" required :type="reveal ? 'text' : 'password'" autocomplete="current-password" class="min-h-12 w-full rounded-xl border border-control bg-paper pr-13 pl-3 text-base" :aria-invalid="!!form.errors.password" />
                        <button type="button" @click="reveal = !reveal" :aria-label="reveal ? 'Hide password' : 'Show password'" class="absolute top-0.5 right-0.5 grid size-11 place-items-center rounded-lg text-muted hover:bg-tint">
                            <component :is="reveal ? EyeOff : Eye" :size="19" aria-hidden="true" />
                        </button>
                    </div>
                    <p v-if="form.errors.password" role="alert" class="mt-1 text-sm text-danger">{{ form.errors.password }}</p>
                </div>
                <button type="submit" :disabled="form.processing" class="mt-1 flex min-h-12 items-center justify-center gap-2 rounded-lg bg-accent px-4 font-semibold text-on-accent hover:bg-accent-hover">
                    <LogIn :size="18" /> {{ form.processing ? 'Signing in…' : 'Sign in' }}
                </button>
            </form>
            <Link href="/" class="mt-3 flex min-h-11 items-center justify-center rounded-lg text-sm font-semibold text-accent hover:bg-tint">Back to inventory</Link>
            </div>
        </section>
    </main>
</template>
