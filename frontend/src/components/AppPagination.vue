<script setup>
const props = defineProps({
  pagination: {
    type: Object,
    required: true,
  },
})

const emit = defineEmits(['change'])

function changePage(page) {
  if (
    page < 1 ||
    page > props.pagination.last_page ||
    page === props.pagination.current_page
  ) return

  emit('change', page)
}
</script>

<template>
  <div
    v-if="pagination.last_page > 1"
    class="flex items-center justify-between border-t bg-white px-5 py-4"
  >
    <p class="text-sm text-slate-500">
      Hiển thị {{ pagination.from }}–{{ pagination.to }}
      trong {{ pagination.total }} kết quả
    </p>

    <div class="flex items-center gap-2">
      <button
        type="button"
        :disabled="pagination.current_page === 1"
        class="rounded-lg border px-4 py-2 disabled:opacity-40"
        @click="changePage(pagination.current_page - 1)"
      >
        Trước
      </button>

      <span class="text-sm font-semibold">
        Trang {{ pagination.current_page }}/{{ pagination.last_page }}
      </span>

      <button
        type="button"
        :disabled="pagination.current_page === pagination.last_page"
        class="rounded-lg border px-4 py-2 disabled:opacity-40"
        @click="changePage(pagination.current_page + 1)"
      >
        Sau
      </button>
    </div>
  </div>
</template>
