<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
  modelValue: {
    type: [String, Number],
    default: '',
  },
  customers: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['update:modelValue', 'change'])

const keyword = ref('')
const opened = ref(false)

const filteredCustomers = computed(() => {
  const search = keyword.value.trim().toLocaleLowerCase('vi')

  if (!search) return props.customers.slice(0, 30)

  return props.customers.filter((customer) => {
    const content = [
      customer.code,
      customer.name,
      customer.phone,
    ]
      .join(' ')
      .toLocaleLowerCase('vi')

    return content.includes(search)
  }).slice(0, 30)
})

function selectCustomer(customer) {
  emit('update:modelValue', customer.id)
  emit('change', customer)

  keyword.value = `${customer.code} - ${customer.name}${
    customer.phone ? ` (${customer.phone})` : ''
  }`

  opened.value = false
}

function handleInput() {
  emit('update:modelValue', '')
  opened.value = true
}

watch(
  () => [props.modelValue, props.customers],
  () => {
    if (!props.modelValue) {
      keyword.value = ''
      return
    }

    const customer = props.customers.find(
      (item) => Number(item.id) === Number(props.modelValue),
    )

    if (customer) {
      keyword.value = `${customer.code} - ${customer.name}${
        customer.phone ? ` (${customer.phone})` : ''
      }`
    }
  },
  { immediate: true, deep: true },
)
</script>

<template>
  <div class="relative">
    <input
      v-model="keyword"
      type="text"
      autocomplete="off"
      placeholder="Tìm tên, mã hoặc số điện thoại..."
      class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
      @focus="opened = true"
      @input="handleInput"
      @keydown.esc="opened = false"
    />

    <div
      v-if="opened"
      class="absolute z-[100] mt-1 max-h-72 w-full overflow-y-auto rounded-lg border bg-white shadow-xl"
    >
      <button
        v-for="customer in filteredCustomers"
        :key="customer.id"
        type="button"
        class="block w-full border-b px-4 py-3 text-left hover:bg-amber-50"
        @click="selectCustomer(customer)"
      >
        <strong>{{ customer.code }} - {{ customer.name }}</strong>
        <span class="mt-1 block text-sm text-slate-500">
          {{ customer.phone || 'Chưa có số điện thoại' }}
        </span>
      </button>

      <p
        v-if="!filteredCustomers.length"
        class="p-4 text-center text-slate-500"
      >
        Không tìm thấy khách hàng.
      </p>
    </div>
  </div>
</template>
