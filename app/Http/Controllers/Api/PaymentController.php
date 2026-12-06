<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimulatePaymentRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentService $paymentService
    ) {}

    public function index(Request $request)
    {
        $payments = $request->user()
            ->payments()
            ->latest()
            ->paginate(10);

        return response()->json([
            'data' => $payments->getCollection()->map(
                fn (Payment $payment) => $this->paymentPayload($payment)
            )->values(),
            'current_page' => $payments->currentPage(),
            'last_page' => $payments->lastPage(),
            'per_page' => $payments->perPage(),
            'total' => $payments->total(),
        ]);
    }

    public function show(Request $request, int $payment)
    {
        $payment = $request->user()
            ->payments()
            ->findOrFail($payment);

        return response()->json([
            'payment' => $this->paymentPayload($payment),
        ]);
    }

    public function store(StorePaymentRequest $request)
    {
        $payment = $this->paymentService->initiate(
            $request->user(),
            $request->integer('order_id'),
            $request->string('payment_method')->toString()
        );

        $status = $payment->wasRecentlyCreated ? 201 : 200;

        return response()->json([
            'message' => $payment->wasRecentlyCreated
                ? 'Ödeme başlatıldı.'
                : 'Bu sipariş için ödeme kaydı zaten mevcut.',
            'payment' => $this->paymentPayload($payment),
        ], $status);
    }

    public function simulate(SimulatePaymentRequest $request, int $payment)
    {
        $payment = $this->paymentService->simulate(
            $request->user(),
            $payment,
            $request->boolean('successful'),
            $request->input('failure_reason')
        );

        return response()->json([
            'message' => $payment->status === 'successful'
                ? 'Ödeme başarılı olarak simüle edildi.'
                : 'Ödeme başarısız olarak simüle edildi.',
            'payment' => $this->paymentPayload($payment),
        ]);
    }

    private function paymentPayload(Payment $payment): array
    {
        return [
            'id' => $payment->id,
            'order_id' => $payment->order_id,
            'payment_method' => $payment->payment_method,
            'transaction_id' => $payment->transaction_id,
            'amount' => $payment->amount,
            'status' => $payment->status,
            'failure_reason' => $payment->failure_reason,
            'paid_at' => $payment->paid_at,
            'created_at' => $payment->created_at,
        ];
    }
}
