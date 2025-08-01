<?php

namespace App\Services;

use App\Models\PaymentSplit;
use App\Models\SplitRecipient;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;
use Stripe\PaymentIntent;
use Stripe\Stripe;
use Stripe\Transfer;
use Stripe\Account;

class StripePaymentSplitService
{
    public function __construct()
    {
        Stripe::setApiKey(config('stripe.secret_key'));
    }

    /**
     * Create a payment intent with split recipients
     *
     * @param array $paymentData
     * @param array $recipients
     * @return array
     * @throws ApiErrorException
     */
    public function createPaymentIntent(array $paymentData, array $recipients): array
    {
        $totalAmount = $paymentData['amount'];
        $currency = $paymentData['currency'] ?? 'USD';
        $transferGroup = 'group_' . uniqid();

        // Calculate platform fee
        $platformFeePercentage = config('stripe.platform.fee_percentage', 2.5);
        $platformFeeAmount = (int) round($totalAmount * ($platformFeePercentage / 100));

        // Validate recipients total percentage
        $totalPercentage = array_sum(array_column($recipients, 'percentage'));
        if ($totalPercentage > 100) {
            throw new \InvalidArgumentException('Total recipient percentage cannot exceed 100%');
        }

        // Create payment intent
        $paymentIntent = PaymentIntent::create([
            'amount' => $totalAmount,
            'currency' => strtolower($currency),
            'transfer_group' => $transferGroup,
            'application_fee_amount' => $platformFeeAmount,
            'on_behalf_of' => config('stripe.platform.account_id'),
            'metadata' => [
                'split_payment' => 'true',
                'recipients_count' => count($recipients),
                'platform_fee_percentage' => $platformFeePercentage,
            ],
        ]);

        // Store payment split in database
        $paymentSplit = PaymentSplit::create([
            'payment_intent_id' => $paymentIntent->id,
            'total_amount' => $totalAmount,
            'currency' => $currency,
            'platform_fee_amount' => $platformFeeAmount,
            'platform_fee_percentage' => $platformFeePercentage,
            'customer_email' => $paymentData['customer_email'] ?? null,
            'customer_name' => $paymentData['customer_name'] ?? null,
            'payment_status' => $paymentIntent->status,
            'stripe_transfer_group' => $transferGroup,
            'metadata' => $paymentData['metadata'] ?? [],
        ]);

        // Store recipients
        foreach ($recipients as $recipient) {
            $recipientAmount = (int) round(($totalAmount - $platformFeeAmount) * ($recipient['percentage'] / 100));

            SplitRecipient::create([
                'payment_split_id' => $paymentSplit->id,
                'stripe_account_id' => $recipient['account_id'],
                'amount' => $recipientAmount,
                'currency' => $currency,
                'country' => $recipient['country'],
                'recipient_name' => $recipient['name'],
                'recipient_email' => $recipient['email'] ?? null,
                'percentage' => $recipient['percentage'],
                'metadata' => $recipient['metadata'] ?? [],
            ]);
        }

        return [
            'payment_intent' => $paymentIntent,
            'payment_split' => $paymentSplit,
            'client_secret' => $paymentIntent->client_secret,
        ];
    }

    /**
     * Process transfers after successful payment
     *
     * @param string $paymentIntentId
     * @return array
     * @throws ApiErrorException
     */
    public function processTransfers(string $paymentIntentId): array
    {
        $paymentSplit = PaymentSplit::where('payment_intent_id', $paymentIntentId)->first();

        if (!$paymentSplit) {
            throw new \Exception('Payment split not found');
        }

        if ($paymentSplit->payment_status !== 'succeeded') {
            throw new \Exception('Payment not completed');
        }

        $transfers = [];
        $recipients = $paymentSplit->recipients;

        foreach ($recipients as $recipient) {
            if ($recipient->transfer_id) {
                continue; // Transfer already created
            }

            try {
                $transfer = Transfer::create([
                    'amount' => $recipient->amount,
                    'currency' => strtolower($recipient->currency),
                    'destination' => $recipient->stripe_account_id,
                    'transfer_group' => $paymentSplit->stripe_transfer_group,
                    'metadata' => [
                        'recipient_id' => $recipient->id,
                        'payment_split_id' => $paymentSplit->id,
                        'recipient_country' => $recipient->country,
                    ],
                ]);

                $recipient->update([
                    'transfer_id' => $transfer->id,
                    'transfer_status' => $transfer->status,
                ]);

                $transfers[] = $transfer;

                Log::info('Transfer created', [
                    'transfer_id' => $transfer->id,
                    'amount' => $recipient->amount,
                    'recipient' => $recipient->recipient_name,
                    'country' => $recipient->country,
                ]);

            } catch (ApiErrorException $e) {
                Log::error('Transfer failed', [
                    'recipient_id' => $recipient->id,
                    'error' => $e->getMessage(),
                ]);

                $recipient->update([
                    'transfer_status' => 'failed',
                ]);

                throw $e;
            }
        }

        return $transfers;
    }

    /**
     * Create a connected account for a recipient
     *
     * @param array $accountData
     * @return Account
     * @throws ApiErrorException
     */
    public function createConnectedAccount(array $accountData): Account
    {
        $country = strtoupper($accountData['country']);
        
        if (!in_array($country, config('stripe.supported_countries'))) {
            throw new \InvalidArgumentException("Country {$country} is not supported");
        }

        $account = Account::create([
            'type' => 'express',
            'country' => $country,
            'email' => $accountData['email'],
            'capabilities' => [
                'card_payments' => ['requested' => true],
                'transfers' => ['requested' => true],
            ],
            'business_type' => $accountData['business_type'] ?? 'individual',
            'metadata' => $accountData['metadata'] ?? [],
        ]);

        return $account;
    }

    /**
     * Create account link for onboarding
     *
     * @param string $accountId
     * @param string $returnUrl
     * @param string $refreshUrl
     * @return \Stripe\AccountLink
     * @throws ApiErrorException
     */
    public function createAccountLink(string $accountId, string $returnUrl, string $refreshUrl): \Stripe\AccountLink
    {
        return \Stripe\AccountLink::create([
            'account' => $accountId,
            'refresh_url' => $refreshUrl,
            'return_url' => $returnUrl,
            'type' => 'account_onboarding',
        ]);
    }

    /**
     * Get payment split details
     *
     * @param string $paymentIntentId
     * @return PaymentSplit|null
     */
    public function getPaymentSplit(string $paymentIntentId): ?PaymentSplit
    {
        return PaymentSplit::with('recipients')
            ->where('payment_intent_id', $paymentIntentId)
            ->first();
    }

    /**
     * Update payment status from webhook
     *
     * @param string $paymentIntentId
     * @param string $status
     * @return void
     */
    public function updatePaymentStatus(string $paymentIntentId, string $status): void
    {
        $paymentSplit = PaymentSplit::where('payment_intent_id', $paymentIntentId)->first();

        if ($paymentSplit) {
            $paymentSplit->update(['payment_status' => $status]);

            // Automatically process transfers if payment succeeded
            if ($status === 'succeeded' && config('stripe.transfers.automatic')) {
                try {
                    $this->processTransfers($paymentIntentId);
                } catch (\Exception $e) {
                    Log::error('Automatic transfer processing failed', [
                        'payment_intent_id' => $paymentIntentId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * Update transfer status from webhook
     *
     * @param string $transferId
     * @param string $status
     * @return void
     */
    public function updateTransferStatus(string $transferId, string $status): void
    {
        $recipient = SplitRecipient::where('transfer_id', $transferId)->first();

        if ($recipient) {
            $recipient->update(['transfer_status' => $status]);

            Log::info('Transfer status updated', [
                'transfer_id' => $transferId,
                'status' => $status,
                'recipient' => $recipient->recipient_name,
            ]);
        }
    }

    /**
     * Get supported countries with their currencies
     *
     * @return array
     */
    public function getSupportedCountries(): array
    {
        $countries = config('stripe.supported_countries');
        $currencies = config('stripe.country_currencies');

        return array_map(function ($country) use ($currencies) {
            return [
                'code' => $country,
                'currency' => $currencies[$country] ?? 'USD',
            ];
        }, $countries);
    }
}