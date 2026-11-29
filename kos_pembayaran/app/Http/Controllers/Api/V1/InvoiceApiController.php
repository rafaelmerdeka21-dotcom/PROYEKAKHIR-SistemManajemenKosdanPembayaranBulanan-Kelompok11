<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class InvoiceApiController extends Controller
{
    public function __construct(
        protected InvoiceService $invoiceService
    ) {}

    /**
     * Modul 4: GET /api/v1/invoices
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $invoices = Invoice::with(['tenancy.room.property', 'tenancy.tenant', 'items', 'paymentAllocations.payment'])
            ->whereHas('tenancy.room.property', fn ($q) => $q->where('user_id', $user->id))
            ->when($request->query('period'), fn ($q, $period) => $q->where('period', $period))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderBy('due_date', 'asc')
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return InvoiceResource::collection($invoices);
    }

    /**
     * Modul 4: GET /api/v1/invoices/{invoice}
     */
    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        if ($request->user()->cannot('view', $invoice)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak memiliki hak akses ke data tagihan ini.',
            ], Response::HTTP_FORBIDDEN); // 403
        }

        $invoice->load(['tenancy.room', 'tenancy.tenant', 'items', 'paymentAllocations.payment']);

        return response()->json([
            'status' => 'success',
            'data' => new InvoiceResource($invoice),
        ], Response::HTTP_OK);
    }

    /**
     * Modul 4: POST /api/v1/invoices/{invoice}/pay
     */
    public function recordPayment(StorePaymentRequest $request, Invoice $invoice): JsonResponse
    {
        if ($request->user()->cannot('update', $invoice)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak memiliki hak akses mencatat pembayaran tagihan ini.',
            ], Response::HTTP_FORBIDDEN);
        }

        $validated = $request->validated();
        $tenancy = $invoice->tenancy;

        $payment = $this->invoiceService->recordPayment($tenancy, [
            'amount' => $validated['amount'],
            'paid_at' => $validated['paid_at'],
            'method' => $validated['method'],
            'reference_note' => $validated['reference_note'] ?? null,
            'status' => $validated['status'],
            'invoice_id' => $invoice->id,
        ]);

        $invoice->refresh();

        return response()->json([
            'status' => 'success',
            'message' => 'Pembayaran berhasil dicatat.',
            'data' => [
                'payment_id' => $payment->id,
                'invoice' => new InvoiceResource($invoice->load('items')),
            ],
        ], Response::HTTP_CREATED); // 201
    }
}
