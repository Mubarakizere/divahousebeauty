<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WalletWithdrawal;
use App\Services\WeflexfyService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WithdrawController extends Controller
{
    public function index(Request $request, WeflexfyService $weflexfy)
    {
        WalletWithdrawal::ensureTable();

        $search = trim((string) $request->input('search'));
        $statusFilter = (string) $request->input('status');

        $hasCompanyKey    = $weflexfy->hasCompanyAccessKey();
        $hasCompanySecret = $weflexfy->hasCompanySecretKey();

        $wallet = null;
        $walletError = null;

        if ($hasCompanyKey) {
            try {
                $wallet = $weflexfy->getCompanyWalletBalance();
            } catch (\Throwable $e) {
                $walletError = $e->getMessage();
            }
        }

        $all = WalletWithdrawal::all(['id', 'amount', 'expected_fee_amount', 'total_deducted', 'status']);
        $stats = [
            'total'            => $all->count(),
            'succeeded_amount' => $all->filter(fn ($w) => in_array($w->status, ['SUCCESS', 'COMPLETED'], true))->sum('amount'),
            'pending_count'    => $all->filter(fn ($w) => in_array($w->status, ['PENDING', 'WAITING_FOR_SETTLEMENT'], true))->count(),
            'retry_count'      => $all->filter(fn ($w) => in_array($w->status, ['INITIATED', 'NEEDS_RETRY'], true))->count(),
            'failed_count'     => $all->filter(fn ($w) => in_array($w->status, ['FAILED', 'REJECTED'], true))->count(),
        ];

        $withdrawals = WalletWithdrawal::with('user:id,name')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('disbursement_ref', 'like', '%' . $search . '%')
                        ->orWhere('request_id', 'like', '%' . $search . '%')
                        ->orWhere('phone_number', 'like', '%' . $search . '%')
                        ->orWhere('destination_provider', 'like', '%' . $search . '%')
                        ->orWhere('note', 'like', '%' . $search . '%');
                });
            })
            ->when($statusFilter === 'success', fn ($q) => $q->whereIn('status', ['SUCCESS', 'COMPLETED']))
            ->when($statusFilter === 'pending', fn ($q) => $q->whereIn('status', ['PENDING', 'WAITING_FOR_SETTLEMENT']))
            ->when($statusFilter === 'retry', fn ($q) => $q->whereIn('status', ['INITIATED', 'NEEDS_RETRY']))
            ->when($statusFilter === 'failed', fn ($q) => $q->whereIn('status', ['FAILED', 'REJECTED']))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $mobileProviders = WeflexfyService::MOBILE_PROVIDERS;
        $bankProviders   = WeflexfyService::BANK_PROVIDERS;

        return view('admin.withdraw.index', compact(
            'wallet',
            'walletError',
            'hasCompanyKey',
            'hasCompanySecret',
            'stats',
            'withdrawals',
            'mobileProviders',
            'bankProviders',
            'search',
            'statusFilter'
        ));
    }

    /**
     * AJAX endpoint to refresh live wallet balance and fixed disbursement fee.
     */
    public function balance(WeflexfyService $weflexfy)
    {
        try {
            $wallet = $weflexfy->getCompanyWalletBalance();

            return response()->json([
                'success'               => true,
                'currency'              => $wallet['currency'],
                'balance'               => $wallet['balance'],
                'disbursementFeeAmount' => $wallet['disbursementFeeAmount'],
            ]);
        } catch (\Throwable $e) {
            $code = (int) $e->getCode();
            $status = ($code >= 400 && $code < 600) ? $code : 422;

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $status);
        }
    }

    /**
     * Initiate a new withdrawal request cleanly with persisted UUID v4 requestId.
     */
    public function store(Request $request, WeflexfyService $weflexfy)
    {
        WalletWithdrawal::ensureTable();

        $validated = $request->validate([
            'destination_provider' => ['nullable', 'string', Rule::in(WeflexfyService::allProviderCodes())],
            'phone_number'         => ['required', 'string', 'max:40'],
            'amount'               => ['required', 'integer', 'min:500', 'max:10000000'],
            'expected_fee_amount'  => ['required', 'integer', 'min:0'],
            'note'                 => ['nullable', 'string', 'max:255'],
        ]);

        $provider = !empty($validated['destination_provider']) ? trim($validated['destination_provider']) : null;
        $isBank   = $provider !== null && array_key_exists($provider, WeflexfyService::BANK_PROVIDERS);

        $recipient = trim((string) $validated['phone_number']);
        if (!$isBank) {
            $recipient = preg_replace('/\s+/', '', $recipient);
        }

        // Enforce provider-matching recipient format before calling Weflexfy
        if ($isBank) {
            if (!preg_match('/^[A-Za-z0-9._+\-]{1,40}$/', $recipient)) {
                return back()
                    ->withInput()
                    ->withErrors(['phone_number' => 'Bank account number may only contain 1-40 letters, digits, dots, underscores, hyphens, or plus signs without spaces.']);
            }
        } else {
            if ($provider === 'MTN' && !preg_match('/^(?:\+?250)?0?7[89]\d{7}$/', $recipient)) {
                return back()
                    ->withInput()
                    ->withErrors(['phone_number' => 'MTN Rwanda phone numbers must use 078 or 079 (local or +250 format).']);
            }
            if ($provider === 'AIRTEL' && !preg_match('/^(?:\+?250)?0?7[23]\d{7}$/', $recipient)) {
                return back()
                    ->withInput()
                    ->withErrors(['phone_number' => 'Airtel Rwanda phone numbers must use 072 or 073 (local or +250 format).']);
            }
            if ($provider === null && !preg_match('/^(?:\+?250)?0?7[2389]\d{7}$/', $recipient)) {
                return back()
                    ->withInput()
                    ->withErrors(['phone_number' => 'When omitting provider, enter a valid Rwanda MoMo number (078, 079, 072, or 073).']);
            }
        }

        $amount = (int) $validated['amount'];
        $fee    = (int) $validated['expected_fee_amount'];

        $withdrawal = WalletWithdrawal::create([
            'user_id'              => auth()->id(),
            'request_id'           => (string) Str::uuid(),
            'currency'             => 'RWF',
            'amount'               => $amount,
            'expected_fee_amount'  => $fee,
            'total_deducted'       => $amount + $fee,
            'destination_provider' => $provider,
            'phone_number'         => $recipient,
            'note'                 => $validated['note'] ?? null,
            'status'               => 'INITIATED',
        ]);

        return $this->dispatchWithdrawalRequest($withdrawal, $weflexfy);
    }

    /**
     * Safely retry an uncertain / 503 withdrawal using the exact original requestId.
     */
    public function retry(WalletWithdrawal $withdrawal, WeflexfyService $weflexfy)
    {
        WalletWithdrawal::ensureTable();

        if (!$withdrawal->isRetryable()) {
            return back()->with('error', 'Only unconfirmed or timed-out withdrawals can be retried.');
        }

        return $this->dispatchWithdrawalRequest($withdrawal, $weflexfy);
    }

    private function dispatchWithdrawalRequest(WalletWithdrawal $withdrawal, WeflexfyService $weflexfy)
    {
        try {
            $result = $weflexfy->initiateCompanyWithdrawal([
                'amount'              => $withdrawal->amount,
                'destinationProvider' => $withdrawal->destination_provider,
                'phoneNumber'         => $withdrawal->phone_number,
                'requestId'           => $withdrawal->request_id,
                'expectedFeeAmount'   => $withdrawal->expected_fee_amount,
            ]);

            $statusCode = $result['status'];
            $data       = $result['data'];

            if ($result['successful']) {
                $remoteStatus = strtoupper((string) ($data['status'] ?? 'PENDING'));
                $withdrawal->update([
                    'disbursement_id'  => $data['disbursementId'] ?? $withdrawal->disbursement_id,
                    'disbursement_ref' => $data['disbursementRef'] ?? $withdrawal->disbursement_ref,
                    'status'           => $remoteStatus,
                    'http_status'      => $statusCode,
                    'error_message'    => null,
                    'raw_response'     => $data,
                ]);

                $ref = $withdrawal->disbursement_ref ? " (Ref: {$withdrawal->disbursement_ref})" : '';

                return redirect()->route('admin.withdraw.index')
                    ->with('success', "Withdrawal queued with status {$remoteStatus}{$ref}. Final outcome arrives via company webhook.");
            }

            $apiMessage = $data['message'] ?? $data['error'] ?? ('Request rejected (HTTP ' . $statusCode . ').');

            // 503 temporary lookup failure or 5xx timeout -> keep safe retry capability
            if ($statusCode === 503 || $statusCode >= 500) {
                $withdrawal->update([
                    'status'        => 'NEEDS_RETRY',
                    'http_status'   => $statusCode,
                    'error_message' => $apiMessage,
                    'raw_response'  => $data ?: ['raw' => $result['body']],
                ]);

                return redirect()->route('admin.withdraw.index')
                    ->with('warning', "Temporary Weflexfy lookup/server error ({$statusCode}): {$apiMessage}. Use 'Retry Safely' to reuse the same requestId without double-debiting.");
            }

            // 4xx validation / rejection -> never debited
            $withdrawal->update([
                'status'        => 'REJECTED',
                'http_status'   => $statusCode,
                'error_message' => $apiMessage,
                'raw_response'  => $data ?: ['raw' => $result['body']],
            ]);

            return redirect()->route('admin.withdraw.index')
                ->withInput()
                ->with('error', "Withdrawal rejected (HTTP {$statusCode}): {$apiMessage}");
        } catch (ConnectionException $e) {
            $withdrawal->update([
                'status'        => 'NEEDS_RETRY',
                'http_status'   => 504,
                'error_message' => 'Network timeout while contacting Weflexfy: ' . $e->getMessage(),
            ]);

            return redirect()->route('admin.withdraw.index')
                ->with('warning', "Request timed out while contacting Weflexfy. Saved safely under requestId {$withdrawal->request_id} — click 'Retry Safely' to confirm or resume without double-debiting.");
        } catch (\Throwable $e) {
            $withdrawal->update([
                'status'        => 'NEEDS_RETRY',
                'error_message' => $e->getMessage(),
            ]);

            return redirect()->route('admin.withdraw.index')
                ->with('error', 'Withdrawal error: ' . $e->getMessage());
        }
    }
}
