<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
  modelValue: {
    type: [String, Number],
    default: '',
  },
  
  products: {
    type: Array,
    default: () => [],
  },
  placeholder: {
    type: String,
    default: 'Tìm mã hoặc tên sản phẩm...',
  },
  showStock: {
    type: Boolean,
    default: false,
  },
  showCost: {
  type: Boolean,
  default: false,
},

})

const emit = defineEmits(['update:modelValue', 'change'])

const search = ref('')
const opened = ref(false)

function getProduct(item) {
  return item.product || item
}

function getId(item) {
  return item.product_id || getProduct(item).id
}

const filteredProducts = computed(() => {
  const keyword = search.value.trim().toLocaleLowerCase('vi')

  if (!keyword) {
    return props.products
  }

  return props.products.filter((item) => {
    const product = getProduct(item)
    const name = String(product.name || '').toLocaleLowerCase('vi')
    const sku = String(product.sku || '').toLocaleLowerCase('vi')

    return name.includes(keyword) || sku.includes(keyword)
  })
})

function handleInput() {
  opened.value = true
  emit('update:modelValue', '')
}
function formatQuantity(value) {
  return Number(value || 0).toLocaleString('vi-VN', {
    minimumFractionDigits: 0,
    maximumFractionDigits: 3,
  })
}
function formatMoney(value) {
  return `${Number(value || 0).toLocaleString('vi-VN')} ₫`
}
function availableBatches(item) {
  return getProduct(item).stock_batches || []
}

function selectProduct(item) {
  const product = getProduct(item)

  emit('update:modelValue', getId(item))
  emit('change', item)

  search.value = `${product.sku} - ${product.name}`
  opened.value = false
}

watch(
  () => [props.modelValue, props.products],
  () => {
    if (!props.modelValue) return

    const selected = props.products.find(
      (item) => Number(getId(item)) === Number(props.modelValue),
    )

    if (selected) {
      const product = getProduct(selected)
      search.value = `${product.sku} - ${product.name}`
    }
  },
  { immediate: true, deep: true },
  
)
</script>

<template>
  <div class="relative">
    <input
      v-model="search"
      type="text"
      :placeholder="placeholder"
      autocomplete="off"
      class="w-full rounded-lg border px-4 py-3 outline-none focus:border-amber-500"
      @focus="opened = true"
      @input="handleInput"
      @keydown.esc="opened = false"
    />

    <div
      v-if="opened"
      class="absolute left-0 top-full z-[100] mt-1 max-h-80 w-full overflow-y-auto rounded-lg border bg-white shadow-2xl"
    >
      <p class="border-b px-4 py-2 text-xs text-slate-500">
        Tìm thấy {{ filteredProducts.length }} sản phẩm
      </p>

      <button
        v-for="item in filteredProducts"
        :key="getId(item)"
        type="button"
        class="block w-full border-b px-4 py-3 text-left hover:bg-amber-50"
        @click="selectProduct(item)"
      >
        <strong>
          {{ getProduct(item).sku }} - {{ getProduct(item).name }}
        </strong>

        <span
          v-if="showStock"
          class="mt-1 block text-sm text-slate-500"
        >
          Tồn: {{ formatQuantity(item.quantity) }}
{{ getProduct(item).unit }}

        </span>
        <div
  v-if="showCost && availableBatches(item).length"
  class="mt-2 rounded bg-orange-50 p-2 text-xs text-slate-600"
>
  <p class="font-semibold text-orange-700">
    Giá vốn FIFO tiếp theo:
    {{ formatMoney(availableBatches(item)[0].unit_cost) }}
  </p>

  <p class="mt-1">
    Các lô còn tồn:

    <span
      v-for="(batch, index) in availableBatches(item)"
      :key="batch.id"
    >
      {{ formatQuantity(batch.remaining_quantity) }}
      × {{ formatMoney(batch.unit_cost) }}

      <span v-if="index < availableBatches(item).length - 1">
        |
      </span>
    </span>
  </p>
</div>

      </button>

      <p
        v-if="!filteredProducts.length"
        class="p-5 text-center text-slate-500"
      >
        Không tìm thấy sản phẩm.
      </p>
    </div>
  </div>
</template>
