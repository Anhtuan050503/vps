import { defineStore } from 'pinia'

function loadStoredBranch() {
  try {
    const value = localStorage.getItem('active_branch')
    return value ? JSON.parse(value) : null
  } catch {
    localStorage.removeItem('active_branch')
    return null
  }
}

export const useBranchContextStore = defineStore('branchContext', {
  state: () => ({
    branch: loadStoredBranch(),
  }),

  getters: {
    branchId: (state) => state.branch?.id || null,
    hasBranch: (state) => Boolean(state.branch?.id),
  },

  actions: {
    selectBranch(branch) {
      this.branch = {
        id: branch.id,
        code: branch.code,
        name: branch.name,
        address: branch.address,
      }

      localStorage.setItem(
        'active_branch',
        JSON.stringify(this.branch),
      )
    },

    clearBranch() {
      this.branch = null
      localStorage.removeItem('active_branch')
    },
  },
})
