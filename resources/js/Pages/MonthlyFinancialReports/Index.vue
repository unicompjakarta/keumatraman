<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { router, useForm } from '@inertiajs/vue3'
import { computed, watch } from 'vue'

const props = defineProps({
  branches: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
  periods: { type: Array, default: () => [] },
  report: { type: Object, default: () => ({ items: [] }) },
  summary: { type: Object, default: () => ({}) },
  expenses: { type: Array, default: () => [] },
  proposals: { type: Array, default: () => [] },
})

function normalizeDateInput(val) {
  if (!val) return ''
  return String(val).slice(0, 10)
}

// Prioritaskan filter aktif dari URL/request, baru fallback ke report
const activePeriodStart = computed(
  () => normalizeDateInput(props.filters?.period_start) || normalizeDateInput(props.report?.period_start)
)

const activePeriodEnd = computed(
  () => normalizeDateInput(props.filters?.period_end) || normalizeDateInput(props.report?.period_end)
)

const expenseItems = computed(() => props.expenses ?? [])
const proposalItems = computed(() => props.proposals ?? [])

const expenseTotal = computed(() =>
  props.summary?.expense_total !== undefined && props.summary?.expense_total !== null
    ? Number(props.summary.expense_total)
    : expenseItems.value.reduce((sum, item) => sum + Number(item?.jumlah || 0), 0)
)

const proposalTotal = computed(() =>
  proposalItems.value.reduce((sum, item) => sum + Number(item?.jumlah || 0), 0)
)

const headerForm = useForm({
  branch_id: props.filters?.branch_id ?? '',
  period_start: activePeriodStart.value,
  period_end: activePeriodEnd.value,
  month: props.filters?.month ?? new Date().getMonth() + 1,
  year: props.filters?.year ?? new Date().getFullYear(),
  employee_total: props.summary?.employee_total ?? props.report?.employee_total ?? 0,
  employee_contributor_total: props.summary?.employee_contributor_total ?? props.report?.employee_contributor_total ?? 0,
  monthly_target_amount: props.summary?.monthly_target_amount ?? props.report?.monthly_target_amount ?? 0,
  opening_balance: props.summary?.opening_balance ?? props.report?.opening_balance ?? 0,
  central_fund_received: props.summary?.central_fund_received ?? props.report?.central_fund_received ?? 0,
  total_sent_amount: props.summary?.total_sent_amount ?? props.report?.total_sent_amount ?? 0,
  mandatory_amount: props.summary?.mandatory_amount ?? props.report?.mandatory_amount ?? 0,
  sunnah_amount: props.report?.sunnah_amount ?? 0,
  notes: props.report?.notes ?? '',
})

watch(
  () => [
    props.filters?.branch_id,
    activePeriodStart.value,
    activePeriodEnd.value,
    props.filters?.month,
    props.filters?.year,
    props.report?.id,
    props.summary,
  ],
  () => {
    headerForm.branch_id = props.filters?.branch_id ?? ''
    headerForm.period_start = activePeriodStart.value
    headerForm.period_end = activePeriodEnd.value
    headerForm.month = props.filters?.month ?? headerForm.month
    headerForm.year = props.filters?.year ?? headerForm.year
    headerForm.employee_total = props.summary?.employee_total ?? props.report?.employee_total ?? 0
    headerForm.employee_contributor_total =
      props.summary?.employee_contributor_total ?? props.report?.employee_contributor_total ?? 0
    headerForm.monthly_target_amount =
      props.summary?.monthly_target_amount ?? props.report?.monthly_target_amount ?? 0
    headerForm.opening_balance = props.summary?.opening_balance ?? props.report?.opening_balance ?? 0
    headerForm.central_fund_received =
      props.summary?.central_fund_received ?? props.report?.central_fund_received ?? 0
    headerForm.total_sent_amount = props.summary?.total_sent_amount ?? props.report?.total_sent_amount ?? 0
    headerForm.mandatory_amount = props.summary?.mandatory_amount ?? props.report?.mandatory_amount ?? 0
    headerForm.sunnah_amount = props.report?.sunnah_amount ?? 0
    headerForm.notes = props.report?.notes ?? ''
  }
)

function formatRupiah(value) {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(Number(value || 0))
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

function formatPeriodRange(start, end) {
  if (start && end) return `${formatDate(start)} – ${formatDate(end)}`
  if (start) return formatDate(start)
  if (end) return formatDate(end)
  return '-'
}

function onSelectPresetPeriod(event) {
  const selectedKey = event.target.value
  if (!selectedKey) return

  const found = (props.periods || []).find(
    (p) => `${normalizeDateInput(p.period_start)}|${normalizeDateInput(p.period_end)}` === selectedKey
  )

  if (found) {
    headerForm.period_start = normalizeDateInput(found.period_start)
    headerForm.period_end = normalizeDateInput(found.period_end)
    applyFilter()
  }
}

function applyFilter() {
  router.get(
    route('financial-reports.index'),
    {
      branch_id: headerForm.branch_id || undefined,
      period_start: headerForm.period_start || undefined,
      period_end: headerForm.period_end || undefined,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  )
}


//function submitHeader() {
  //headerForm.total_sent_amount = Number(headerForm.mandatory_amount || 0)
  //headerForm.post(route('financial-reports.header.store'), {
   // preserveScroll: true,
    //onSuccess: () => {},
  //})
//}
function deriveMonthYear(startStr, endStr) {
  const ref = endStr || startStr
  if (ref) {
    const [y, m] = String(ref).slice(0, 10).split('-').map(Number)
    if (y && m) return { year: y, month: m }
  }
  return {
    month: Number(headerForm.month || new Date().getMonth() + 1),
    year: Number(headerForm.year || new Date().getFullYear()),
  }
}

function submitHeader() {
  const { month, year } = deriveMonthYear(headerForm.period_start, headerForm.period_end)
  headerForm.month = month
  headerForm.year = year
  headerForm.total_sent_amount = Number(headerForm.mandatory_amount || 0)
  headerForm.post(route('financial-reports.header.store'), {
    preserveScroll: true,
    onSuccess: () => {},
  })
}


function deletePengeluaran(item) {
  if (!item?.id) return
  if (!confirm('Hapus pengeluaran ini?')) return

  router.delete(route('pengeluaran.destroy', item.id), {
    preserveScroll: true,
  })
}

function deletePengajuan(item) {
  if (!item?.id) return
  if (!confirm('Hapus pengajuan ini?')) return

  router.delete(route('pengajuan.destroy', item.id), {
    preserveScroll: true,
  })
}

const monthNamesId = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
]

function extractMonthName(value) {
  if (!value) return ''

  // Jika format YYYY-MM atau YYYY-MM-DD, ambil bulan langsung agar aman dari timezone
  const match = String(value).match(/^(\d{4})-(\d{1,2})/)
  if (match) {
    const monthIndex = Number(match[2]) - 1
    return monthNamesId[monthIndex] || ''
  }

  const parsed = new Date(value)
  if (Number.isNaN(parsed.getTime())) return ''
  return monthNamesId[parsed.getMonth()] || ''
}

const proposalPeriodMonthLabel = computed(() => {
  const sourceDate =
    activePeriodEnd.value ||
    activePeriodStart.value ||
    proposalItems.value?.[0]?.tanggal ||
    ''

  return extractMonthName(sourceDate)
})

</script>


<template>
  <AppLayout>
    <div class="space-y-6">
      <div class="bg-white rounded-xl shadow p-4 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
          <div :class="(periods?.length || 0) > 0 ? 'md:col-span-3' : 'md:col-span-3'">
            <label class="block text-sm font-medium text-gray-700 mb-1">Cabang</label>
            <select
              v-model="headerForm.branch_id"
              @change="applyFilter"
              class="w-full border rounded-lg px-3 py-2 text-sm bg-white"
            >
              <option value="">Pilih cabang</option>
              <option v-for="branch in branches" :key="branch.id" :value="branch.id">
                {{ branch.name }}
              </option>
            </select>
          </div>

          <div v-if="(periods?.length || 0) > 0" class="md:col-span-3">
            <label class="block text-sm font-medium text-gray-700 mb-1">Preset Periode</label>
            <select
              @change="onSelectPresetPeriod"
              class="w-full border rounded-lg px-3 py-2 text-sm bg-white"
            >
              <option value="">Pilih rentang periode</option>
              <option
                v-for="p in periods"
                :key="`${p.period_start}-${p.period_end}`"
                :value="`${normalizeDateInput(p.period_start)}|${normalizeDateInput(p.period_end)}`"
              >
                {{ p.label || formatPeriodRange(p.period_start, p.period_end) }}
              </option>
            </select>
          </div>

          <div :class="(periods?.length || 0) > 0 ? 'md:col-span-2' : 'md:col-span-3'">
            <label class="block text-sm font-medium text-gray-700 mb-1">Period Start</label>
            <input
              v-model="headerForm.period_start"
              type="date"
              class="w-full border rounded-lg px-3 py-2 text-sm"
            />
          </div>

          <div :class="(periods?.length || 0) > 0 ? 'md:col-span-2' : 'md:col-span-3'">
            <label class="block text-sm font-medium text-gray-700 mb-1">Period End</label>
            <input
              v-model="headerForm.period_end"
              type="date"
              class="w-full border rounded-lg px-3 py-2 text-sm"
            />
          </div>

          <div class="md:col-span-2 flex items-end">
            <button
              type="button"
              @click="applyFilter"
              class="w-full rounded-lg bg-slate-800 hover:bg-slate-900 text-white px-4 py-2 text-sm font-medium transition"
            >
              Tampilkan
            </button>
          </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 rounded-lg bg-slate-50 border px-4 py-2.5 text-sm">
          <div class="text-gray-500">Periode Laporan Aktif</div>
          <div class="font-semibold text-gray-900">
            {{ formatPeriodRange(headerForm.period_start || activePeriodStart, headerForm.period_end || activePeriodEnd) }}
          </div>
        </div>
      </div>

      <div class="bg-white rounded-xl shadow p-5">
        <h2 class="text-lg font-bold mb-4">Header Laporan</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label class="block text-sm mb-1">Jumlah Pegawai (otomatis)</label>
            <input v-model="headerForm.employee_total" disabled type="number" min="0" class="w-full border rounded-lg px-3 py-2 bg-gray-50 tabular-nums" />
          </div>
          <div>
            <label class="block text-sm mb-1">Pegawai Ikut Iuran (Infak) (otomatis)</label>
            <input v-model="headerForm.employee_contributor_total" disabled type="number" min="0" class="w-full border rounded-lg px-3 py-2 bg-gray-50 tabular-nums" />
          </div>
          <div>
            <label class="block text-sm mb-1">Target Capaian Bulanan (Infak) (otomatis)</label>
            <input v-model="headerForm.monthly_target_amount" disabled type="number" min="0" class="w-full border rounded-lg px-3 py-2 bg-gray-50 tabular-nums" />
          </div>
          <div>
            <label class="block text-sm mb-1">Saldo Awal</label>
            <input v-model="headerForm.opening_balance" type="number" min="0" class="w-full border rounded-lg px-3 py-2 tabular-nums" />
          </div>
          <div>
            <label class="block text-sm mb-1">Realisasi Pusat Periode Ini (input)</label>
            <input v-model="headerForm.central_fund_received" type="number" min="0" class="w-full border rounded-lg px-3 py-2 tabular-nums" />
          </div>
          <div>
            <label class="block text-sm mb-1">Wajib (Infak Dibayar) (otomatis)</label>
            <input v-model="headerForm.mandatory_amount" disabled type="number" min="0" class="w-full border rounded-lg px-3 py-2 bg-gray-50 tabular-nums" />
          </div>
          <div>
            <label class="block text-sm mb-1">Saldo Cabang Periode Ini (otomatis)</label>
            <input
              :value="Number(headerForm.opening_balance || 0) + Number(headerForm.central_fund_received || 0) - expenseTotal"
              disabled
              type="number"
              class="w-full border rounded-lg px-3 py-2 bg-gray-50 tabular-nums"
            />
          </div>
          <div>
            <label class="block text-sm mb-1">Sunah</label>
            <input v-model="headerForm.sunnah_amount" type="number" min="0" class="w-full border rounded-lg px-3 py-2 tabular-nums" />
          </div>
          <div>
            <label class="block text-sm mb-1">Tanggal Kirim (otomatis saat submit)</label>
            <input :value="props.summary?.sent_date ?? '-'" disabled type="text" class="w-full border rounded-lg px-3 py-2 bg-gray-50" />
          </div>
        </div>

        <div class="mt-4">
          <label class="block text-sm mb-1">Catatan</label>
          <textarea v-model="headerForm.notes" rows="3" class="w-full border rounded-lg px-3 py-2"></textarea>
        </div>

        <div class="mt-4 flex flex-wrap gap-3">
          <button
            type="button"
            @click="submitHeader"
            :disabled="headerForm.processing"
            class="px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-50"
          >
            Simpan & Buka Laporan (PDF)
          </button>

          <a
            :href="route('financial-reports.show', {
              branch_id: headerForm.branch_id,
              period_start: headerForm.period_start || activePeriodStart,
              period_end: headerForm.period_end || activePeriodEnd,
              month: headerForm.month,
              year: headerForm.year,
            })"
            target="_blank"
            class="px-4 py-2 rounded-lg bg-slate-700 text-white hover:bg-slate-800"
          >
            Buka Laporan Lengkap
          </a>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl shadow p-4">
          <div class="text-sm text-gray-500">Saldo Awal</div>
          <div class="text-lg font-bold tabular-nums">{{ formatRupiah(report?.opening_balance) }}</div>
        </div>
        <div class="bg-white rounded-xl shadow p-4">
          <div class="text-sm text-gray-500">Realisasi Pusat</div>
          <div class="text-lg font-bold tabular-nums">{{ formatRupiah(report?.central_fund_received) }}</div>
        </div>
        <div class="bg-white rounded-xl shadow p-4">
          <div class="text-sm text-gray-500">Total Pengeluaran</div>
          <div class="text-lg font-bold text-red-600 tabular-nums">{{ formatRupiah(expenseTotal) }}</div>
        </div>
        <div class="bg-white rounded-xl shadow p-4">
          <div class="text-sm text-gray-500">Saldo Ditahan</div>
          <div class="text-lg font-bold text-green-600 tabular-nums">{{ formatRupiah(report?.closing_balance) }}</div>
        </div>
      </div>

      <div class="bg-white rounded-xl shadow overflow-hidden">
        <div class="px-4 py-3 border-b flex items-center justify-between">
          <h3 class="font-bold text-red-600">Daftar Pengeluaran</h3>
          <span class="text-xs text-gray-500">{{ expenseItems.length }} item</span>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-slate-100">
              <tr>
                <th class="p-3 text-left">No</th>
                <th class="p-3 text-left">Tanggal</th>
                <th class="p-3 text-left">Kategori</th>
                <th class="p-3 text-left">Uraian</th>
                <th class="p-3 text-right">Jumlah</th>
                <th class="p-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in expenseItems" :key="item.id" class="border-t">
                <td class="p-3">{{ index + 1 }}</td>
                <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">{{ formatDate(item.tanggal) }}</td>
                <td class="p-3 whitespace-nowrap">{{ item.kategori || '-' }}</td>
                <td class="p-3">{{ item.keterangan }}</td>
                <td class="p-3 text-right tabular-nums whitespace-nowrap">{{ formatRupiah(item.jumlah) }}</td>
                <td class="p-3 text-right whitespace-nowrap">
                  <button
                    type="button"
                    class="px-3 py-1.5 rounded-lg bg-red-600 text-white hover:bg-red-700"
                    @click="deletePengeluaran(item)"
                  >
                    Delete
                  </button>
                </td>
              </tr>
              <tr v-if="expenseItems.length === 0">
                <td colspan="6" class="p-4 text-center text-gray-500">Belum ada data pengeluaran pada periode ini</td>
              </tr>
            </tbody>
            <tfoot v-if="expenseItems.length > 0" class="bg-slate-50 border-t">
              <tr>
                <td colspan="4" class="p-3 text-right font-semibold text-gray-700">Total Pengeluaran</td>
                <td class="p-3 text-right font-bold text-red-600 tabular-nums">{{ formatRupiah(expenseTotal) }}</td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <div class="bg-white rounded-xl shadow overflow-hidden">
  <div class="px-4 py-3 border-b flex items-center justify-between">
    <h3 class="font-bold text-blue-600">
      Daftar Pengajuan Dana
      <span v-if="proposalPeriodMonthLabel" class="text-slate-600 font-semibold">
        — {{ proposalPeriodMonthLabel }}
      </span>
    </h3>
    <span class="text-xs text-gray-500">{{ proposalItems.length }} item</span>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-slate-100">
        <tr>
          <th class="p-3 text-left">No</th>
          <th class="p-3 text-left">Kategori</th>
          <th class="p-3 text-left">Keterangan</th>
          <!-- <th class="p-3 text-left">Status</th> -->
          <th class="p-3 text-right">Jumlah</th>
          <th class="p-3 text-right">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(item, index) in proposalItems" :key="item.id" class="border-t">
          <td class="p-3">{{ index + 1 }}</td>
          <td class="p-3 whitespace-nowrap">{{ item.keperluan }}</td>
          <td class="p-3">{{ item.keterangan || '-' }}</td>
          <!-- <td class="p-3">{{ item.status }}</td> -->
          <td class="p-3 text-right tabular-nums whitespace-nowrap">{{ formatRupiah(item.jumlah) }}</td>
          <td class="p-3 text-right whitespace-nowrap">
            <button
              type="button"
              class="px-3 py-1.5 rounded-lg bg-red-600 text-white hover:bg-red-700"
              @click="deletePengajuan(item)"
            >
              Delete
            </button>
          </td>
        </tr>
        <tr v-if="proposalItems.length === 0">
          <td colspan="5" class="p-4 text-center text-gray-500">Belum ada data pengajuan pada periode ini</td>
        </tr>
      </tbody>
      <tfoot v-if="proposalItems.length > 0" class="bg-slate-50 border-t">
        <tr>
          <td colspan="3" class="p-3 text-right font-semibold text-gray-700">Total Pengajuan</td>
          <td class="p-3 text-right font-bold text-blue-600 tabular-nums">{{ formatRupiah(proposalTotal) }}</td>
          <td></td>
        </tr>
      </tfoot>
    </table>
  </div>
</div>
</div>
  </AppLayout>
</template>
