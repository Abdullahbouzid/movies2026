<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function refund(Request $request, Payment $payment, PaymentService $payments): RedirectResponse
    {
        $request->validate(['notes' => ['nullable', 'string', 'max:255']]);

        if ($payment->status !== Payment::STATUS_PAID) {
            return back()->with('error', 'لا يمكن استرجاع دفعة غير مكتملة');
        }

        $payments->refund($payment, $request->user(), $request->input('notes'));

        return back()->with('status', 'تم استرجاع المبلغ وخصمه من الخزينة');
    }
}
