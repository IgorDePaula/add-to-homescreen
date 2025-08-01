<?php

namespace App\Http\Controllers;

use App\Services\StripePaymentSplitService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class PaymentSplitController extends Controller
{
    protected StripePaymentSplitService $stripeService;

    public function __construct(StripePaymentSplitService $stripeService)
    {
        $this->stripeService = $stripeService;
    }

    /**
     * Create a payment intent for split payments
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function createPaymentIntent(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|integer|min:50', // Minimum 50 cents
            'currency' => 'required|string|size:3',
            'customer_email' => 'nullable|email',
            'customer_name' => 'nullable|string|max:255',
            'recipients' => 'required|array|min:1',
            'recipients.*.account_id' => 'required|string',
            'recipients.*.percentage' => 'required|numeric|min:0.01|max:100',
            'recipients.*.name' => 'required|string|max:255',
            'recipients.*.email' => 'nullable|email',
            'recipients.*.country' => 'required|string|size:2',
            'recipients.*.metadata' => 'nullable|array',
            'metadata' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $paymentData = [
                'amount' => $request->amount,
                'currency' => strtoupper($request->currency),
                'customer_email' => $request->customer_email,
                'customer_name' => $request->customer_name,
                'metadata' => $request->metadata ?? [],
            ];

            $recipients = $request->recipients;

            // Validate total percentage
            $totalPercentage = array_sum(array_column($recipients, 'percentage'));
            if ($totalPercentage > 100) {
                return response()->json([
                    'success' => false,
                    'message' => 'Total recipient percentage cannot exceed 100%',
                ], 422);
            }

            // Validate supported countries
            $supportedCountries = config('stripe.supported_countries');
            foreach ($recipients as $recipient) {
                if (!in_array(strtoupper($recipient['country']), $supportedCountries)) {
                    return response()->json([
                        'success' => false,
                        'message' => "Country {$recipient['country']} is not supported",
                    ], 422);
                }
            }

            $result = $this->stripeService->createPaymentIntent($paymentData, $recipients);

            return response()->json([
                'success' => true,
                'message' => 'Payment intent created successfully',
                'data' => [
                    'payment_intent_id' => $result['payment_intent']->id,
                    'client_secret' => $result['client_secret'],
                    'amount' => $result['payment_intent']->amount,
                    'currency' => $result['payment_intent']->currency,
                    'payment_split_id' => $result['payment_split']->id,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Payment intent creation failed', [
                'error' => $e->getMessage(),
                'request_data' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create payment intent: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get payment split details
     *
     * @param string $paymentIntentId
     * @return JsonResponse
     */
    public function getPaymentSplit(string $paymentIntentId): JsonResponse
    {
        try {
            $paymentSplit = $this->stripeService->getPaymentSplit($paymentIntentId);

            if (!$paymentSplit) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment split not found',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $paymentSplit->id,
                    'payment_intent_id' => $paymentSplit->payment_intent_id,
                    'total_amount' => $paymentSplit->total_amount,
                    'formatted_amount' => $paymentSplit->formatted_amount,
                    'currency' => $paymentSplit->currency,
                    'platform_fee_amount' => $paymentSplit->platform_fee_amount,
                    'platform_fee_percentage' => $paymentSplit->platform_fee_percentage,
                    'payment_status' => $paymentSplit->payment_status,
                    'customer_email' => $paymentSplit->customer_email,
                    'customer_name' => $paymentSplit->customer_name,
                    'recipients' => $paymentSplit->recipients->map(function ($recipient) {
                        return [
                            'id' => $recipient->id,
                            'name' => $recipient->recipient_name,
                            'email' => $recipient->recipient_email,
                            'country' => $recipient->country,
                            'amount' => $recipient->amount,
                            'formatted_amount' => $recipient->formatted_amount,
                            'currency' => $recipient->currency,
                            'percentage' => $recipient->percentage,
                            'transfer_status' => $recipient->transfer_status,
                            'transfer_id' => $recipient->transfer_id,
                        ];
                    }),
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get payment split', [
                'payment_intent_id' => $paymentIntentId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to get payment split details',
            ], 500);
        }
    }

    /**
     * Process transfers manually
     *
     * @param string $paymentIntentId
     * @return JsonResponse
     */
    public function processTransfers(string $paymentIntentId): JsonResponse
    {
        try {
            $transfers = $this->stripeService->processTransfers($paymentIntentId);

            return response()->json([
                'success' => true,
                'message' => 'Transfers processed successfully',
                'data' => [
                    'transfers_count' => count($transfers),
                    'transfers' => array_map(function ($transfer) {
                        return [
                            'id' => $transfer->id,
                            'amount' => $transfer->amount,
                            'currency' => $transfer->currency,
                            'destination' => $transfer->destination,
                            'status' => $transfer->status,
                        ];
                    }, $transfers),
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Transfer processing failed', [
                'payment_intent_id' => $paymentIntentId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process transfers: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create a connected account
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function createConnectedAccount(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'country' => 'required|string|size:2',
            'business_type' => 'nullable|string|in:individual,company',
            'metadata' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $accountData = [
                'email' => $request->email,
                'country' => strtoupper($request->country),
                'business_type' => $request->business_type ?? 'individual',
                'metadata' => $request->metadata ?? [],
            ];

            $account = $this->stripeService->createConnectedAccount($accountData);

            return response()->json([
                'success' => true,
                'message' => 'Connected account created successfully',
                'data' => [
                    'account_id' => $account->id,
                    'email' => $account->email,
                    'country' => $account->country,
                    'type' => $account->type,
                    'charges_enabled' => $account->charges_enabled,
                    'details_submitted' => $account->details_submitted,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Connected account creation failed', [
                'error' => $e->getMessage(),
                'request_data' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create connected account: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create account onboarding link
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function createAccountLink(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'account_id' => 'required|string',
            'return_url' => 'required|url',
            'refresh_url' => 'required|url',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $accountLink = $this->stripeService->createAccountLink(
                $request->account_id,
                $request->return_url,
                $request->refresh_url
            );

            return response()->json([
                'success' => true,
                'message' => 'Account link created successfully',
                'data' => [
                    'url' => $accountLink->url,
                    'expires_at' => $accountLink->expires_at,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Account link creation failed', [
                'error' => $e->getMessage(),
                'account_id' => $request->account_id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create account link: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get supported countries
     *
     * @return JsonResponse
     */
    public function getSupportedCountries(): JsonResponse
    {
        try {
            $countries = $this->stripeService->getSupportedCountries();

            return response()->json([
                'success' => true,
                'data' => $countries,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get supported countries',
            ], 500);
        }
    }
}