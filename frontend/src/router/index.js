import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useBranchContextStore } from '@/stores/branchContext'

const views = import.meta.glob('../views/**/*.vue')
const view = (path) => views[`../views/${path}.vue`]

const auth = { requiresAuth: true }
const scoped = { requiresAuth: true, requiresBranch: true }

const branchRoutes = [
  ['', 'branch.dashboard', 'DashboardView'],

  ['/product-categories', 'product-categories',
    'product-categories/ProductCategoryListView'],
  ['/product-categories/create', 'product-categories.create',
    'product-categories/ProductCategoryFormView'],
  ['/product-categories/trash', 'product-categories.trash',
    'product-categories/ProductCategoryTrashView'],
  ['/product-categories/:id/edit', 'product-categories.edit',
    'product-categories/ProductCategoryFormView'],

  ['/products', 'products', 'products/ProductListView'],
  ['/products/create', 'products.create', 'products/ProductFormView'],
  ['/products/trash', 'products.trash', 'products/ProductTrashView'],
  ['/products/:id/edit', 'products.edit', 'products/ProductFormView'],

  ['/stocks', 'stocks', 'stocks/BranchStockListView'],

  ['/stock-receipts', 'stock-receipts',
    'stock-receipts/StockReceiptListView'],
  ['/stock-receipts/create', 'stock-receipts.create',
    'stock-receipts/StockReceiptFormView'],
  ['/stock-receipts/:id', 'stock-receipts.show',
    'stock-receipts/StockReceiptDetailView'],

  ['/stock-issues', 'stock-issues', 'stock-issues/StockIssueListView'],
  ['/stock-issues/create', 'stock-issues.create',
    'stock-issues/StockIssueFormView'],
  ['/stock-issues/:id', 'stock-issues.show',
    'stock-issues/StockIssueDetailView'],

  ['/stock-transfers', 'stock-transfers',
    'stock-transfers/StockTransferListView'],
  ['/stock-transfers/create', 'stock-transfers.create',
    'stock-transfers/StockTransferFormView'],
  ['/stock-transfers/:id', 'stock-transfers.show',
    'stock-transfers/StockTransferDetailView'],

  ['/customers', 'customers', 'customers/CustomerListView'],
  ['/customers/create', 'customers.create', 'customers/CustomerFormView'],
  ['/customers/trash', 'customers.trash', 'customers/CustomerTrashView'],
  ['/customers/:id/edit', 'customers.edit', 'customers/CustomerFormView'],

  ['/vehicles', 'vehicles', 'vehicles/VehicleListView'],
  ['/vehicles/create', 'vehicles.create', 'vehicles/VehicleFormView'],
  ['/vehicles/trash', 'vehicles.trash', 'vehicles/VehicleTrashView'],
  ['/vehicles/:id/edit', 'vehicles.edit', 'vehicles/VehicleFormView'],

  ['/invoices', 'invoices', 'invoices/InvoiceListView'],
  ['/invoices/create', 'invoices.create', 'invoices/InvoiceFormView'],
  [
  '/invoices/:id/edit',
  'invoices.edit',
  'invoices/InvoiceFormView',
],

  ['/invoices/:id', 'invoices.show', 'invoices/InvoiceDetailView'],

  ['/expenses', 'expenses', 'expenses/ExpenseListView'],
  ['/expenses/create', 'expenses.create', 'expenses/ExpenseFormView'],
  ['/expenses/:id/edit', 'expenses.edit', 'expenses/ExpenseFormView'],
].map(([path, name, component]) => ({
  path: `/branch/:branchId${path}`,
  name,
  component: view(component),
  meta: scoped,
}))

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', redirect: { name: 'select-branch' } },
    { path: '/login', name: 'login', component: view('LoginView') },
    {
      path: '/select-branch',
      name: 'select-branch',
      component: view('SelectBranchView'),
      meta: auth,
    },

    ...branchRoutes,

    {
      path: '/branches',
      name: 'branches',
      component: view('branches/BranchListView'),
      meta: auth,
    },
    {
      path: '/branches/create',
      name: 'branches.create',
      component: view('branches/BranchFormView'),
      meta: auth,
    },
    {
      path: '/branches/trash',
      name: 'branches.trash',
      component: view('branches/BranchTrashView'),
      meta: auth,
    },
    {
      path: '/branches/:id/edit',
      name: 'branches.edit',
      component: view('branches/BranchFormView'),
      meta: auth,
    },
  ],
})

router.beforeEach(async (to) => {
  const authStore = useAuthStore()
  const branchContext = useBranchContextStore()

  if (!authStore.initialized) await authStore.fetchUser()

  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return { name: 'login' }
  }

  if (to.name === 'login' && authStore.isAuthenticated) {
    return { name: 'select-branch' }
  }

  if (to.meta.requiresBranch) {
    if (
      !branchContext.hasBranch ||
      Number(to.params.branchId) !== Number(branchContext.branchId)
    ) {
      return { name: 'select-branch' }
    }
  }
})

export default router
