<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CafeBooking;
use App\Models\ClubBooking;
use App\Models\GameBooking;
use App\Models\Payment;
use App\Models\TreasuryTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class PaymentService
{
    public function __construct(private TreasuryService $treasury)
    {
    }

    /**
     * Confirm the money for a booking: create the payment record, push the cash
     * into the treasury and flip the booking status.
     */
    public function confirm(Model $payable, User $user, ?float $amount = null, string $method = Payment::METHOD_CASH, ?string $notes = null): Payment
    {
        $amount = round($amount ?? (float) $payable->price, 2);

        $payment = Payment::create([
            'payment_ref' => Payment::generateRef(),
            'paymentable_type' => $payable->getMorphClass(),
            'paymentable_id' => $payable->getKey(),
            'amount' => $amount,
            'method' => $method,
            'status' => Payment::STATUS_PAID,
            'paid_at' => now(),
            'received_by' => $user->id,
            'notes' => $notes,
        ]);

        $this->treasury->recordIn(
            $amount,
            $this->categoryFor($payable),
            $payable->booking_ref,
            $this->descriptionFor($payable),
            $payment->id,
            $user,
        );

        $payable->forceFill(['payment_status' => 'paid'])->save();

        return $payment;
    }

    /**
     * Refund a confirmed payment: money leaves the treasury and the booking goes
     * back to "pending" so it can be collected again.
     */
    public function refund(Payment $payment, User $user, ?string $notes = null): Payment
    {
        if ($payment->status !== Payment::STATUS_PAID) {
            return $payment;
        }

        $payment->update([
            'status' => Payment::STATUS_REFUNDED,
            'notes' => trim(($payment->notes ?? '') . ' | استرجاع: ' . ($notes ?? '')),
        ]);

        $this->treasury->recordOut(
            (float) $payment->amount,
            $this->categoryFor($payment->paymentable),
            $payment->paymentable?->booking_ref,
            'استرجاع مبلغ ' . $payment->payment_ref,
            $user,
        );

        $payment->paymentable?->forceFill(['payment_status' => 'pending'])->save();

        return $payment;
    }

    public function markAttended(Model $payable): void
    {
        $payable->forceFill(['attendance_status' => 'attended'])->save();
    }

    private function categoryFor(?Model $payable): string
    {
        return match (true) {
            $payable instanceof Booking => TreasuryTransaction::CATEGORY_MOVIE,
            $payable instanceof GameBooking => TreasuryTransaction::CATEGORY_GAME,
            $payable instanceof ClubBooking => TreasuryTransaction::CATEGORY_CLUB,
            $payable instanceof CafeBooking => TreasuryTransaction::CATEGORY_CAFE,
            default => TreasuryTransaction::CATEGORY_ADJUSTMENT,
        };
    }

    private function descriptionFor(Model $payable): string
    {
        return match (true) {
            $payable instanceof Booking => 'تذكرة ' . ($payable->movie?->name ?? '') . ' — ' . ($payable->package?->name ?? ''),
            $payable instanceof GameBooking => 'لعبة ' . ($payable->game?->name ?? '') . ' — ' . $payable->duration_label,
            $payable instanceof ClubBooking => 'نادي ' . $payable->activity,
            $payable instanceof CafeBooking => 'مقهى ' . $payable->package_name,
            default => 'دفعة',
        };
    }
}
