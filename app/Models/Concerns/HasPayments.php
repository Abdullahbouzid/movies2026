<?php

namespace App\Models\Concerns;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\URL;

trait HasPayments
{
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'paymentable');
    }

    public function paidPayments(): MorphMany
    {
        return $this->payments()->where('status', Payment::STATUS_PAID);
    }

    public function paidTotal(): float
    {
        return (float) $this->paidPayments()->sum('amount');
    }

    public function amountDue(): float
    {
        return round(max(0, (float) $this->price - $this->paidTotal()), 2);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function hasAttended(): bool
    {
        return $this->attendance_status === 'attended';
    }

    /**
     * Signed public URL embedded in the booking QR code. The verification
     * screen reads the reference from it and shows the live payment status.
     */
    public function verificationUrl(): string
    {
        return URL::signedRoute('verify.show', ['ref' => $this->booking_ref]);
    }
}
