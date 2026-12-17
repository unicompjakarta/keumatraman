<script setup>
import { ref, computed, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const now = new Date()

const props = defineProps({
  branches: { type: Array, default: () => [] },
  filters: {
    type: Object,
    default: () => ({
      branch_id: null,
      period_start: '',
      period_end: '',
      month: new Date().getMonth() + 1,
      year: new Date().getFullYear(),
    }),
  },
  infakPaid: { type: Array, default: () => [] },
  infakUnpaid: { type: Array, default: () => [] },
  arrearsList: { type: Array, default: () => [] },
  pengeluaranList: { type: Array, default: () => [] },
  pengajuanList: { type: Array, default: () => [] },
  totals: {
    type: Object,
    default: () => ({
      infak_paid: 0,
      infak_unpaid: 0,
      arrears: 0,
      pengeluaran: 0,
      pengajuan: 0,
    }),
  },
})

function normalizeDateInput(val) {
  if (!val) return ''
  return String(val).slice(0, 10)
}

function resolveMonthYearFromPeriod(startStr, endStr) {
  const refDate = endStr || startStr
  if (refDate) {
    const parts = refDate.split('-').map(Number)
    if (parts.length === 3 && parts[0] && parts[1]) {
      return { year: parts[0], month: parts[1] }
    }
  }
  return {
    month: Number(props.filters?.month || now.getMonth() + 1),
    year: Number(props.filters?.year || now.getFullYear()),
  }
}

const filterForm = ref({
  branch_id: props.filters?.branch_id ?? props.branches?.[0]?.id ?? '',
  period_start: normalizeDateInput(props.filters?.period_start),
  period_end: normalizeDateInput(props.filters?.period_end),
})

watch(
  () => props.filters,
  (newFilters) => {
    filterForm.value.branch_id = newFilters?.branch_id ?? props.branches?.[0]?.id ?? ''
    if (newFilters?.period_start !== undefined) {
      filterForm.value.period_start = normalizeDateInput(newFilters.period_start)
    }
    if (newFilters?.period_end !== undefined) {
      filterForm.value.period_end = normalizeDateInput(newFilters.period_end)
    }
  },
  { deep: true }
)

const searchInfak = ref('')
const searchPengeluaran = ref('')
const searchPengajuan = ref('')

function buildFilterPayload() {
  const { month, year } = resolveMonthYearFromPeriod(
    filterForm.value.period_start,
    filterForm.value.period_end
  )

  return {
    branch_id: filterForm.value.branch_id || '',
    period_start: filterForm.value.period_start || '',
    period_end: filterForm.value.period_end || '',
    month,
    year,
  }
}

function applyFilter() {
  router.get('/detail-lap', buildFilterPayload(), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  })
}

function formatRupiah(val) {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(Number(val || 0))
}

function parseLocalDate(value) {
  if (!value) return null
  const str = String(value).slice(0, 10)
  const parts = str.split('-')
  if (parts.length === 3) {
    const [y, m, d] = parts.map(Number)
    const dt = new Date(y, m - 1, d)
    return Number.isNaN(dt.getTime()) ? null : dt
  }
  const dt = new Date(value)
  return Number.isNaN(dt.getTime()) ? null : dt
}

function formatDate(value) {
  const date = parseLocalDate(value)
  if (!date) return value || '-'
  return date.toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  })
}

function matches(text, q) {
  if (!q) return true
  return String(text || '').toLowerCase().includes(q.toLowerCase())
}

const paidRows = computed(() =>
  (props.infakPaid || []).filter((row) => matches(row.student_name, searchInfak.value))
)

const unpaidRows = computed(() =>
  (props.infakUnpaid || []).filter((row) => matches(row.student_name, searchInfak.value))
)

const filteredArrears = computed(() =>
  (props.arrearsList || []).filter(
    (person) =>
      Number(person.total_tunggakan || 0) > 0 &&
      matches(person.name, searchInfak.value)
  )
)

const arrearsInfakTotal = computed(() =>
  filteredArrears.value.reduce((sum, r) => sum + Number(r.infak_sisa || 0), 0)
)

const arrearsMediaTotal = computed(() =>
  filteredArrears.value.reduce((sum, r) => sum + Number(r.media_sisa || 0), 0)
)

const arrearsTabloidTotal = computed(() =>
  filteredArrears.value.reduce((sum, r) => sum + Number(r.tabloid_sisa || 0), 0)
)

const filteredArrearsTotal = computed(() =>
  filteredArrears.value.reduce((sum, r) => sum + Number(r.total_tunggakan || 0), 0)
)

const pengeluaranRows = computed(() =>
  (props.pengeluaranList || []).filter((row) =>
    matches(`${row.kategori} ${row.keterangan}`, searchPengeluaran.value)
  )
)

const pengajuanRows = computed(() =>
  (props.pengajuanList || []).filter((row) =>
    matches(`${row.keperluan} ${row.keterangan} ${row.status}`, searchPengajuan.value)
  )
)

function queryString() {
  const payload = buildFilterPayload()
  const params = new URLSearchParams()
  Object.entries(payload).forEach(([key, val]) => {
    if (val !== '' && val !== null && val !== undefined) {
      params.set(key, String(val))
    }
  })
  return params.toString()
}

function printReport() {
  window.open(`/detail-lap/print?${queryString()}`, '_blank')
}

function downloadExcel() {
  window.location.href = `/detail-lap/excel?${queryString()}`
}

function previewReport() {
  window.open(`/laporan/bulanan?${queryString()}`, '_blank')
}
</script>

<template>
  <AppLayout>
    <div class="p-6 space-y-6">
      <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-gray-800">Detail Laporan</h1>
          <p class="text-sm text-gray-500 mt-1">
            Rincian infak, tunggakan, pengeluaran, dan pengajuan berdasarkan periode.
          </p>
        </div>
        <div class="flex flex-wrap gap-2">
          <button
            type="button"
            class="px-4 py-2 rounded-lg bg-slate-800 text-white hover:bg-slate-900 text-sm font-medium"
            @click="printReport"
          >
            Print
          </button>
          <button
            type="button"
            class="px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-sm font-medium"
            @click="downloadExcel"
          >
            Download
          </button>
          <button
            type="button"
            class="px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 text-sm font-medium"
            @click="previewReport"
          >
            Preview
          </button>
        </div>
      </div>

      <!-- Filter -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
          <div class="md:col-span-4">
            <label class="text-xs font-semibold text-gray-600 uppercase">Cabang</label>
            <select
              v-model="filterForm.branch_id"
              class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg bg-white text-sm"
              @change="applyFilter"
            >
              <option v-for="branch in branches" :key="branch.id" :value="branch.id">
                {{ branch.name }}
              </option>
            </select>
          </div>
          <div class="md:col-span-3">
            <label class="text-xs font-semibold text-gray-600 uppercase">Period Start</label>
            <input
              v-model="filterForm.period_start"
              type="date"
              class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg bg-white text-sm"
            />
          </div>
          <div class="md:col-span-3">
            <label class="text-xs font-semibold text-gray-600 uppercase">Period End</label>
            <input
              v-model="filterForm.period_end"
              type="date"
              class="mt-1 w-full px-3 py-2 border border-gray-300 rounded-lg bg-white text-sm"
            />
          </div>
          <div class="md:col-span-2 flex items-end">
            <button
              type="button"
              class="w-full px-4 py-2 rounded-lg bg-slate-800 text-white hover:bg-slate-900 text-sm font-medium"
              @click="applyFilter"
            >
              Tampilkan
            </button>
          </div>
        </div>
      </div>

      <!-- Datatable 1: Infak -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
          <h2 class="text-lg font-semibold text-gray-900">1. Rincian Pembayaran Infak</h2>
          <input
            v-model="searchInfak"
            type="text"
            placeholder="Cari nama..."
            class="w-full md:w-64 px-3 py-2 border border-gray-300 rounded-lg text-sm"
          />
        </div>
        <div class="overflow-x-auto border border-gray-200 rounded-lg">
          <table class="w-full text-sm text-left">
            <thead class="bg-gray-100 text-xs uppercase text-gray-700">
              <tr>
                <th class="px-4 py-3">No</th>
                <th class="px-4 py-3">Nama</th>
                <th class="px-4 py-3 text-right">Jumlah Infak</th>
                <th class="px-4 py-3 text-right">Dibayar</th>
              </tr>
            </thead>
            <tbody>
              <tr class="bg-emerald-50">
                <td colspan="4" class="px-4 py-2 font-semibold text-emerald-800 text-center">
                  Sudah Bayar
                </td>
              </tr>
              <tr
                v-for="(row, index) in paidRows"
                :key="'paid-' + row.bill_id"
                class="border-t hover:bg-gray-50"
              >
                <td class="px-4 py-3">{{ index + 1 }}</td>
                <td class="px-4 py-3 font-medium text-gray-900">{{ row.student_name }}</td>
                <td class="px-4 py-3 text-right">{{ formatRupiah(row.jumlah_infak) }}</td>
                <td class="px-4 py-3 text-right font-medium">{{ formatRupiah(row.paid_amount) }}</td>
              </tr>
              <tr v-if="(paidRows?.length ?? 0) === 0">
                <td colspan="4" class="px-4 py-4 text-center text-gray-400">
                  Tidak ada data yang sudah bayar
                </td>
              </tr>
              <tr class="bg-gray-50 font-semibold">
                <td colspan="3" class="px-4 py-3 text-right">Total Dibayar</td>
                <td class="px-4 py-3 text-right">{{ formatRupiah(totals?.infak_paid) }}</td>
              </tr>

              <tr class="bg-rose-50">
                <td colspan="4" class="px-4 py-2 font-semibold text-rose-800 text-center">
                  Belum Bayar
                </td>
              </tr>
              <tr
                v-for="(row, index) in unpaidRows"
                :key="'unpaid-' + row.bill_id"
                class="border-t hover:bg-gray-50"
              >
                <td class="px-4 py-3">{{ index + 1 }}</td>
                <td class="px-4 py-3 font-medium text-gray-900">{{ row.student_name }}</td>
                <td class="px-4 py-3 text-right">{{ formatRupiah(row.jumlah_infak) }}</td>
                <td class="px-4 py-3 text-right">{{ formatRupiah(row.paid_amount) }}</td>
              </tr>
              <tr v-if="(unpaidRows?.length ?? 0) === 0">
                <td colspan="4" class="px-4 py-4 text-center text-gray-400">
                  Tidak ada data yang belum bayar
                </td>
              </tr>
              <tr class="bg-gray-50 font-semibold">
                <td colspan="2" class="px-4 py-3 text-right">Total Infak Belum Bayar</td>
                <td class="px-4 py-3 text-right">{{ formatRupiah(totals?.infak_unpaid) }}</td>
                <td class="px-4 py-3"></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Blok Rekap Tunggakan / Sisa Tagihan (Infak, Media, Tabloid) -->
      <section class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 shadow-xs">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-3">
          <div>
            <h2 class="text-base font-semibold text-slate-800">
              Rekap Tunggakan / Sisa Tagihan (Infak, Media, Tabloid)
            </h2>
            <p class="text-xs text-slate-500">
              Akumulasi sisa tagihan lintas bulan untuk tagihan yang sudah tercatat di pembayaran (hanya menampilkan yang masih memiliki tunggakan).
            </p>
          </div>
          <div class="text-right">
            <span class="text-[11px] uppercase tracking-wide text-slate-400 block">Total Tunggakan</span>
            <span class="text-sm font-bold text-rose-600 tabular-nums">
              {{ formatRupiah(filteredArrearsTotal) }}
            </span>
          </div>
        </div>

        <div class="mt-3 overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs sm:text-sm">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/80 text-slate-600">
                <th class="py-2 px-2.5 font-semibold w-10">No</th>
                <th class="py-2 px-2.5 font-semibold">Nama</th>
                <th class="py-2 px-2.5 font-semibold text-right">Sisa Infak</th>
                <th class="py-2 px-2.5 font-semibold text-right">Sisa Media</th>
                <th class="py-2 px-2.5 font-semibold text-right">Sisa Tabloid</th>
                <th class="py-2 px-2.5 font-semibold text-right">Total Tunggakan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <template v-if="(filteredArrears?.length ?? 0) > 0">
                <tr
                  v-for="(person, idx) in filteredArrears"
                  :key="person.student_id"
                  class="hover:bg-slate-50/70 transition-colors"
                >
                  <td class="py-2 px-2.5 text-slate-500 tabular-nums align-top">{{ idx + 1 }}</td>
                  <td class="py-2 px-2.5 align-top">
                    <div class="font-medium text-slate-800">{{ person.name }}</div>
                    <div
                      v-if="(person?.months?.length ?? 0) > 0"
                      class="mt-1 flex flex-wrap gap-1.5"
                    >
                      <span
                        v-for="m in person.months"
                        :key="`${person.student_id}-${m.year}-${m.month}`"
                        class="inline-flex items-center gap-1 rounded bg-amber-50 border border-amber-200/80 px-1.5 py-0.5 text-[11px] text-amber-800 tabular-nums"
                      >
                        <span>{{ m.label }}:</span>
                        <strong class="font-semibold">{{ formatRupiah(m.subtotal_sisa) }}</strong>
                      </span>
                    </div>
                  </td>
                  <td class="py-2 px-2.5 text-right tabular-nums text-slate-700 align-top">
                    {{ formatRupiah(person.infak_sisa) }}
                  </td>
                  <td class="py-2 px-2.5 text-right tabular-nums text-slate-700 align-top">
                    {{ formatRupiah(person.media_sisa) }}
                  </td>
                  <td class="py-2 px-2.5 text-right tabular-nums text-slate-700 align-top">
                    {{ formatRupiah(person.tabloid_sisa) }}
                  </td>
                  <td class="py-2 px-2.5 text-right tabular-nums font-semibold text-rose-600 align-top">
                    {{ formatRupiah(person.total_tunggakan) }}
                  </td>
                </tr>
              </template>
              <tr v-else>
                <td colspan="6" class="py-5 px-3 text-center text-slate-400">
                  Tidak ada tunggakan pada tagihan yang sudah masuk pembayaran.
                </td>
              </tr>
            </tbody>
            <tfoot
              v-if="(filteredArrears?.length ?? 0) > 0"
              class="border-t-2 border-slate-200 bg-slate-50 font-semibold text-slate-800"
            >
              <tr>
                <td colspan="2" class="py-2.5 px-2.5 text-right">Total Keseluruhan</td>
                <td class="py-2.5 px-2.5 text-right tabular-nums">
                  {{ formatRupiah(arrearsInfakTotal) }}
                </td>
                <td class="py-2.5 px-2.5 text-right tabular-nums">
                  {{ formatRupiah(arrearsMediaTotal) }}
                </td>
                <td class="py-2.5 px-2.5 text-right tabular-nums">
                  {{ formatRupiah(arrearsTabloidTotal) }}
                </td>
                <td class="py-2.5 px-2.5 text-right tabular-nums text-rose-600 font-bold">
                  {{ formatRupiah(filteredArrearsTotal) }}
                </td>
              </tr>
            </tfoot>
          </table>
        </div>
      </section>

      <!-- Datatable 2: Pengeluaran -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
          <h2 class="text-lg font-semibold text-gray-900">2. Data Pengeluaran</h2>
          <input
            v-model="searchPengeluaran"
            type="text"
            placeholder="Cari pengeluaran..."
            class="w-full md:w-64 px-3 py-2 border border-gray-300 rounded-lg text-sm"
          />
        </div>
        <div class="overflow-x-auto border border-gray-200 rounded-lg">
          <table class="w-full text-sm text-left">
            <thead class="bg-gray-100 text-xs uppercase text-gray-700">
              <tr>
                <th class="px-4 py-3">No</th>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">Kategori</th>
                <th class="px-4 py-3">Keterangan</th>
                <th class="px-4 py-3 text-right">Jumlah</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(row, index) in pengeluaranRows"
                :key="row.id"
                class="border-t hover:bg-gray-50"
              >
                <td class="px-4 py-3">{{ index + 1 }}</td>
                <td class="px-4 py-3">{{ formatDate(row.tanggal) }}</td>
                <td class="px-4 py-3">{{ row.kategori }}</td>
                <td class="px-4 py-3">{{ row.keterangan }}</td>
                <td class="px-4 py-3 text-right font-medium">{{ formatRupiah(row.jumlah) }}</td>
              </tr>
              <tr v-if="(pengeluaranRows?.length ?? 0) === 0">
                <td colspan="5" class="px-4 py-8 text-center text-gray-400">
                  Belum ada data pengeluaran untuk periode ini
                </td>
              </tr>
              <tr class="bg-gray-50 font-semibold">
                <td colspan="4" class="px-4 py-3 text-right">Total</td>
                <td class="px-4 py-3 text-right">{{ formatRupiah(totals?.pengeluaran) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Datatable 3: Pengajuan -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
          <h2 class="text-lg font-semibold text-gray-900">3. Data Pengajuan</h2>
          <input
            v-model="searchPengajuan"
            type="text"
            placeholder="Cari pengajuan..."
            class="w-full md:w-64 px-3 py-2 border border-gray-300 rounded-lg text-sm"
          />
        </div>
        <div class="overflow-x-auto border border-gray-200 rounded-lg">
          <table class="w-full text-sm text-left">
            <thead class="bg-gray-100 text-xs uppercase text-gray-700">
              <tr>
                <th class="px-4 py-3">No</th>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">Keperluan</th>
                <th class="px-4 py-3">Keterangan</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Jumlah</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(row, index) in pengajuanRows"
                :key="row.id"
                class="border-t hover:bg-gray-50"
              >
                <td class="px-4 py-3">{{ index + 1 }}</td>
                <td class="px-4 py-3">{{ formatDate(row.tanggal) }}</td>
                <td class="px-4 py-3">{{ row.keperluan }}</td>
                <td class="px-4 py-3">{{ row.keterangan || '-' }}</td>
                <td class="px-4 py-3">{{ row.status }}</td>
                <td class="px-4 py-3 text-right font-medium">{{ formatRupiah(row.jumlah) }}</td>
              </tr>
              <tr v-if="(pengajuanRows?.length ?? 0) === 0">
                <td colspan="6" class="px-4 py-8 text-center text-gray-400">
                  Belum ada data pengajuan untuk periode ini
                </td>
              </tr>
              <tr class="bg-gray-50 font-semibold">
                <td colspan="5" class="px-4 py-3 text-right">Total</td>
                <td class="px-4 py-3 text-right">{{ formatRupiah(totals?.pengajuan) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
