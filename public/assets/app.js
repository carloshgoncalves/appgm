document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) {
        window.lucide.createIcons({ attrs: { 'stroke-width': 1.8 } })
    }

    const shell = document.querySelector('[data-app-shell]')
    document.querySelector('[data-sidebar-open]')?.addEventListener('click', () => shell?.classList.add('sidebar-open'))
    document.querySelector('[data-sidebar-close]')?.addEventListener('click', () => shell?.classList.remove('sidebar-open'))

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm || 'Confirmar esta operacao?')) {
                event.preventDefault()
            }
        })
    })

    const search = document.querySelector('[data-menu-search]')
    search?.addEventListener('input', () => {
        const term = search.value.trim().toLocaleLowerCase('pt-BR')
        document.querySelectorAll('[data-menu-node]').forEach((node) => {
            const ownMatch = (node.dataset.menuName || '').includes(term)
            const childMatch = [...node.querySelectorAll(':scope > ul [data-menu-node]')]
                .some((child) => (child.dataset.menuName || '').includes(term))
            node.hidden = term !== '' && !ownMatch && !childMatch
        })
    })

    const tabs = document.querySelector('[data-tabs]')
    tabs?.querySelectorAll('[data-tab]').forEach((button) => {
        button.addEventListener('click', () => {
            tabs.querySelectorAll('[data-tab]').forEach((item) => item.classList.toggle('active', item === button))
            document.querySelectorAll('[data-tab-panel]').forEach((panel) => panel.classList.toggle('active', panel.dataset.tabPanel === button.dataset.tab))
        })
    })

    const projectName = document.querySelector('[data-project-name]')
    const projectSlug = document.querySelector('[data-project-slug]')
    let slugTouched = projectSlug?.value.trim() !== ''
    projectSlug?.addEventListener('input', () => { slugTouched = true })
    projectName?.addEventListener('input', () => {
        if (!projectSlug || slugTouched) return
        projectSlug.value = projectName.value
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '')
    })

    const typeSelect = document.querySelector('select[name="type"]')
    const routeInput = document.querySelector('input[name="route"]')
    const syncRouteRequirement = () => {
        if (routeInput) routeInput.required = typeSelect?.value === 'screen'
    }
    typeSelect?.addEventListener('change', syncRouteRequirement)
    syncRouteRequirement()
})
