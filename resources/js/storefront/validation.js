import { h } from 'vue'

/**
 * Minimal vee-validate v3 compatible <ValidationProvider>/<ValidationObserver>
 * (vee-validate 3 does not support Vue 3). Supports the rules and slot props
 * used by the theme-phiten Blade templates.
 */
const messages = {
  required: '{_field_} là trường bắt buộc',
  email: '{_field_} không phải là địa chỉ email hợp lệ',
  numeric: '{_field_} chỉ có thể chứa số',
  length: '{_field_} phải là {length} ký tự'
}

const EMAIL_PATTERN = /^(([^<>()[\]\\.,;:\s@"]+(\.[^<>()[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/

const validators = {
  required: value => !isEmpty(value),
  email: value => EMAIL_PATTERN.test(String(value)),
  numeric: value => /^[0-9]+$/.test(String(value)),
  length: (value, [length]) => String(value).length === Number(length)
}

const paramNames = {
  length: ['length']
}

function isEmpty(value) {
  if (Array.isArray(value)) {
    return value.length === 0
  }

  return value === null || value === undefined || value === false || !String(value).trim().length
}

export function parseRules(rules) {
  if (!rules) {
    return []
  }

  return String(rules).split('|').filter(Boolean).map(rule => {
    const [name, params = ''] = rule.split(':')
    if (!validators[name]) {
      throw new Error(`Unsupported validation rule "${name}"`)
    }

    return { name, params: params === '' ? [] : params.split(',') }
  })
}

export function validateValue(value, rules, field) {
  const parsed = parseRules(rules)
  const required = parsed.some(rule => rule.name === 'required')
  if (!required && isEmpty(value)) {
    return []
  }

  for (const rule of parsed) {
    if (!validators[rule.name](value, rule.params)) {
      const params = Object.fromEntries((paramNames[rule.name] || []).map((key, index) => [key, rule.params[index]]))
      const message = messages[rule.name]
        .replace('{_field_}', field)
        .replace(/\{(\w+)\}/g, (match, key) => params[key] ?? match)

      // Bail on the first failing rule, like vee-validate's default.
      return [message]
    }
  }

  return []
}

function readValue(element) {
  if (!element) {
    return undefined
  }

  if (element.type === 'checkbox' || element.type === 'radio') {
    return element.checked ? element.value : ''
  }

  return element.value
}

export const ValidationProvider = {
  name: 'ValidationProvider',
  inject: {
    observer: { from: 'validationObserver', default: null }
  },
  props: {
    rules: { type: String, default: '' },
    name: { type: String, default: '' },
    tag: { type: String, default: 'span' }
  },
  data() {
    return {
      errors: [],
      flagsValid: true
    }
  },
  computed: {
    slotProps() {
      return {
        errors: this.errors,
        valid: this.flagsValid,
        invalid: !this.flagsValid,
        validate: this.validate,
        reset: this.reset
      }
    }
  },
  mounted() {
    this.observer?.register(this)
    this.$el.addEventListener('input', this.onInteraction)
    this.$el.addEventListener('change', this.onInteraction)
    this.$el.addEventListener('focusout', this.onInteraction)
    this.validateSilently()
  },
  updated() {
    this.validateSilently()
  },
  beforeUnmount() {
    this.observer?.unregister(this)
    this.$el.removeEventListener('input', this.onInteraction)
    this.$el.removeEventListener('change', this.onInteraction)
    this.$el.removeEventListener('focusout', this.onInteraction)
  },
  methods: {
    field() {
      return this.$el?.querySelector?.('input, select, textarea') || null
    },
    fieldName() {
      return this.name || this.field()?.getAttribute('name') || '{field}'
    },
    check() {
      return validateValue(readValue(this.field()), this.rules, this.fieldName())
    },
    validateSilently() {
      const valid = this.check().length === 0
      if (valid !== this.flagsValid) {
        this.flagsValid = valid
      }
    },
    onInteraction(event) {
      if (event.target === this.field()) {
        this.validate()
      }
    },
    validate() {
      this.errors = this.check()
      this.flagsValid = this.errors.length === 0
      return Promise.resolve({ valid: this.flagsValid, errors: this.errors })
    },
    reset() {
      this.errors = []
      this.validateSilently()
    }
  },
  render() {
    return h(this.tag, this.$slots.default?.(this.slotProps))
  }
}

export const ValidationObserver = {
  name: 'ValidationObserver',
  provide() {
    return { validationObserver: this }
  },
  props: {
    tag: { type: String, default: 'span' }
  },
  data() {
    return {
      providers: []
    }
  },
  computed: {
    invalid() {
      return this.providers.some(provider => !provider.flagsValid)
    }
  },
  methods: {
    register(provider) {
      this.providers.push(provider)
    },
    unregister(provider) {
      this.providers = this.providers.filter(item => item !== provider)
    },
    async validate() {
      const results = await Promise.all(this.providers.map(provider => provider.validate()))
      return results.every(result => result.valid)
    },
    handleSubmit(callback) {
      return this.validate().then(valid => (valid ? callback() : undefined))
    },
    reset() {
      this.providers.forEach(provider => provider.reset())
    }
  },
  render() {
    return h(this.tag, this.$slots.default?.({
      invalid: this.invalid,
      valid: !this.invalid,
      validate: this.validate,
      handleSubmit: this.handleSubmit,
      reset: this.reset
    }))
  }
}
