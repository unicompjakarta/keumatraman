<script setup>
import { ref, computed, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import axios from 'axios'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
  bills: Array,
  summaryBills: Array,
  students: Array,
  picOptions: Array,
  paymentMethods: Array,
  filter: Object,
})

/* =========================
FILTER (DEFAULT BULAN INI)
========================= */

const now = new Date()

const filter = ref({
  month: props.filter?.month ?? now.getMonth() + 1,
  year: props.filter?.year ?? now.getFullYear(),
  q: props.filter?.q ?? '',
  status: props.filter?.status ?? '',
})

let searchTimer = null

// function applyFilter() {
//   router.get('/dashboard', filter.value, {
//     preserveState: true,
//   })
// }
function applyFilter() {
  router.get(
    window.location.pathname,
    {
      ...props.filters,
      q: filter.value.q.trim() || undefined,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  )
}

function onInputSearch() {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    applyFilter()
  }, 300)
}

watch(
  () => props.filters?.q,
  (val) => {
    if (val !== undefined && val !== filter.value.q) {
      filter.value.q = val ?? ''
    }
  }
)

function exportXls() {
  const params = new URLSearchParams()
  params.set('month', String(filter.value.month || now.getMonth() + 1))
  params.set('year', String(filter.value.year || now.getFullYear()))

  if (filter.value.q?.trim()) params.set('q', filter.value.q.trim())
  if (filter.value.status) params.set('status', filter.value.status)

  window.location.href = `/dashboard/export-xls?${params.toString()}`
}

function logout() {
  router.post('/logout')
}

async function excludeBill(bill) {
  const studentName = bill?.student?.name || 'siswa'
  if (!confirm(`Nonaktifkan ${studentName} dari seluruh daftar tagihan (termasuk bulan berikutnya)?`)) return

  try {
    const studentId = bill?.student_id || bill?.student?.id
    const month = bill?.month || props.filter?.month
    const year = bill?.year || props.filter?.year

    if (bill?.id) {
      await axios.delete(`/bills/${bill.id}`, {
        data: { student_id: studentId },
      })
    } else {
      await axios.delete('/bills/exclude-virtual', {
        data: { student_id: studentId, month, year },
      })
    }

    applyFilter()
  } catch (e) {
    alert(e.response?.data?.message || 'Gagal menonaktifkan siswa')
  }
}

/* =========================
STATE
========================= */

const showAdd = ref(false)
const showPay = ref(false)

const selectedBill = ref(null)

/* Blok Status */
const showPaymentDetail = ref(false)
const selectedPaymentBill = ref(null)

function openPaymentDetail(bill) {
  selectedPaymentBill.value = bill
  showPaymentDetail.value = true
}

function closePaymentDetail() {
  showPaymentDetail.value = false
  selectedPaymentBill.value = null
}

const paymentGroupsByYear = computed(() => {
  const bill = selectedPaymentBill.value

  if (!bill?.payments?.length) return []

  const groups = {}

  bill.payments.forEach(payment => {
    const dateStr =
      payment.payment_date ||
      payment.date ||
      payment.created_at

    const year = dateStr
      ? new Date(dateStr).getFullYear()
      : 'Tanpa Tahun'

    if (!groups[year]) groups[year] = []

    groups[year].push(payment)
  })

  return Object.entries(groups)
    .sort((a, b) => Number(b[0]) - Number(a[0]))
    .map(([year, payments]) => ({
      year,
      payments: payments.sort((a, b) => {
        const da = new Date(a.payment_date || a.date || a.created_at)
        const db = new Date(b.payment_date || b.date || b.created_at)
        return db - da
      }),
    }))
})

function getPaymentTotal(payment) {
  return payment.items?.reduce(
    (sum, item) => sum + Number(item.amount || 0),
    0
  ) || 0
}
/* End Blok Status */

const paymentDate = ref(
  new Date().toISOString().slice(0, 10)
)

const paymentMethod = ref(null)
const paymentNote = ref('')
const paymentIsTalangan = ref(false)

/* =========================
TALANGAN (FLAG & MODAL LUNASI)
========================= */

const showLunasiTalanganModal = ref(false)
const selectedTalanganBill = ref(null)
const selectedTalanganPayment = ref(null)
const lunasiNote = ref('')
const isSubmittingLunasi = ref(false)

function getTalanganPayments(bill) {
  return (bill?.payments || []).filter(p => Boolean(p?.is_talangan))
}

function hasTalangan(bill) {
  return getTalanganPayments(bill).length > 0
}

function openLunasiTalangan(bill) {
  const list = getTalanganPayments(bill)
  if (!list.length) return

  selectedTalanganBill.value = bill
  selectedTalanganPayment.value = list[0]
  lunasiNote.value = ''
  showLunasiTalanganModal.value = true
}

function closeLunasiTalangan() {
  showLunasiTalanganModal.value = false
  selectedTalanganBill.value = null
  selectedTalanganPayment.value = null
  lunasiNote.value = ''
}

async function submitLunasiTalangan() {
  if (!selectedTalanganPayment.value?.id || isSubmittingLunasi.value) return

  isSubmittingLunasi.value = true
  try {
    await axios.patch(`/payments/${selectedTalanganPayment.value.id}/lunasi-talangan`, {
      note: lunasiNote.value || null,
    })

    closeLunasiTalangan()

    router.visit(window.location.pathname, {
      data: {
        month: props.filter?.month ?? filter.value.month,
        year: props.filter?.year ?? filter.value.year,
        q: props.filter?.q ?? filter.value.q,
        status: props.filter?.status ?? filter.value.status,
      },
      preserveState: false,
      preserveScroll: true,
    })
  } catch (e) {
    alert(
      e.response?.data?.message ||
      e.response?.data?.error ||
      'Gagal melunasi talangan'
    )
  } finally {
    isSubmittingLunasi.value = false
  }
}

/* =========================
WATCH RESET
========================= */

watch(() => selectedBill.value, (val) => {
  if (!val || !val.items) return

  val.items.forEach(i => {
    i.checked = false
    i.pay_amount = 0
  })
})

/* =========================
HELPERS
========================= */

function formatRupiah(val) {
  const n = toNumber(val)
  return 'Rp ' + n.toLocaleString()
}

function toNumber(val) {
  if (val === null || val === undefined) return 0
  if (typeof val === 'number') return Number.isFinite(val) ? val : 0
  if (typeof val === 'string') {
    const cleaned = val.trim().replace(/[^\d.-]/g, '')
    if (cleaned === '' || cleaned === '-' || cleaned === '.' || cleaned === '-.') return 0
    const n = Number(cleaned)
    return Number.isFinite(n) ? n : 0
  }
  const n = Number(val)
  return Number.isFinite(n) ? n : 0
}

function getItem(bill, name) {
  const key = String(name || '').toLowerCase()
  return bill.items?.find(
    i => String(i.product?.name || '').toLowerCase() === key
  )
}

function getTotalItem(item) {
  if (!item) return 0

  return (item.qty || 0) *
         (item.price || 0)
}

function getStatus(bill) {
  const paid = toNumber(bill?.total_paid)
  const amount = toNumber(bill?.total_amount)

  if (paid <= 0)
    return 'Belum Bayar'

  if (paid < amount)
    return 'Partial'

  return 'Lunas'
}

function statusBadgeClass(status) {
  if (status === 'Lunas') return 'bg-green-100 text-green-700'
  if (status === 'Partial') return 'bg-yellow-100 text-yellow-700'
  return 'bg-red-100 text-red-700'
}

/* =========================
SUMMARY
========================= */

const totalSiswa = computed(() =>
  props.bills.length
)

/* =========================
SUMMARY FILTER (CLIENT SIDE)
========================= */

const summaryFilter = ref({
  month: filter.value.month,
  year: filter.value.year,
})

watch(
  () => [filter.value.month, filter.value.year],
  ([month, year]) => {
    summaryFilter.value.month = month
    summaryFilter.value.year = year
  }
)

const summaryBillsForPeriod = computed(() => {
  const month = Number(summaryFilter.value.month)
  const year = Number(summaryFilter.value.year)
  const source = props.summaryBills?.length ? props.summaryBills : props.bills

  return (source || []).filter(b => {
    if (b?.month === undefined || b?.year === undefined) return true
    return Number(b.month) === month && Number(b.year) === year
  })
})

function uniqueBillsFromList(bills) {
  const map = new Map()

  for (const bill of bills || []) {
    const nameKey = (bill.student?.name || '').trim().toLowerCase()
    const phoneKey = String(bill.student?.phone || '').replace(/\D/g, '')
    const key = `${nameKey}__${phoneKey}` || `student-${bill.student?.id || bill.id}`

    if (!map.has(key)) {
      map.set(key, bill)
    }
  }

  return Array.from(map.values())
}

const summaryBills = computed(() => uniqueBillsFromList(summaryBillsForPeriod.value))

const totalSiswaSummary = computed(() => summaryBills.value.length)

function getBillItemAmountByName(bill, name) {
  const item = getItem(bill, name)
  if (!item) return 0
  const subtotal = toNumber(item.subtotal)
  if (subtotal > 0) return subtotal
  return toNumber(getTotalItem(item))
}

function getBillItemPaidByName(bill, name) {
  const item = getItem(bill, name)
  if (!item) return 0
  return toNumber(item.paid_amount)
}

function getBillItemRemainingByName(bill, name) {
  return Math.max(
    0,
    getBillItemAmountByName(bill, name) - getBillItemPaidByName(bill, name)
  )
}

const totalTagihanInfak = computed(() =>
  summaryBills.value.reduce(
    (s, b) => s + getBillItemAmountByName(b, 'infak'),
    0
  )
)

const totalTagihanMedia = computed(() =>
  summaryBills.value.reduce(
    (s, b) => s + getBillItemAmountByName(b, 'media'),
    0
  )
)

const totalTagihanTabloid = computed(() =>
  summaryBills.value.reduce(
    (s, b) => s + getBillItemAmountByName(b, 'tabloid'),
    0
  )
)

const totalDibayarInfak = computed(() =>
  summaryBills.value.reduce(
    (s, b) => s + getBillItemPaidByName(b, 'infak'),
    0
  )
)

const totalDibayarMedia = computed(() =>
  summaryBills.value.reduce(
    (s, b) => s + getBillItemPaidByName(b, 'media'),
    0
  )
)

const totalDibayarTabloid = computed(() =>
  summaryBills.value.reduce(
    (s, b) => s + getBillItemPaidByName(b, 'tabloid'),
    0
  )
)

const tunggakanInfak = computed(() =>
  summaryBills.value.reduce(
    (s, b) => s + getBillItemRemainingByName(b, 'infak'),
    0
  )
)

const tunggakanMedia = computed(() =>
  summaryBills.value.reduce(
    (s, b) => s + getBillItemRemainingByName(b, 'media'),
    0
  )
)

const tunggakanTabloid = computed(() =>
  summaryBills.value.reduce(
    (s, b) => s + getBillItemRemainingByName(b, 'tabloid'),
    0
  )
)

/* =========================
PAYMENT
========================= */

function openPay(bill) {
  if (isBillLunas(bill)) {
    alert('Tagihan ini sudah lunas')
    return
  }

  selectedBill.value = {
    ...bill,
    id: bill.id || null,
    student_id: bill.student_id || bill.student?.id,
    month: bill.month || props.filter?.month,
    year: bill.year || props.filter?.year,
  }

  showPay.value = true

  paymentDate.value = new Date().toISOString().slice(0, 10)
  paymentMethod.value = props.paymentMethods?.[0]?.id ?? null
  paymentNote.value = ''
  paymentIsTalangan.value = false

  if (!selectedBill.value?.items) return

  selectedBill.value.items.forEach(i => {
    i.checked = false
    i.pay_amount = 0
  })
}

const totalBayar = computed(() => {
  if (!selectedBill.value)
    return 0

  return selectedBill.value.items
    .reduce((sum, i) => {
      if (i.checked)
        return sum + (i.pay_amount || 0)

      return sum
    }, 0)
})

async function submitBayar() {
  try {
    if (!selectedBill.value) {
      alert('Pilih tagihan terlebih dahulu')
      return
    }

    const items = selectedBill.value.items
      .filter(i => (i.checked || i.pay_amount > 0) && i.pay_amount > 0)
      .map(i => ({
        id: i.id || null,
        product_id: i.product_id,
        amount: i.pay_amount,
      }))

    if (!items.length) {
      alert('Minimal pilih pembayaran')
      return
    }

    if (!paymentMethod.value) {
      alert('Pilih metode pembayaran')
      return
    }

    const studentId = selectedBill.value.student_id || selectedBill.value.student?.id
    const month = selectedBill.value.month || props.filter?.month
    const year = selectedBill.value.year || props.filter?.year

    if (!studentId || !month || !year) {
      alert('Data siswa atau periode bulan/tahun tidak valid.')
      return
    }

    const payload = {
      bill_id: selectedBill.value.id || null,
      student_id: studentId,
      month,
      year,
      payment_date: paymentDate.value,
      payment_method_id: paymentMethod.value,
      is_talangan: Boolean(paymentIsTalangan.value),
      note: paymentNote.value,
      items,
    }

    const res = await axios.post('/payments', payload)

    alert(res.data.message)
    showPay.value = false
    paymentIsTalangan.value = false

    router.visit(window.location.pathname, {
      data: {
        month: props.filter?.month,
        year: props.filter?.year,
        q: props.filter?.q,
        status: props.filter?.status,
      },
      preserveState: false,
      preserveScroll: true,
    })
  } catch (e) {
    alert(
      e.response?.data?.message ||
      e.response?.data?.error ||
      'Gagal simpan'
    )
  }
}

/* =========================
STUDENT
========================= */

const globalPrice = {
  media: 10000,
  tabloid: 10000,
}

const form = ref({
  id: null,
  name: '',
  phone: '',
  pic_id: '',
  infak: '',

  media: {
    active: false,
    price: globalPrice.media,
    qty: 1,
  },

  tabloid: {
    active: false,
    price: globalPrice.tabloid,
    qty: 1,
  },
})

function resetForm() {
  form.value = {
    id: null,
    name: '',
    phone: '',
    pic_id: '',
    infak: '',

    media: {
      active: false,
      price: globalPrice.media,
      qty: 1,
    },

    tabloid: {
      active: false,
      price: globalPrice.tabloid,
      qty: 1,
    },
  }
}

const currentBill = ref(null)

function editStudent(bill) {
  const student = bill.student

  form.value = {
    id: student.id,
    name: student.name || '',
    phone: student.phone || '',
    pic_id: student.pic_id || '',
    infak: student.infak || 0,

    media: {
      active: student.media?.active ?? !!student.media_active,
      qty: student.media?.qty ?? student.media_qty ?? 1,
      price: student.media?.price ?? student.media_price ?? globalPrice.media,
    },

    tabloid: {
      active: student.tabloid?.active ?? !!student.tabloid_active,
      qty: student.tabloid?.qty ?? student.tabloid_qty ?? 1,
      price: student.tabloid?.price ?? student.tabloid_price ?? globalPrice.tabloid,
    },
  }

  currentBill.value = bill
  showAdd.value = true
}

function isFinancialLocked() {
  if (!currentBill.value)
    return false

  return hasPayment(currentBill.value)
}

function saveStudent() {
  const payload = {
    ...form.value,
    phone: form.value.phone || '',
    media: {
      active: form.value.media.active,
      price: form.value.media.price || globalPrice.media,
      qty: form.value.media.qty || 1,
    },
    tabloid: {
      active: form.value.tabloid.active,
      price: form.value.tabloid.price || globalPrice.tabloid,
      qty: form.value.tabloid.qty || 1,
    },
  }

  const isEdit = !!form.value.id

  const req = isEdit
    ? axios.post(`/students/${form.value.id}`, {
        ...payload,
        _method: 'PUT',
      })
    : axios.post('/students', payload)

  req
    .then(() => {
      showAdd.value = false
      router.reload()
    })
    .catch(err => {
      console.error('SAVE ERROR', err.response?.data || err)
      alert(
        err.response?.data?.message ||
        (isEdit ? 'Gagal update' : 'Gagal simpan')
      )
    })
}

/* =========================
WHATSAPP
========================= */

function hasValidPhone(bill) {
  const digits = String(bill?.student?.phone || '').replace(/\D/g, '')
  return digits.length > 0
}

function generateWA(bill) {
  const s = bill?.student || {}
  const rawDigits = String(s.phone || '').replace(/\D/g, '')
  if (!rawDigits) {
    return 'javascript:void(0)'
  }

  let total = 0

  let msg =
`Kepada Yth. ${s.name}

Berikut rincian tagihan Anda

`

  const infak = getItem(bill, 'infak')
  const media = getItem(bill, 'media')
  const tabloid = getItem(bill, 'tabloid')

  if (infak) {
    msg += `Infak : ${formatRupiah(infak.subtotal)}\n`
    total += Number(infak.subtotal)
  }

  if (media) {
    msg += `Media : ${formatRupiah(media.subtotal)}\n`
    total += Number(media.subtotal)
  }

  if (tabloid) {
    msg += `Tabloid : ${formatRupiah(tabloid.subtotal)}\n`
    total += Number(tabloid.subtotal)
  }

  msg += `\n------\nTotal : ${formatRupiah(total)}`

  const phone = rawDigits.replace(/^0/, '62')

  return `https://wa.me/${phone}?text=${encodeURIComponent(msg)}`
}

/* ============= HELPER TANGGAL ============== */

const monthNames = [
  'Januari',
  'Februari',
  'Maret',
  'April',
  'Mei',
  'Juni',
  'Juli',
  'Agustus',
  'September',
  'Oktober',
  'November',
  'Desember',
]

/* ==== HELPER CEK LUNAS ====== */
function isLunas(item) {
  return Number(item.paid_amount || 0)
       >= Number(item.subtotal || 0)
}

/* HELPER */
function remaining(item) {
  return (
    Number(item.subtotal || 0)
    - Number(item.paid_amount || 0)
  )
}

function getItemStatus(item) {
  const sisa = remaining(item)

  if (sisa <= 0) return 'Lunas'

  if (item.paid_amount > 0)
    return 'Partial'

  return 'Belum Bayar'
}

function itemStatusClass(item) {
  const status = getItemStatus(item)

  if (status === 'Partial')
    return 'text-yellow-600 font-medium'

  if (status === 'Belum Bayar')
    return 'text-red-600 font-medium'

  return 'text-green-600'
}

/* Script Multi Payment */
const showStudentBillsModal = ref(false)
const studentBillsData = ref({
  student: null,
  bills: [],
})

async function openStudentBillsModal(studentId) {
  try {
    const res = await axios.get(`/students/${studentId}/bills`)
    studentBillsData.value = res.data
    showStudentBillsModal.value = true
  } catch (e) {
    alert(
      e.response?.data?.message ||
      'Gagal ambil rincian tagihan siswa'
    )
  }
}

/* =========================
FUNGSI RUPIAH
========================= */
const displayRupiah = (value) => {
  if (!value || value === 0) return '-'
  return formatRupiah(value)
}

function isBillLunas(bill) {
  return Number(bill?.total_paid || 0) >= Number(bill?.total_amount || 0)
}

function hasPayment(bill) {
  return Number(bill?.total_paid || 0) > 0
}

const uniqueBills = computed(() => {
  const map = new Map()
  const isTalanganFilter = filter.value.status === 'talangan'

  for (const bill of props.bills || []) {
    if (isTalanganFilter && !hasTalangan(bill)) {
      continue
    }

    const nameKey = (bill.student?.name || '').trim().toLowerCase()
    const phoneKey = String(bill.student?.phone || '').replace(/\D/g, '')
    const key = `${nameKey}__${phoneKey}` || `student-${bill.student?.id || bill.id}`

    if (!map.has(key)) {
      map.set(key, bill)
    }
  }

  return Array.from(map.values())
})
</script>

<template>
  <AppLayout>
    <div class="space-y-3 relative">
      <!-- HEADER -->
      <div class="flex items-center justify-between gap-2">
        <h1 class="font-bold text-lg">Dashboard</h1>

        <div class="flex items-center gap-2">
          <button
            type="button"
            @click="exportXls"
            class="bg-emerald-600 text-white px-3 py-2 rounded text-sm"
          >
            Export
          </button>

          <button
            type="button"
            @click="logout"
            class="bg-gray-800 text-white px-3 py-2 rounded text-sm"
          >
            Logout
          </button>
        </div>
      </div>

      <!-- SUMMARY (Mobile Compact) -->
      <div class="bg-white rounded-xl shadow">
        <div class="flex flex-wrap items-center justify-between gap-2 p-3 border-b">
          <div class="font-semibold text-sm">Ringkasan</div>

          <div class="flex flex-wrap items-center gap-2">
            <select
              v-model="summaryFilter.month"
              class="border px-3 py-2 rounded min-w-40 text-sm"
            >
              <option v-for="m in 12" :key="m" :value="m">
                {{ monthNames[m - 1] }}
              </option>
            </select>

            <select
              v-model="summaryFilter.year"
              class="border px-3 py-2 rounded min-w-28 text-sm"
            >
              <option
                v-for="y in [now.getFullYear() - 1, now.getFullYear(), now.getFullYear() + 1]"
                :key="y"
                :value="y"
              >
                {{ y }}
              </option>
            </select>
          </div>
        </div>

        <div class="p-3 grid grid-cols-2 gap-3 text-sm">
          <div class="rounded-lg bg-gray-50 p-2">
            <div class="text-[11px] text-gray-500">Jumlah Siswa</div>
            <div class="font-bold text-base">{{ totalSiswaSummary }}</div>
          </div>

          <div class="rounded-lg bg-gray-50 p-2">
            <div class="text-[11px] text-gray-500">Tunggakan (Total)</div>
            <div class="font-bold text-base text-red-700">
              {{ formatRupiah(tunggakanInfak + tunggakanMedia + tunggakanTabloid) }}
            </div>
          </div>

          <div class="rounded-lg bg-white border p-2 col-span-2">
            <div class="text-[11px] text-gray-500 mb-1">Total Tagihan</div>
            <div class="grid grid-cols-3 gap-2">
              <div>
                <div class="text-[11px] text-gray-500">Infak</div>
                <div class="font-semibold">{{ formatRupiah(totalTagihanInfak) }}</div>
              </div>
              <div>
                <div class="text-[11px] text-gray-500">Media</div>
                <div class="font-semibold">{{ formatRupiah(totalTagihanMedia) }}</div>
              </div>
              <div>
                <div class="text-[11px] text-gray-500">Tabloid</div>
                <div class="font-semibold">{{ formatRupiah(totalTagihanTabloid) }}</div>
              </div>
            </div>
          </div>

          <div class="rounded-lg bg-green-50 p-2 col-span-2">
            <div class="text-[11px] text-gray-600 mb-1">Total Dibayar</div>
            <div class="grid grid-cols-3 gap-2">
              <div>
                <div class="text-[11px] text-gray-600">Infak</div>
                <div class="font-semibold text-green-700">{{ formatRupiah(totalDibayarInfak) }}</div>
              </div>
              <div>
                <div class="text-[11px] text-gray-600">Media</div>
                <div class="font-semibold text-green-700">{{ formatRupiah(totalDibayarMedia) }}</div>
              </div>
              <div>
                <div class="text-[11px] text-gray-600">Tabloid</div>
                <div class="font-semibold text-green-700">{{ formatRupiah(totalDibayarTabloid) }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- FILTER (Mobile) -->
      <div class="bg-white rounded-xl shadow p-3 space-y-2">
        <div class="grid grid-cols-2 gap-2">
          <select
            v-model="filter.month"
            @change="applyFilter"
            class="border px-3 py-2 rounded w-full"
          >
            <option v-for="m in 12" :key="m" :value="m">
              {{ monthNames[m - 1] }}
            </option>
          </select>

          <select
            v-model="filter.year"
            @change="applyFilter"
            class="border px-3 py-2 rounded w-full"
          >
            <option
              v-for="y in [now.getFullYear() - 1, now.getFullYear(), now.getFullYear() + 1]"
              :key="y"
              :value="y"
            >
              {{ y }}
            </option>
          </select>
        </div>

        <input
            v-model="filter.q"
            @input="onInputSearch"
            @keyup.enter="applyFilter"
            type="text"
            placeholder="Cari nama..."
            class="border px-3 py-2 rounded w-full"
        />

        <div class="flex items-center gap-2">
          <select
            v-model="filter.status"
            @change="applyFilter"
            class="border px-3 py-2 rounded flex-1"
          >
            <option value="">Semua status</option>
            <option value="belum_bayar">Belum bayar</option>
            <option value="partial">Partial</option>
            <option value="lunas">Lunas</option>
            <option value="talangan">Talangan</option>
          </select>

          <button
            type="button"
            @click="resetForm(); showAdd = true"
            class="bg-blue-600 text-white px-3 py-2 rounded"
          >
            + Siswa
          </button>
        </div>
      </div>

      <!-- LIST (Mobile Cards) -->
      <div class="space-y-2">
        <div
          v-for="bill in uniqueBills"
          :key="bill.id"
          class="bg-white rounded-xl shadow p-3"
        >
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="flex items-center gap-1.5 flex-wrap">
                <button
                  type="button"
                  @click="openStudentBillsModal(bill.student.id)"
                  class="font-semibold text-left text-blue-600 hover:underline"
                >
                  {{ bill.student.name }}
                </button>

                <button
                  v-if="hasTalangan(bill)"
                  type="button"
                  @click.stop="openLunasiTalangan(bill)"
                  title="Status Talangan — klik untuk melunasi"
                  class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 border border-amber-300 hover:bg-amber-200 transition cursor-pointer"
                >
                  <span aria-hidden="true">🔥</span>
                  <span>TALANGAN</span>
                </button>
              </div>

              <div class="text-xs text-gray-500 mt-0.5">
                PIC: {{ bill.student.pic?.name || '-' }}
              </div>
            </div>

            <button
              type="button"
              class="shrink-0 px-2 py-1 rounded-full text-xs font-semibold"
              :class="statusBadgeClass(getStatus(bill))"
              @click="openPaymentDetail(bill)"
            >
              {{ getStatus(bill) }}
            </button>
          </div>

          <div class="mt-3 grid grid-cols-3 gap-2 text-sm">
            <div class="rounded-lg bg-gray-50 p-2">
              <div class="text-[11px] text-gray-500">Infak</div>
              <div class="font-semibold">{{ formatRupiah(getItem(bill, 'infak')?.subtotal) }}</div>
            </div>

            <div class="rounded-lg bg-gray-50 p-2">
              <div class="text-[11px] text-gray-500">Media</div>
              <div class="font-semibold">
                {{ displayRupiah(getTotalItem(getItem(bill, 'media'))) }}
              </div>
            </div>

            <div class="rounded-lg bg-gray-50 p-2">
              <div class="text-[11px] text-gray-500">Tabloid</div>
              <div class="font-semibold">
                {{ displayRupiah(getTotalItem(getItem(bill, 'tabloid'))) }}
              </div>
            </div>
          </div>

          <template v-for="payment in (bill.payments || [])" :key="payment.id">
            <div v-if="payment?.note || payment?.is_talangan" class="mt-2 text-xs text-gray-500 italic">
                <span
  v-if="payment?.is_talangan"
  class="inline-flex items-center gap-1 not-italic font-semibold text-amber-700 mr-1"
>
  <svg
    xmlns="http://w3.org"
    viewBox="0 0 20 20"
    fill="currentColor"
    class="w-3.5 h-3.5 text-red-600 shrink-0"
  >
    <path
      fill-rule="evenodd"
      d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z"
      clip-rule="evenodd"
    />
  </svg>
  <!-- Teks opsional jika ada, misal: Talangan -->
</span>

              <span v-if="payment?.note">"{{ payment.note }}"</span>
            </div>
          </template>

          <div class="mt-3 grid grid-cols-2 gap-2">
            <button
              type="button"
              @click="openPay(bill)"
              :disabled="isBillLunas(bill)"
              :class="[
                'w-full px-3 py-2 rounded text-white font-semibold',
                isBillLunas(bill) ? 'bg-gray-400 cursor-not-allowed' : 'bg-green-600'
              ]"
            >
              Bayar
            </button>

            <button
              type="button"
              @click="editStudent(bill)"
              class="w-full px-3 py-2 rounded bg-blue-600 text-white font-semibold"
            >
              Edit
            </button>

            <a
              v-if="hasValidPhone(bill)"
              :href="generateWA(bill)"
              target="_blank"
              rel="noopener noreferrer"
              class="w-full px-3 py-2 rounded bg-yellow-500 text-white font-semibold text-center"
            >
              Tagih
            </a>
            <span
              v-else
              class="w-full px-3 py-2 rounded bg-gray-200 text-gray-400 font-semibold text-center cursor-not-allowed"
            >
              Tagih
            </span>

            <button
              type="button"
              @click="excludeBill(bill)"
              class="w-full px-3 py-2 rounded bg-red-600 text-white font-semibold"
            >
              Hapus
            </button>
          </div>
        </div>
      </div>

      <!-- MODAL TAMBAH / EDIT SISWA -->
      <div v-if="showAdd" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white p-4 rounded-xl w-full max-w-md space-y-4 max-h-[85vh] overflow-y-auto">
          <h2 class="font-bold text-lg">
            {{ form.id ? 'Edit Siswa' : 'Tambah Siswa' }}
          </h2>
          <div
            v-if="isFinancialLocked()"
            class="bg-red-50 border border-red-200 text-red-600 p-2 rounded text-sm"
          >
            Bulan ini sudah ada pembayaran.
            Nilai Infak / Media / Tabloid tidak dapat diubah.
          </div>

          <input v-model="form.name" placeholder="Nama" class="w-full border p-2 rounded" />
          <input v-model="form.phone" placeholder="No HP" class="w-full border p-2 rounded" />

          <select v-model="form.pic_id" class="w-full border p-2 rounded">
            <option value="">Pilih PIC</option>
            <option
              v-for="s in picOptions.filter(s => s.id !== form.id)"
              :key="s.id"
              :value="s.id"
            >
              {{ s.name }} - {{ s.phone ?? '-' }}
            </option>
          </select>

          <input
            type="number"
            v-model="form.infak"
            :disabled="isFinancialLocked()"
            class="w-full border p-2 rounded"
            :class="{
              'bg-gray-100 cursor-not-allowed': isFinancialLocked()
            }"
            placeholder="Infak"
          />

          <div class="space-y-2 border p-3 rounded">
            <label class="flex items-center gap-2">
              <input type="checkbox" v-model="form.media.active" :disabled="isFinancialLocked()" />
              <span class="font-medium">Media</span>
            </label>

            <div v-if="form.media.active" class="grid grid-cols-2 gap-2">
              <input
                type="number"
                v-model="form.media.qty"
                :disabled="isFinancialLocked()"
                min="1"
                class="border p-2 rounded"
                :class="{ 'bg-gray-100 cursor-not-allowed': isFinancialLocked() }"
                placeholder="Qty"
              />

              <input
                type="number"
                v-model="form.media.price"
                :disabled="isFinancialLocked()"
                min="0"
                class="border p-2 rounded"
                :class="{ 'bg-gray-100 cursor-not-allowed': isFinancialLocked() }"
                placeholder="Harga"
              />

              <input
                type="text"
                :value="formatRupiah((form.media.qty || 0) * (form.media.price || 0))"
                disabled
                class="col-span-2 border p-2 rounded bg-gray-100"
                placeholder="Total"
              />
            </div>
          </div>

          <div class="space-y-2 border p-3 rounded">
            <label class="flex items-center gap-2">
              <input type="checkbox" v-model="form.tabloid.active" :disabled="isFinancialLocked()" />
              <span class="font-medium">Tabloid</span>
            </label>

            <div v-if="form.tabloid.active" class="grid grid-cols-2 gap-2">
              <input
                type="number"
                v-model="form.tabloid.qty"
                :disabled="isFinancialLocked()"
                min="1"
                class="border p-2 rounded"
                placeholder="Qty"
              />

              <input
                type="number"
                v-model="form.tabloid.price"
                :disabled="isFinancialLocked()"
                min="0"
                class="border p-2 rounded"
                placeholder="Harga"
              />

              <input
                type="text"
                :value="formatRupiah((form.tabloid.qty || 0) * (form.tabloid.price || 0))"
                disabled
                class="col-span-2 border p-2 rounded bg-gray-100"
                placeholder="Total"
              />
            </div>
          </div>

          <button
            type="button"
            @click.stop.prevent="saveStudent"
            class="bg-blue-600 text-white w-full py-2 rounded font-semibold"
          >
            Simpan
          </button>
          <button type="button" @click="showAdd = false" class="text-sm text-gray-500 w-full">
            Tutup
          </button>
        </div>
      </div>

      <!-- Modal Multi Payment-->
      <div
        v-if="showStudentBillsModal"
        class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
      >
        <div class="bg-white p-4 rounded-xl w-full max-w-3xl max-h-[85vh] overflow-y-auto">
          <h2 class="font-bold text-lg mb-3">
            Rincian Tagihan — {{ studentBillsData.student?.name }}
          </h2>

          <div class="space-y-4">
            <div
              v-for="bill in studentBillsData.bills"
              :key="bill.id"
              class="border rounded-lg p-3"
            >
              <div class="flex justify-between items-center mb-2">
                <div class="font-semibold">
                  {{ monthNames[bill.month - 1] }} {{ bill.year }}
                </div>

                <div
                  :class="{
                    'text-green-600': getStatus(bill) === 'Lunas',
                    'text-yellow-600': getStatus(bill) === 'Partial',
                    'text-red-600': getStatus(bill) === 'Belum Bayar'
                  }"
                  class="font-medium"
                >
                  {{ getStatus(bill) }}
                </div>
              </div>

              <div class="space-y-1 text-sm">
                <div
                  v-for="item in bill.items"
                  :key="item.id"
                  class="flex justify-between"
                >
                  <div>{{ item.product?.name }}</div>
                  <div>
                    {{ formatRupiah(item.subtotal) }}
                    <span class="ml-2" :class="itemStatusClass(item)">
                      (sisa {{ formatRupiah(remaining(item)) }})
                    </span>
                  </div>
                </div>
              </div>

              <div class="border-t mt-2 pt-2 text-sm flex justify-between">
                <div>Total</div>
                <div class="font-medium">{{ formatRupiah(bill.total_amount) }}</div>
              </div>

              <div class="text-sm flex justify-between">
                <div>Dibayar</div>
                <div class="font-medium text-green-600">{{ formatRupiah(bill.total_paid) }}</div>
              </div>

              <div class="text-sm flex justify-between">
                <div>Tunggakan</div>
                <div class="font-medium text-red-600">
                  {{ formatRupiah((bill.total_amount || 0) - (bill.total_paid || 0)) }}
                </div>
              </div>
            </div>
          </div>

          <button
            type="button"
            @click="showStudentBillsModal = false"
            class="mt-4 text-sm text-gray-500"
          >
            Tutup
          </button>
        </div>
      </div>

      <!-- MODAL DETAIL PEMBAYARAN -->
      <div
        v-if="showPaymentDetail"
        class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
      >
        <div class="bg-white w-full max-w-2xl rounded-xl shadow-lg p-4 max-h-[85vh] overflow-y-auto">
          <div class="flex items-start justify-between mb-4">
            <div>
              <h2 class="text-lg font-bold">Detail Pembayaran</h2>
              <div class="text-sm text-gray-600">
                {{ selectedPaymentBill?.student?.name }}
              </div>
            </div>

            <button @click="closePaymentDetail" class="text-gray-500 hover:text-gray-700">
              ✕
            </button>
          </div>

          <div class="mb-4 grid grid-cols-3 gap-3 text-sm">
            <div class="bg-gray-50 rounded-lg p-3">
              <div class="text-gray-500">Total Tagihan</div>
              <div class="font-semibold">
                {{ formatRupiah(selectedPaymentBill?.total_amount) }}
              </div>
            </div>

            <div class="bg-green-50 rounded-lg p-3">
              <div class="text-gray-500">Total Dibayar</div>
              <div class="font-semibold text-green-700">
                {{ formatRupiah(selectedPaymentBill?.total_paid) }}
              </div>
            </div>

            <div class="bg-red-50 rounded-lg p-3">
              <div class="text-gray-500">Sisa</div>
              <div class="font-semibold text-red-700">
                {{
                  formatRupiah(
                    (selectedPaymentBill?.total_amount || 0) -
                    (selectedPaymentBill?.total_paid || 0)
                  )
                }}
              </div>
            </div>
          </div>

          <div
            v-if="!selectedPaymentBill?.payments?.length"
            class="text-sm text-gray-500 border rounded-lg p-4"
          >
            Belum ada riwayat pembayaran.
          </div>

          <div v-else class="space-y-5">
            <div v-for="group in paymentGroupsByYear" :key="group.year" class="space-y-3">
              <div class="sticky top-0 bg-white py-1 border-b font-semibold">
                Tahun {{ group.year }}
              </div>

              <div
                v-for="payment in group.payments"
                :key="payment.id"
                class="border rounded-xl p-3 space-y-2"
              >
                <div class="flex items-start justify-between gap-3">
                  <div class="text-sm">
                    <div class="font-medium flex items-center gap-2 flex-wrap">
                      <span>
                        {{
                          payment.payment_date ||
                          payment.date ||
                          payment.created_at
                        }}
                      </span>
                      <span
                        v-if="payment?.is_talangan"
                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 border border-amber-300"
                      >
                        🔥 TALANGAN
                      </span>
                    </div>

                    <div class="text-gray-500">
                      Metode: {{ payment.payment_method?.name || payment.paymentMethod?.name || '-' }}
                    </div>

                    <div v-if="payment.note" class="text-gray-500">
                      Catatan: {{ payment.note }}
                    </div>
                  </div>

                  <div class="text-right">
                    <div class="text-xs text-gray-500">Total</div>
                    <div class="font-semibold text-green-700">
                      {{ formatRupiah(getPaymentTotal(payment)) }}
                    </div>
                  </div>
                </div>

                <div class="border-t pt-2 space-y-1">
                  <div
                    v-for="item in payment.items"
                    :key="item.id"
                    class="flex items-center justify-between text-sm"
                  >
                    <div>
                      {{ item.bill_item?.product?.name || item.billItem?.product?.name || 'Item' }}
                    </div>
                    <div class="font-medium">{{ formatRupiah(item.amount) }}</div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="mt-4 flex justify-end">
            <button
              @click="closePaymentDetail"
              class="px-4 py-2 rounded bg-gray-100 hover:bg-gray-200 text-sm"
            >
              Tutup
            </button>
          </div>
        </div>
      </div>

      <!-- MODAL BAYAR -->
      <div
        v-if="showPay"
        class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
      >
        <div class="bg-white p-4 rounded-xl w-full max-w-md">
          <h2 class="font-bold mb-3">
            Bayar - {{ selectedBill?.student.name }}
          </h2>

          <div class="space-y-3 max-h-80 overflow-y-auto">
            <div
              v-for="item in selectedBill?.items"
              :key="item.id"
              class="border p-2 rounded"
            >
              <label class="flex items-center gap-2">
                <input type="checkbox" v-model="item.checked" />
                {{ item.product.name }}
              </label>

              <div class="text-xs text-gray-500">
                Tagihan: {{ formatRupiah(item.subtotal) }}
              </div>

              <div class="text-xs" :class="itemStatusClass(item)">
                Sisa: {{ formatRupiah(remaining(item)) }}
              </div>

              <input
                v-if="item.checked"
                type="number"
                v-model.number="item.pay_amount"
                placeholder="Nominal bayar"
                class="w-full mt-1 border p-2 rounded"
              />
            </div>
          </div>

          <div class="mt-3 text-sm">
            Total Bayar: <b>{{ formatRupiah(totalBayar) }}</b>
          </div>

          <select v-model="paymentMethod" class="w-full border p-2 rounded mt-2">
            <option :value="null">Pilih Metode Pembayaran</option>
            <option v-for="method in paymentMethods" :key="method.id" :value="method.id">
              {{ method.name }}
            </option>
          </select>

          <div class="mb-3 mt-2">
            <label class="text-sm font-medium">Tanggal Pembayaran</label>
            <input type="date" v-model="paymentDate" class="w-full border p-2 rounded" />
          </div>

          <label class="flex items-center gap-2 mt-2 mb-2 select-none cursor-pointer">
            <input
              type="checkbox"
              v-model="paymentIsTalangan"
              class="rounded border-gray-300 text-amber-600 focus:ring-amber-500"
            />
            <span class="text-sm font-medium text-gray-700">
              Tandai sebagai <span class="text-amber-700 font-semibold">[TALANGAN]</span>
            </span>
          </label>

          <textarea
            v-model="paymentNote"
            placeholder="Catatan"
            class="w-full border p-2 rounded"
          />

          <div class="flex gap-2 mt-3">
            <button
              @click="submitBayar"
              class="flex-1 bg-green-600 text-white p-2 rounded font-semibold"
            >
              Simpan Pembayaran
            </button>

            <button @click="showPay=false" class="text-sm text-gray-500 px-2">
              Tutup
            </button>
          </div>
        </div>
      </div>

      <!-- MODAL LUNASI TALANGAN -->
      <div
        v-if="showLunasiTalanganModal"
        class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
      >
        <div class="bg-white p-4 rounded-xl w-full max-w-md space-y-3 shadow-xl">
          <div class="flex items-center justify-between border-b pb-2">
            <h2 class="font-bold text-base text-gray-800">
              🔥 Lunasi Talangan — {{ selectedTalanganBill?.student?.name }}
            </h2>
            <button
              type="button"
              @click="closeLunasiTalangan"
              class="text-gray-500 hover:text-gray-700"
            >
              ✕
            </button>
          </div>

          <div v-if="getTalanganPayments(selectedTalanganBill).length > 1">
            <label class="block text-xs font-medium text-gray-600 mb-1">
              Pilih Transaksi Talangan
            </label>
            <select
              v-model="selectedTalanganPayment"
              class="w-full border p-2 rounded text-sm bg-white"
            >
              <option
                v-for="p in getTalanganPayments(selectedTalanganBill)"
                :key="p.id"
                :value="p"
              >
                #{{ p.id }} — {{ p.payment_date }} ({{ p.note || 'Tanpa catatan' }})
              </option>
            </select>
          </div>

          <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-xs text-amber-900 space-y-1">
            <div><strong>Tanggal Bayar:</strong> {{ selectedTalanganPayment?.payment_date || '-' }}</div>
            <div><strong>Catatan Awal:</strong> {{ selectedTalanganPayment?.note || '-' }}</div>
            <div class="text-amber-800 pt-1">
              Melunasi akan menghapus flag & badge <strong>[TALANGAN]</strong> tanpa mengubah total pembayaran yang sudah tercatat.
            </div>
          </div>

          <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">
              Catatan Pelunasan (Opsional)
            </label>
            <textarea
              v-model="lunasiNote"
              rows="2"
              placeholder="Contoh: Sudah diganti siswa tgl 25..."
              class="w-full border p-2 rounded text-sm"
            ></textarea>
          </div>

          <div class="flex gap-2 pt-2">
            <button
              type="button"
              :disabled="isSubmittingLunasi"
              @click="submitLunasiTalangan"
              class="flex-1 bg-amber-600 hover:bg-amber-700 disabled:bg-gray-400 text-white py-2 rounded text-sm font-medium"
            >
              {{ isSubmittingLunasi ? 'Memproses...' : 'Lunasi Talangan' }}
            </button>
            <button
              type="button"
              @click="closeLunasiTalangan"
              class="px-3 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded"
            >
              Tutup
            </button>
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
