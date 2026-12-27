<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
  modelValue: {
    type: [String, Number],
    default: '',
  },
  stocks: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['update:modelValue', 'change'])

const keyword = ref('')
const opened = ref(false)

const batches = computed(() =>
  props.stocks.flatMap((stock) => {
    const product = stock.product || {}

    return (product.stock_batches || []).map((batch) => ({
      batch,
      product,
      stock,
    }))
  }),
)

const filteredBatches = computed(() => {
  const search = keyword.value.trim().toLocaleLowerCase('vi')

  if (!search) return batches.value

  return batches.value.filter(({ product, batch }) => {
    const content = [
      product.sku,
      product.name,
      batch.unit_cost,
    ]
      .join(' ')
      .toLocaleLowerCase('vi')

    return content.includes(search)
  })
})

function formatMoney(value) {
  return `${Number(value || 0).toLocaleString('vi-VN')} ₫`
}

function formatQuantity(value) {
  return Number(value || 0).toLocaleString('vi-VN', {
    minimumFractionDigits: 0,
    maximumFractionDigits: 3,
  })
}

function selectBatch(option) {
  emit('update:modelValue', option.batch.id)
  emit('change', option)

  keyword.value =
    `${option.product.sku} - ${option.product.name}` +
    ` | Giá nhập: ${formatMoney(option.batch.unit_cost)}`

  opened.value = false
}

function handleInput() {
  emit('update:modelValue', '')
  opened.value = true
}

watch(
  () => [props.modelValue, props.stocks],
  () => {
    if (!props.modelValue) {
      keyword.value = ''
      return
    }

    const option = batches.value.find(
      ({ batch }) =>
        Number(batch.id) === Number(props.modelValue),
    )

    if (option) {
      keyword.value =
        `${option.product.sku} - ${option.product.name}` +
        ` | Giá nhập: ${formatMoney(option.batch.unit_cost)}`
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
      placeholder="Tìm tên, mã hoặc giá nhập..."
      class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
      @focus="opened = true"
      @input="handleInput"
      @keydown.esc="opened = false"
    />

    <div
      v-if="opened"
      class="absolute z-[100] mt-1 max-h-80 w-full overflow-y-auto rounded-lg border bg-white shadow-2xl"
    >
      <p class="border-b px-4 py-2 text-xs text-slate-500">
        Tìm thấy {{ filteredBatches.length }} lô hàng
      </p>

      <button
        v-for="option in filteredBatches"
        :key="option.batch.id"
        type="button"
        class="block w-full border-b px-4 py-3 text-left hover:bg-amber-50"
        @click="selectBatch(option)"
      >
        <strong>
          {{ option.product.sku }} - {{ option.product.name }}
        </strong>

        <span class="mt-1 block font-semibold text-orange-700">
          Giá nhập: {{ formatMoney(option.batch.unit_cost) }}
        </span>

        <span class="mt-1 block text-sm text-slate-500">
          Còn {{ formatQuantity(option.batch.remaining_quantity) }}
          {{ option.product.unit }}
        </span>
      </button>

      <p
        v-if="!filteredBatches.length"
        class="p-5 text-center text-slate-500"
      >
        Không tìm thấy lô hàng phù hợp.
      </p>
    </div>
  </div>
</template>
