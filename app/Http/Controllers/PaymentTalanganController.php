<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentTalanganController extends Controller
{
    public function lunasi(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $updatedNote = $payment->note;
        if (! empty($validated['note'])) {
            $tambahan = '[Lunasi Talangan] ' . trim($validated['note']);
            $updatedNote = $updatedNote ? ($updatedNote . ' | ' . $tambahan) : $tambahan;
        }

        $payment->update([
            'is_talangan' => false,
            'note'        => $updatedNote,
        ]);

        return back()->with('success', 'Status talangan berhasil dilunasi.');
    }
}
