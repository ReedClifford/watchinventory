import '@fontsource-variable/geist/wght.css'
import '@fontsource-variable/geist-mono/wght.css'
import '../css/app.css'
import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import Inventory from './Pages/Inventory.vue'
import Login from './Pages/Login.vue'

const pages = { Inventory, Login }

createInertiaApp({
    progress: { color: 'var(--color-accent)' },
    resolve: name => pages[name],
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mount(el)
    },
})
