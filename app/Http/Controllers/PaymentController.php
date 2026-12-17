<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use App\Models\Payment;
use App\Models\PaymentItem;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Product;
use App\Models\Student;


class PaymentController extends Controller
{
    // public function store(Request $request)
    // {
    //     DB::beginTransaction();

    //     try {

    //         /*
    //         =========================
    //         VALIDATION
    //         =========================
    //         */

    //         $data = $request->validate([
    //             'bill_id' => ['required', 'exists:bills,id'],
    //             'payment_date' => ['required', 'date'],
    //             'payment_method_id' => ['required', 'exists:payment_methods,id'],
    //             'note' => ['nullable', 'string'],

    //             'items' => ['required', 'array', 'min:1'],
    //             'items.*.id' => ['required', 'exists:bill_items,id'],
    //             'items.*.amount' => ['required', 'numeric', 'min:1'],
    //         ]);

    //         /*
    //         =========================
    //         CREATE PAYMENT HEADER
    //         =========================
    //         */

    //         $payment = Payment::create([
    //             'bill_id' => $data['bill_id'],
    //             'payment_date' => $data['payment_date'],
    //             'payment_method_id' => $data['payment_method_id'],
    //             'note' => $data['note'] ?? null,
    //         ]);

    //         /*
    //         =========================
    //         CREATE PAYMENT ITEMS
    //         =========================
    //         */

    //         foreach ($data['items'] as $row) {

    //             $billItem = BillItem::findOrFail($row['id']);

    //             $amount = (float) $row['amount'];

    //             /*
    //             SAVE DETAIL PAYMENT
    //             */

    //             PaymentItem::create([
    //                 'payment_id' => $payment->id,
    //                 'bill_item_id' => $billItem->id,
    //                 'amount' => $amount,
    //             ]);

    //             /*
    //             UPDATE PAID AMOUNT
    //             */

    //             $billItem->increment(
    //                 'paid_amount',
    //                 $amount
    //             );
    //         }

    //         /*
    //         =========================
    //         UPDATE TOTAL BILL
    //         =========================
    //         */

    //         $bill = Bill::findOrFail($data['bill_id']);

    //         $totalPaid = $bill->items()
    //             ->sum('paid_amount');

    //         $bill->update([
    //             'total_paid' => $totalPaid,
    //         ]);

    //         DB::commit();

    //         return response()->json([
    //             'message' => 'Pembayaran berhasil disimpan',
    //             'payment_id' => $payment->id
    //         ]);

    //         $remaining =
    //             $billItem->subtotal
    //             - $billItem->paid_amount;

    //         if ($amount > $remaining) {

    //             throw new \Exception(
    //                 'Pembayaran melebihi sisa tagihan'
    //             );

    //         }

    //     } catch (\Throwable $e) {

    //         DB::rollBack();

    //         return response()->json([
    //             'message' => 'Gagal simpan',
    //             'error' => $e->getMessage()
    //         ], 500);
    //     }
    // }
//     public function store(Request $request)
// {
//     /*
//     =========================================
//     1. VALIDATION (SEBELUM DB TRANSACTION)
//     =========================================
//     */
//     $data = $request->validate([
//         'bill_id' => ['required', 'exists:bills,id'],
//         'payment_date' => ['required', 'date'],
//         'payment_method_id' => ['required', 'exists:payment_methods,id'],
//         'note' => ['nullable', 'string'],

//         'items' => ['required', 'array', 'min:1'],
//         'items.*.id' => ['required', 'exists:bill_items,id'],
//         'items.*.amount' => ['required', 'numeric', 'min:1'],
//     ]);

//     DB::beginTransaction();

//     try {
//         // Kunci baris bill utama milik student tertentu
//         $bill = Bill::lockForUpdate()->findOrFail($data['bill_id']);

//         /*
//         =========================================
//         2. CROSS-CHECK KEPEMILIKAN ITEM (SECURITY FIX)
//         =========================================
//         Pastikan semua item yang dikirim di dalam array benar-benar
//         milik bill_id ini untuk mencegah kebocoran data antar student/tagihan.
//         */
//         $itemIds = collect($data['items'])->pluck('id');

//         $validItemsCount = BillItem::where('bill_id', $bill->id)
//             ->whereIn('id', $itemIds)
//             ->count();

//         if ($validItemsCount !== count($itemIds)) {
//             throw new \Exception('Beberapa item tagihan tidak valid atau bukan milik tagihan siswa ini.');
//         }

//         /*
//         =========================================
//         3. CREATE PAYMENT HEADER
//         =========================================
//         */
//         $payment = Payment::create([
//             'bill_id' => $bill->id,
//             // 'student_id' => $bill->student_id, // Aktifkan jika tabel payments punya kolom student_id
//             'payment_date' => $data['payment_date'],
//             'payment_method_id' => $data['payment_method_id'],
//             'note' => $data['note'] ?? null,
//         ]);

//         /*
//         =========================================
//         4. CREATE PAYMENT ITEMS & VALIDASI SISA TAGIHAN
//         =========================================
//         */
//         foreach ($data['items'] as $row) {
//             $billItem = BillItem::lockForUpdate()->findOrFail($row['id']);
//             $amount = (float) $row['amount'];

//             $remaining = (float) $billItem->subtotal - (float) $billItem->paid_amount;

//             if ($amount > $remaining) {
//                 throw new \Exception('Pembayaran untuk item "' . ($billItem->name ?? $billItem->id) . '" melebihi sisa tagihan.');
//             }

//             /* SAVE DETAIL PAYMENT */
//             PaymentItem::create([
//                 'payment_id' => $payment->id,
//                 'bill_item_id' => $billItem->id,
//                 'amount' => $amount,
//             ]);

//             /* UPDATE PAID AMOUNT */
//             $billItem->increment('paid_amount', $amount);
//         }

//         /*
//         =========================================
//         5. UPDATE TOTAL BILL
//         =========================================
//         */
//         $totalPaid = $bill->items()->sum('paid_amount');

//         $bill->update([
//             'total_paid' => $totalPaid,
//         ]);

//         DB::commit();

//         return response()->json([
//             'message' => 'Pembayaran berhasil disimpan',
//             'payment_id' => $payment->id
//         ]);

//     } catch (\Throwable $e) {
//         DB::rollBack();

//         return response()->json([
//             'message' => 'Gagal simpan',
//             'error' => $e->getMessage()
//         ], 500);
//     }
// }


// public function store(Request $request)
// {
//     $data = $request->validate([
//         'bill_id'           => ['required', 'exists:bills,id'],
//         'payment_date'      => ['required', 'date'],
//         'payment_method_id' => ['required', 'exists:payment_methods,id'],
//         'note'              => ['nullable', 'string'],

//         'items'             => ['required', 'array', 'min:1'],
//         'items.*.id'        => ['required', 'exists:bill_items,id'],
//         'items.*.amount'    => ['required', 'numeric', 'min:1'],
//     ]);

//     DB::beginTransaction();

//     try {
//         $bill = Bill::lockForUpdate()->findOrFail($data['bill_id']);

//         $payment = Payment::create([
//             'bill_id'           => $bill->id,
//             'payment_date'      => $data['payment_date'],
//             'payment_method_id' => $data['payment_method_id'],
//             'note'              => $data['note'] ?? null,
//         ]);

//         foreach ($data['items'] as $row) {
//             $billItem = BillItem::lockForUpdate()->findOrFail($row['id']);
//             $amount = (float) $row['amount'];

//             if ($billItem->bill_id !== $bill->id) {
//                 throw new \Exception('Item tagihan tidak valid.');
//             }

//             $remaining = (float) $billItem->subtotal - (float) $billItem->paid_amount;
//             if ($amount > $remaining) {
//                 throw new \Exception('Pembayaran melebihi sisa tagihan.');
//             }

//             PaymentItem::create([
//                 'payment_id'   => $payment->id,
//                 'bill_item_id' => $billItem->id,
//                 'amount'       => $amount,
//             ]);

//             $billItem->increment('paid_amount', $amount);
//         }

//         // Update total paid pada bill utama
//         $totalAmount = (float) $bill->items()->sum('subtotal');
//         $totalPaid   = (float) $bill->items()->sum('paid_amount');

//         $bill->update([
//             'total_amount' => $totalAmount,
//             'total_paid'   => $totalPaid,
//         ]);

//         DB::commit();

//         return response()->json([
//             'message'    => 'Pembayaran berhasil disimpan',
//             'payment_id' => $payment->id
//         ]);

//     } catch (\Throwable $e) {
//         DB::rollBack();
//         return response()->json([
//             'message' => 'Gagal simpan',
//             'error'   => $e->getMessage()
//         ], 500);
//     }
// }


//     //Delete payment
//     public function destroy(Payment $payment)
// {
//     DB::beginTransaction();

//     try {
//         $affectedBillIds = [];

//         $payment->load('items');

//         foreach ($payment->items as $item) {
//             $billItem = BillItem::find($item->bill_item_id);

//             if ($billItem) {
//                 $billItem->paid_amount = max(
//                     0,
//                     (float) $billItem->paid_amount - (float) $item->amount
//                 );
//                 $billItem->save();

//                 $affectedBillIds[] = $billItem->bill_id;
//             }
//         }

//         $payment->delete();

//         foreach (array_unique($affectedBillIds) as $billId) {
//             $bill = Bill::find($billId);

//             if ($bill) {
//                 $bill->update([
//                     'total_paid' => $bill->items()->sum('paid_amount'),
//                 ]);
//             }
//         }

//         DB::commit();

//         return response()->json([
//             'message' => 'Pembayaran berhasil dihapus',
//         ]);
//     } catch (\Throwable $e) {
//         DB::rollBack();

//         return response()->json([
//             'message' => 'Gagal hapus pembayaran',
//             'error' => $e->getMessage(),
//         ], 500);
//     }
// }
// }


// public function store(Request $request)
// {
//     $data = $request->validate([
//         'bill_id'           => ['nullable'],
//         'student_id'        => ['required_without:bill_id', 'exists:students,id'],
//         'month'             => ['required_with:student_id', 'integer', 'min:1', 'max:12'],
//         'year'              => ['required_with:student_id', 'integer', 'min:2020'],
//         'payment_date'      => ['required', 'date'],
//         'payment_method_id' => ['required', 'exists:payment_methods,id'],
//         'note'              => ['nullable', 'string'],

//         'items'             => ['required', 'array', 'min:1'],
//         'items.*.id'        => ['nullable'],
//         'items.*.product_id'=> ['nullable', 'exists:products,id'],
//         'items.*.amount'    => ['required', 'numeric', 'min:1'],
//     ]);

//     DB::beginTransaction();

//     try {
//         $studentId = $data['student_id'] ?? null;
//         $month = $data['month'] ?? null;
//         $year = $data['year'] ?? null;

//         // 1. Ambil atau Buat Bill Utama secara presisi
//         if (empty($data['bill_id']) || $data['bill_id'] === 'null') {
//             $bill = Bill::firstOrCreate(
//                 [
//                     'student_id' => $studentId,
//                     'month'      => $month,
//                     'year'       => $year,
//                 ],
//                 [
//                     'total_amount' => 0,
//                     'total_paid'   => 0,
//                     'is_excluded'  => false,
//                 ]
//             );
//         } else {
//             $bill = Bill::lockForUpdate()->findOrFail($data['bill_id']);
//             $studentId = $bill->student_id;
//             $month = $bill->month;
//             $year = $bill->year;
//         }

//         $student = Student::with('subscriptions')->findOrFail($studentId);
//         $products = Product::all()->keyBy('name');

//         // 2. GENERATE LENGKAP SEMUA ITEM TAGIHAN (Infak, Media, Tabloid)
//         // Agar total_amount mencakup keseluruhan tagihan bulan tersebut
//         if ($student->infak > 0 && isset($products['infak'])) {
//             BillItem::firstOrCreate(
//                 ['bill_id' => $bill->id, 'product_id' => $products['infak']->id],
//                 ['qty' => 1, 'price' => $student->infak, 'subtotal' => $student->infak, 'paid_amount' => 0]
//             );
//         }

//         if ($student->media_active && isset($products['media'])) {
//             $sub = $student->subscriptions->firstWhere('type', 'media');
//             if ($sub) {
//                 $qty = $student->media_qty ?? 1;
//                 $price = $sub->price ?? 0;
//                 BillItem::firstOrCreate(
//                     ['bill_id' => $bill->id, 'product_id' => $products['media']->id],
//                     ['qty' => $qty, 'price' => $price, 'subtotal' => $qty * $price, 'paid_amount' => 0]
//                 );
//             }
//         }

//         if ($student->tabloid_active && isset($products['tabloid'])) {
//             $sub = $student->subscriptions->firstWhere('type', 'tabloid');
//             if ($sub) {
//                 $qty = $student->tabloid_qty ?? 1;
//                 $price = $sub->price ?? 0;
//                 BillItem::firstOrCreate(
//                     ['bill_id' => $bill->id, 'product_id' => $products['tabloid']->id],
//                     ['qty' => $qty, 'price' => $price, 'subtotal' => $qty * $price, 'paid_amount' => 0]
//                 );
//             }
//         }

//         // 3. Buat Header Pembayaran
//         $payment = Payment::create([
//             'bill_id'           => $bill->id,
//             'payment_date'      => $data['payment_date'],
//             'payment_method_id' => $data['payment_method_id'],
//             'note'              => $data['note'] ?? null,
//         ]);

//         // 4. Proses Pembayaran per Item yang dikirim dari Frontend
//         foreach ($data['items'] as $row) {
//             $amount = (float) $row['amount'];
//             $productId = $row['product_id'] ?? null;

//             if (!empty($row['id']) && $row['id'] !== 'null') {
//                 $billItem = BillItem::lockForUpdate()->findOrFail($row['id']);
//             } else {
//                 // Cari berdasarkan product_id pada bill ini
//                 $billItem = BillItem::where('bill_id', $bill->id)
//                     ->where('product_id', $productId)
//                     ->firstOrFail();
//             }

//             if ($billItem->bill_id !== $bill->id) {
//                 throw new \Exception('Item tagihan tidak valid.');
//             }

//             $remaining = (float) $billItem->subtotal - (float) $billItem->paid_amount;
//             if ($amount > $remaining) {
//                 $productName = optional($billItem->product)->name ?? 'Item';
//                 throw new \Exception('Pembayaran untuk "' . $productName . '" melebihi sisa tagihan.');
//             }

//             PaymentItem::create([
//                 'payment_id'   => $payment->id,
//                 'bill_item_id' => $billItem->id,
//                 'amount'       => $amount,
//             ]);

//             $billItem->increment('paid_amount', $amount);
//         }

//         // 5. Update total_amount dan total_paid secara akurat
//         $totalAmount = (float) $bill->items()->sum('subtotal');
//         $totalPaid   = (float) $bill->items()->sum('paid_amount');

//         $bill->update([
//             'total_amount' => $totalAmount,
//             'total_paid'   => $totalPaid,
//         ]);

//         DB::commit();

//         return response()->json([
//             'message'    => 'Pembayaran berhasil disimpan',
//             'payment_id' => $payment->id
//         ]);

//     } catch (\Throwable $e) {
//         DB::rollBack();

//         return response()->json([
//             'message' => 'Gagal simpan',
//             'error'   => $e->getMessage()
//         ], 500);
//     }
// }

public function store(Request $request)
{
    $data = $request->validate([
        'bill_id'           => ['nullable'],
        'student_id'        => ['required_without:bill_id', 'exists:students,id'],
        'month'             => ['required_with:student_id', 'integer', 'min:1', 'max:12'],
        'year'              => ['required_with:student_id', 'integer', 'min:2020'],
        'payment_date'      => ['required', 'date'],
        'payment_method_id' => ['required', 'exists:payment_methods,id'],
        'is_talangan'       => ['nullable', 'boolean'],
        'note'              => ['nullable', 'string'],

        'items'             => ['required', 'array', 'min:1'],
        'items.*.id'        => ['nullable'],
        'items.*.product_id'=> ['required', 'exists:products,id'],
        'items.*.amount'    => ['required', 'numeric', 'min:1'],
    ]);

    DB::beginTransaction();

    try {
        $studentId = $data['student_id'] ?? null;
        $month = $data['month'] ?? null;
        $year = $data['year'] ?? null;

        // 1. Ambil atau Buat Bill Utama
        if (empty($data['bill_id']) || $data['bill_id'] === 'null') {
            $bill = Bill::firstOrCreate(
                [
                    'student_id' => $studentId,
                    'month'      => $month,
                    'year'       => $year,
                ],
                [
                    'total_amount' => 0,
                    'total_paid'   => 0,
                    'is_excluded'  => false,
                ]
            );
        } else {
            $bill = Bill::lockForUpdate()->findOrFail($data['bill_id']);
            $studentId = $bill->student_id;
            $month = $bill->month;
            $year = $bill->year;
        }

        $student = Student::with('subscriptions')->findOrFail($studentId);
        $products = Product::all()->keyBy('id'); // Key by ID agar mudah dicocokkan

        // 2. GENERATE LENGKAP SEMUA ITEM TAGIHAN KE DATABASE JIKA BELUM ADA
        if ($student->infak > 0) {
            $infakProduct = Product::where('name', 'infak')->first();
            if ($infakProduct) {
                BillItem::firstOrCreate(
                    ['bill_id' => $bill->id, 'product_id' => $infakProduct->id],
                    ['qty' => 1, 'price' => $student->infak, 'subtotal' => $student->infak, 'paid_amount' => 0]
                );
            }
        }

        if ($student->media_active) {
            $mediaProduct = Product::where('name', 'media')->first();
            $sub = $student->subscriptions->firstWhere('type', 'media');
            if ($mediaProduct && $sub) {
                $qty = $student->media_qty ?? 1;
                $price = $sub->price ?? 0;
                BillItem::firstOrCreate(
                    ['bill_id' => $bill->id, 'product_id' => $mediaProduct->id],
                    ['qty' => $qty, 'price' => $price, 'subtotal' => $qty * $price, 'paid_amount' => 0]
                );
            }
        }

        if ($student->tabloid_active) {
            $tabloidProduct = Product::where('name', 'tabloid')->first();
            $sub = $student->subscriptions->firstWhere('type', 'tabloid');
            if ($tabloidProduct && $sub) {
                $qty = $student->tabloid_qty ?? 1;
                $price = $sub->price ?? 0;
                BillItem::firstOrCreate(
                    ['bill_id' => $bill->id, 'product_id' => $tabloidProduct->id],
                    ['qty' => $qty, 'price' => $price, 'subtotal' => $qty * $price, 'paid_amount' => 0]
                );
            }
        }

        // 3. Buat Header Pembayaran
        $payment = Payment::create([
            'bill_id'           => $bill->id,
            'is_talangan'       => $request->boolean('is_talangan'),
            'payment_date'      => $data['payment_date'],
            'payment_method_id' => $data['payment_method_id'],
            'note'              => $data['note'] ?? null,
        ]);

        // 4. Proses Item yang dibayar
        foreach ($data['items'] as $row) {
            $amount = (float) $row['amount'];
            $productId = $row['product_id'];

            // Ambil bill_item berdasarkan bill_id dan product_id yang pasti sudah digenerate di atas
            $billItem = BillItem::where('bill_id', $bill->id)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            if (!$billItem) {
                throw new \Exception('Item tagihan tidak ditemukan di database.');
            }

            $remaining = (float) $billItem->subtotal - (float) $billItem->paid_amount;
            if ($amount > $remaining) {
                throw new \Exception('Pembayaran melebihi sisa tagihan.');
            }

            PaymentItem::create([
                'payment_id'   => $payment->id,
                'bill_item_id' => $billItem->id,
                'amount'       => $amount,
            ]);

            $billItem->increment('paid_amount', $amount);
        }

        // 5. Update total_amount dan total_paid utama
        $totalAmount = (float) $bill->items()->sum('subtotal');
        $totalPaid   = (float) $bill->items()->sum('paid_amount');

        $bill->update([
            'total_amount' => $totalAmount,
            'total_paid'   => $totalPaid,
        ]);

        DB::commit();

        return response()->json([
            'message'    => 'Pembayaran berhasil disimpan',
            'payment_id' => $payment->id
        ]);

    } catch (\Throwable $e) {
        DB::rollBack();

        return response()->json([
            'message' => 'Gagal simpan',
            'error'   => $e->getMessage()
        ], 500);
    }
}

public function lunasiTalangan(Request $request, Payment $payment)
{
    $validated = $request->validate([
        'note' => ['nullable', 'string', 'max:500'],
    ]);

    $note = $payment->note;
    if (! empty($validated['note'])) {
        $suffix = '[Lunasi Talangan] ' . trim($validated['note']);
        $note = $note ? ($note . ' | ' . $suffix) : $suffix;
    }

    $payment->update([
        'is_talangan' => false,
        'note'        => $note,
    ]);

    return response()->json([
        'message' => 'Status talangan berhasil dilunasi.',
        'payment' => $payment->fresh(),
    ]);
}

}
