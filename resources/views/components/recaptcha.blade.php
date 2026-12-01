<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        data-site-key="{{ $getSiteKey() }}"
        data-language="{{ $getLanguage() }}"
        data-theme="{{ $getTheme() }}"
        data-state-path="{{ $getStatePath() }}"
        x-data="{
            widgetId: null,
            observer: null,
            renderedTheme: null,
            active: false,

            async init() {
                const { siteKey, language, theme } = this.$el.dataset

                if (!siteKey) {
                    return
                }

                this.active = true

                window.filamentRecaptchaReady ??= new Promise((resolve, reject) => {
                    const url = new URL('https://www.google.com/recaptcha/enterprise.js')
                    url.searchParams.set('render', 'explicit')

                    if (language) {
                        url.searchParams.set('hl', language)
                    }

                    const script = document.createElement('script')
                    script.src = url
                    script.async = true
                    script.onload = () => window.grecaptcha.enterprise.ready(resolve)
                    script.onerror = () => {
                        script.remove()
                        delete window.filamentRecaptchaReady
                        reject()
                    }
                    document.head.append(script)
                })

                try {
                    await window.filamentRecaptchaReady
                } catch {
                    return
                }

                if (!this.active) {
                    return
                }

                this.render()

                if (theme === 'auto') {
                    this.observer = new MutationObserver(() => {
                        if (this.theme() !== this.renderedTheme) {
                            this.reset()
                            this.render()
                        }
                    })
                    this.observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })
                }
            },

            theme() {
                const { theme } = this.$el.dataset

                return theme === 'auto'
                    ? (document.documentElement.classList.contains('dark') ? 'dark' : 'light')
                    : theme
            },

            render() {
                const { siteKey } = this.$el.dataset
                const container = document.createElement('div')
                this.$refs.widget.replaceChildren(container)
                this.renderedTheme = this.theme()
                this.widgetId = window.grecaptcha.enterprise.render(container, {
                    sitekey: siteKey,
                    theme: this.renderedTheme,
                    callback: (token) => this.setToken(container, token),
                    'expired-callback': () => this.setToken(container, null),
                    'error-callback': () => this.setToken(container, null),
                })
            },

            setToken(container, token) {
                if (this.active && this.$refs.widget.firstElementChild === container) {
                    $wire.$set(this.$el.dataset.statePath, token, false)
                }
            },

            reset() {
                if (this.widgetId !== null) {
                    window.grecaptcha.enterprise.reset(this.widgetId)
                }

                $wire.$set(this.$el.dataset.statePath, null, false)
            },

            destroy() {
                this.active = false
                this.observer?.disconnect()
            },
        }"
        x-on:{{ $getResetEvent() }}.window="reset()"
        class="fi-fo-recaptcha"
    >
        <div x-ref="widget"></div>
    </div>
</x-dynamic-component>
