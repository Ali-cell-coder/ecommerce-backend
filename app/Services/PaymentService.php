<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function initiate(User $user, int $orderId, string $paymentMethod): Payment
    {
        $this->assertPaymentMethod($paymentMethod);

        return DB::transaction(function () use ($user, $orderId, $paymentMethod) {
            $order = Order::query()
                ->where('user_id', $user->id)
                ->whereKey($orderId)
                ->lockForUpdate()
                ->firstOrFail();

            $existingPayment = Payment::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->first();

            if ($existingPayment) {
                return $existingPayment;
            }

            return Payment::query()->create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'payment_method' => $paymentMethod,
                'transaction_id' => null,
                'amount' => $order->total,
                'status' => 'pending',
                'failure_reason' => null,
                'paid_at' => null,
            ]);
        });
    }

    public function simulate(User $user, int $paymentId, bool $successful, ?string $failureReason = null): Payment
    {
        return DB::transaction(function () use ($user, $paymentId, $successful, $failureReason) {
            $payment = Payment::query()
                ->where('user_id', $user->id)
                ->whereKey($paymentId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payment->status === 'successful') {
                throw ValidationException::withMessages([
                    'payment' => ['Bu ödeme zaten başarılı olarak işlendi.'],
                ]);
            }

            if ($payment->status !== 'pending') {
                throw ValidationException::withMessages([
                    'payment' => ['Yalnızca bekleyen ödemeler simüle edilebilir.'],
                ]);
            }

            $payment->forceFill([
                'transaction_id' => $this->generateTransactionId(),
                'status' => $successful ? 'successful' : 'failed',
                'failure_reason' => $successful ? null : ($failureReason ?: 'Simulated payment failure'),
                'paid_at' => $successful ? now() : null,
            ])->save();

            return $payment->refresh();
        });
    }

    private function assertPaymentMethod(string $paymentMethod): void
    {
        if (! in_array($paymentMethod, ['credit_card', 'bank_transfer'], true)) {
            throw ValidationException::withMessages([
                'payment_method' => ['Geçersiz ödeme yöntemi.'],
            ]);
        }
    }

    private function generateTransactionId(): string
    {
        do {
            $transactionId = 'TXN-'.strtoupper(Str::random(16));
        } while (Payment::query()->where('transaction_id', $transactionId)->exists());

        return $transactionId;
    }
}
