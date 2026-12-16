<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Product;

// class StudentController extends Controller
// {
//     public function store(Request $request)
//     {
//         $data = $request->validate([
//             'name' => ['required', 'string', 'max:255'],
//             'phone' => ['nullable', 'string', 'max:50'],
//             'pic_id' => ['nullable'],
//             'infak' => ['nullable', 'numeric'],

//             'media.active' => ['nullable', 'boolean'],
//             'media.price' => ['nullable', 'numeric'],
//             'media.qty' => ['nullable', 'integer', 'min:1'],

//             'tabloid.active' => ['nullable', 'boolean'],
//             'tabloid.price' => ['nullable', 'numeric'],
//             'tabloid.qty' => ['nullable', 'integer', 'min:1'],
//         ]);

//         DB::beginTransaction();

//         try {
//             $student = Student::create([
//                 'name' => $data['name'],
//                 'phone' => $data['phone'] ?? null,
//                 'pic_id' => !empty($data['pic_id']) ? $data['pic_id'] : null,
//                 'infak' => $data['infak'] ?? 0,

//                 'media_active' => data_get($data, 'media.active', false),
//                 'media_qty' => data_get($data, 'media.qty', 1),

//                 'tabloid_active' => data_get($data, 'tabloid.active', false),
//                 'tabloid_qty' => data_get($data, 'tabloid.qty', 1),
//             ]);

//             if (data_get($data, 'media.active')) {
//                 StudentSubscription::updateOrCreate(
//                     [
//                         'student_id' => $student->id,
//                         'type' => 'media',
//                     ],
//                     [
//                         'price' => data_get($data, 'media.price', 0),
//                     ]
//                 );
//             }

//             if (data_get($data, 'tabloid.active')) {
//                 StudentSubscription::updateOrCreate(
//                     [
//                         'student_id' => $student->id,
//                         'type' => 'tabloid',
//                     ],
//                     [
//                         'price' => data_get($data, 'tabloid.price', 0),
//                     ]
//                 );
//             }

//             DB::commit();

//             return back()->with('success', 'Siswa berhasil ditambahkan');
//         } catch (\Throwable $e) {
//             DB::rollBack();

//             return response()->json([
//                 'message' => 'Gagal simpan',
//                 'error' => $e->getMessage(),
//             ], 500);
//         }
//     }

//     public function update(Request $request, Student $student)
// {
//     $data = $request->validate([
//         'name' => ['required', 'string', 'max:255'],
//         'phone' => ['nullable', 'string', 'max:50'],
//         'pic_id' => ['nullable'],
//         'infak' => ['nullable', 'numeric'],

//         'media.active' => ['nullable', 'boolean'],
//         'media.price' => ['nullable', 'numeric'],
//         'media.qty' => ['nullable', 'integer', 'min:1'],

//         'tabloid.active' => ['nullable', 'boolean'],
//         'tabloid.price' => ['nullable', 'numeric'],
//         'tabloid.qty' => ['nullable', 'integer', 'min:1'],
//     ]);

//     DB::beginTransaction();

//     try {
//         $student->update([
//             'name' => $data['name'],
//             'phone' => $data['phone'] ?? null,
//             'pic_id' => !empty($data['pic_id']) ? $data['pic_id'] : null,
//             'infak' => $data['infak'] ?? 0,

//             'media_active' => data_get($data, 'media.active', false),
//             'media_qty' => data_get($data, 'media.qty', 1),

//             'tabloid_active' => data_get($data, 'tabloid.active', false),
//             'tabloid_qty' => data_get($data, 'tabloid.qty', 1),
//         ]);

//         if (data_get($data, 'media.active')) {
//             StudentSubscription::updateOrCreate(
//                 [
//                     'student_id' => $student->id,
//                     'type' => 'media',
//                 ],
//                 [
//                     'price' => data_get($data, 'media.price', 0),
//                 ]
//             );
//         } else {
//             StudentSubscription::where('student_id', $student->id)
//                 ->where('type', 'media')
//                 ->delete();
//         }

//         if (data_get($data, 'tabloid.active')) {
//             StudentSubscription::updateOrCreate(
//                 [
//                     'student_id' => $student->id,
//                     'type' => 'tabloid',
//                 ],
//                 [
//                     'price' => data_get($data, 'tabloid.price', 0),
//                 ]
//             );
//         } else {
//             StudentSubscription::where('student_id', $student->id)
//                 ->where('type', 'tabloid')
//                 ->delete();
//         }

//         DB::commit();

//         return back()->with('success', 'Siswa berhasil diupdate');
//     } catch (\Throwable $e) {
//         DB::rollBack();

//         return response()->json([
//             'message' => 'Gagal update',
//             'error' => $e->getMessage(),
//         ], 500);
//     }
// }
// }



class StudentController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'pic_id' => ['nullable'],
            'infak' => ['nullable', 'numeric'],

            'media.active' => ['nullable', 'boolean'],
            'media.price' => ['nullable', 'numeric'],
            'media.qty' => ['nullable', 'integer', 'min:1'],

            'tabloid.active' => ['nullable', 'boolean'],
            'tabloid.price' => ['nullable', 'numeric'],
            'tabloid.qty' => ['nullable', 'integer', 'min:1'],
        ]);

        DB::beginTransaction();

        try {
            $student = Student::create([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'pic_id' => !empty($data['pic_id']) ? $data['pic_id'] : null,
                'infak' => $data['infak'] ?? 0,

                'media_active' => data_get($data, 'media.active', false),
                'media_qty' => data_get($data, 'media.qty', 1),

                'tabloid_active' => data_get($data, 'tabloid.active', false),
                'tabloid_qty' => data_get($data, 'tabloid.qty', 1),
            ]);

            if (data_get($data, 'media.active')) {
                StudentSubscription::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'type' => 'media',
                    ],
                    [
                        'price' => data_get($data, 'media.price', 0),
                    ]
                );
            }

            if (data_get($data, 'tabloid.active')) {
                StudentSubscription::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'type' => 'tabloid',
                    ],
                    [
                        'price' => data_get($data, 'tabloid.price', 0),
                    ]
                );
            }

            // =========================================
            // OTOMATIS GENERATE TAGIHAN BULAN BERJALAN
            // =========================================
            $this->generateBillForStudent($student, now()->month, now()->year);

            DB::commit();

            return back()->with('success', 'Siswa berhasil ditambahkan dan tagihan disiapkan');
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Gagal simpan',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, Student $student)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'pic_id' => ['nullable'],
            'infak' => ['nullable', 'numeric'],

            'media.active' => ['nullable', 'boolean'],
            'media.price' => ['nullable', 'numeric'],
            'media.qty' => ['nullable', 'integer', 'min:1'],

            'tabloid.active' => ['nullable', 'boolean'],
            'tabloid.price' => ['nullable', 'numeric'],
            'tabloid.qty' => ['nullable', 'integer', 'min:1'],
        ]);

        DB::beginTransaction();

        try {
            $student->update([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'pic_id' => !empty($data['pic_id']) ? $data['pic_id'] : null,
                'infak' => $data['infak'] ?? 0,

                'media_active' => data_get($data, 'media.active', false),
                'media_qty' => data_get($data, 'media.qty', 1),

                'tabloid_active' => data_get($data, 'tabloid.active', false),
                'tabloid_qty' => data_get($data, 'tabloid.qty', 1),
            ]);

            if (data_get($data, 'media.active')) {
                StudentSubscription::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'type' => 'media',
                    ],
                    [
                        'price' => data_get($data, 'media.price', 0),
                    ]
                );
            } else {
                StudentSubscription::where('student_id', $student->id)
                    ->where('type', 'media')
                    ->delete();
            }

            if (data_get($data, 'tabloid.active')) {
                StudentSubscription::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'type' => 'tabloid',
                    ],
                    [
                        'price' => data_get($data, 'tabloid.price', 0),
                    ]
                );
            } else {
                StudentSubscription::where('student_id', $student->id)
                    ->where('type', 'tabloid')
                    ->delete();
            }

            // =========================================
            // SINKRONISASI / REGENERATE TAGIHAN BULAN BERJALAN
            // =========================================
            $this->generateBillForStudent($student->fresh(), now()->month, now()->year);

            DB::commit();

            return back()->with('success', 'Siswa berhasil diupdate dan tagihan disesuaikan');
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Gagal update',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper private method untuk membuat / sinkronisasi bill & items siswa
     */
    private function generateBillForStudent(Student $student, int $month, int $year)
    {
        $products = Product::all()->keyBy('name');

        $bill = Bill::firstOrCreate(
            [
                'student_id' => $student->id,
                'month'      => $month,
                'year'       => $year,
            ],
            [
                'total_amount' => 0,
                'total_paid'   => 0,
                'is_excluded'  => false,
            ]
        );

        if ($bill->is_excluded) {
            return;
        }

        // 1. Sync Infak
        if ($student->infak > 0 && isset($products['infak'])) {
            BillItem::updateOrCreate(
                [
                    'bill_id'    => $bill->id,
                    'product_id' => $products['infak']->id,
                ],
                [
                    'qty'      => 1,
                    'price'    => $student->infak,
                    'subtotal' => $student->infak,
                ]
            );
        } else {
            // Hapus jika infaknya diset 0 atau kosong
            BillItem::where('bill_id', $bill->id)
                ->where('product_id', optional($products['infak'])->id)
                ->delete();
        }

        // 2. Sync Media
        if ($student->media_active && isset($products['media'])) {
            $sub = $student->subscriptions()->where('type', 'media')->first();
            $qty = $student->media_qty ?? 1;
            $price = $sub ? $sub->price : 0;

            BillItem::updateOrCreate(
                [
                    'bill_id'    => $bill->id,
                    'product_id' => $products['media']->id,
                ],
                [
                    'qty'      => $qty,
                    'price'    => $price,
                    'subtotal' => $qty * $price,
                ]
            );
        } else {
            BillItem::where('bill_id', $bill->id)
                ->where('product_id', optional($products['media'])->id)
                ->delete();
        }

        // 3. Sync Tabloid
        if ($student->tabloid_active && isset($products['tabloid'])) {
            $sub = $student->subscriptions()->where('type', 'tabloid')->first();
            $qty = $student->tabloid_qty ?? 1;
            $price = $sub ? $sub->price : 0;

            BillItem::updateOrCreate(
                [
                    'bill_id'    => $bill->id,
                    'product_id' => $products['tabloid']->id,
                ],
                [
                    'qty'      => $qty,
                    'price'    => $price,
                    'subtotal' => $qty * $price,
                ]
            );
        } else {
            BillItem::where('bill_id', $bill->id)
                ->where('product_id', optional($products['tabloid'])->id)
                ->delete();
        }

        // Update total_amount tagihan secara akurat
        $totalAmount = (float) $bill->items()->sum('subtotal');
        $totalPaid = (float) $bill->items()->sum('paid_amount');

        $bill->update([
            'total_amount' => $totalAmount,
            'total_paid'   => $totalPaid,
        ]);
    }
}
