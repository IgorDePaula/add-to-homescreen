<?php

namespace App\Http\Controllers;

use App\Services\StripePaymentSplitService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

class StripeWebhookController extends Controller
{
    protected StripePaymentSplitService $stripeService;

    public function __construct(StripePaymentSplitService $stripeService)
    {
        $this->stripeService = $stripeService;
    }

    /**
     * Handle Stripe webhook events
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function handleWebhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $webhookSecret = config('stripe.webhook_secret');

        try {
            // Verify the webhook signature
            $event = Webhook::constructEvent(
                $payload,
                $sigHeader,
                $webhookSecret
            );

        } catch (\UnexpectedValueException $e) {
            // Invalid payload
            Log::error('Invalid webhook payload', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Invalid payload'], 400);

        } catch (SignatureVerificationException $e) {
            // Invalid signature
            Log::error('Invalid webhook signature', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        // Handle the event
        try {
            switch ($event->type) {
                case 'payment_intent.succeeded':
                    $this->handlePaymentIntentSucceeded($event->data->object);
                    break;

                case 'payment_intent.payment_failed':
                    $this->handlePaymentIntentFailed($event->data->object);
                    break;

                case 'transfer.created':
                    $this->handleTransferCreated($event->data->object);
                    break;

                case 'transfer.updated':
                case 'transfer.paid':
                    $this->handleTransferUpdated($event->data->object);
                    break;

                case 'transfer.failed':
                    $this->handleTransferFailed($event->data->object);
                    break;

                case 'account.updated':
                    $this->handleAccountUpdated($event->data->object);
                    break;

                default:
                    Log::info('Unhandled webhook event type', ['type' => $event->type]);
            }

            Log::info('Webhook processed successfully', [
                'event_id' => $event->id,
                'event_type' => $event->type,
            ]);

            return response()->json(['status' => 'success']);

        } catch (\Exception $e) {
            Log::error('Webhook processing failed', [
                'event_id' => $event->id,
                'event_type' => $event->type,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Webhook processing failed'], 500);
        }
    }

    /**
     * Handle payment intent succeeded event
     *
     * @param object $paymentIntent
     * @return void
     */
    private function handlePaymentIntentSucceeded(object $paymentIntent): void
    {
        Log::info('Payment intent succeeded', [
            'payment_intent_id' => $paymentIntent->id,
            'amount' => $paymentIntent->amount,
            'currency' => $paymentIntent->currency,
        ]);

        $this->stripeService->updatePaymentStatus($paymentIntent->id, 'succeeded');
    }

    /**
     * Handle payment intent failed event
     *
     * @param object $paymentIntent
     * @return void
     */
    private function handlePaymentIntentFailed(object $paymentIntent): void
    {
        Log::warning('Payment intent failed', [
            'payment_intent_id' => $paymentIntent->id,
            'amount' => $paymentIntent->amount,
            'currency' => $paymentIntent->currency,
            'last_payment_error' => $paymentIntent->last_payment_error,
        ]);

        $this->stripeService->updatePaymentStatus($paymentIntent->id, 'failed');
    }

    /**
     * Handle transfer created event
     *
     * @param object $transfer
     * @return void
     */
    private function handleTransferCreated(object $transfer): void
    {
        Log::info('Transfer created', [
            'transfer_id' => $transfer->id,
            'amount' => $transfer->amount,
            'currency' => $transfer->currency,
            'destination' => $transfer->destination,
        ]);

        $this->stripeService->updateTransferStatus($transfer->id, $transfer->status);
    }

    /**
     * Handle transfer updated/paid event
     *
     * @param object $transfer
     * @return void
     */
    private function handleTransferUpdated(object $transfer): void
    {
        Log::info('Transfer updated', [
            'transfer_id' => $transfer->id,
            'status' => $transfer->status,
            'amount' => $transfer->amount,
            'destination' => $transfer->destination,
        ]);

        $this->stripeService->updateTransferStatus($transfer->id, $transfer->status);
    }

    /**
     * Handle transfer failed event
     *
     * @param object $transfer
     * @return void
     */
    private function handleTransferFailed(object $transfer): void
    {
        Log::error('Transfer failed', [
            'transfer_id' => $transfer->id,
            'amount' => $transfer->amount,
            'destination' => $transfer->destination,
            'failure_code' => $transfer->failure_code ?? null,
            'failure_message' => $transfer->failure_message ?? null,
        ]);

        $this->stripeService->updateTransferStatus($transfer->id, 'failed');
    }

    /**
     * Handle account updated event
     *
     * @param object $account
     * @return void
     */
    private function handleAccountUpdated(object $account): void
    {
        Log::info('Connected account updated', [
            'account_id' => $account->id,
            'charges_enabled' => $account->charges_enabled,
            'details_submitted' => $account->details_submitted,
            'payouts_enabled' => $account->payouts_enabled ?? false,
        ]);

        // You can add custom logic here to update account status in your database
        // if you're storing connected account information
    }
}