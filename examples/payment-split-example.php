<?php

/**
 * Payment Split Example - Laravel Stripe Integration
 * 
 * This example demonstrates how to create a payment split across multiple
 * countries using the Laravel Stripe Payment Split System.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\StripePaymentSplitService;
use Illuminate\Http\Request;

class PaymentSplitExample
{
    private StripePaymentSplitService $stripeService;

    public function __construct()
    {
        $this->stripeService = new StripePaymentSplitService();
    }

    /**
     * Example 1: E-commerce Marketplace
     * Split payment between seller, affiliate, and platform
     */
    public function ecommerceMarketplaceExample()
    {
        echo "=== E-commerce Marketplace Example ===\n";

        // Payment details: $500 order
        $paymentData = [
            'amount' => 50000, // $500.00 in cents
            'currency' => 'USD',
            'customer_email' => 'buyer@example.com',
            'customer_name' => 'John Smith',
            'metadata' => [
                'order_id' => 'ORD-2024-001',
                'product_name' => 'Premium Software License'
            ]
        ];

        // Recipients: Seller (80%), Affiliate (15%), Platform keeps 5%
        $recipients = [
            [
                'account_id' => 'acct_seller_usa',
                'percentage' => 80,
                'name' => 'Tech Store USA',
                'email' => 'seller@techstore.com',
                'country' => 'US',
                'metadata' => ['role' => 'seller']
            ],
            [
                'account_id' => 'acct_affiliate_canada',
                'percentage' => 15,
                'name' => 'Marketing Partner CA',
                'email' => 'partner@marketing.ca',
                'country' => 'CA',
                'metadata' => ['role' => 'affiliate']
            ]
        ];

        try {
            $result = $this->stripeService->createPaymentIntent($paymentData, $recipients);
            
            echo "✅ Payment Intent Created:\n";
            echo "   Payment Intent ID: {$result['payment_intent']->id}\n";
            echo "   Client Secret: {$result['client_secret']}\n";
            echo "   Total Amount: $" . ($result['payment_intent']->amount / 100) . "\n";
            echo "   Seller gets: $" . (50000 * 0.80 * 0.975 / 100) . " (after platform fee)\n";
            echo "   Affiliate gets: $" . (50000 * 0.15 * 0.975 / 100) . " (after platform fee)\n";
            echo "   Platform fee: $" . (50000 * 0.025 / 100) . "\n\n";

        } catch (Exception $e) {
            echo "❌ Error: " . $e->getMessage() . "\n\n";
        }
    }

    /**
     * Example 2: International Service Platform
     * Split payment between multiple service providers in different countries
     */
    public function internationalServiceExample()
    {
        echo "=== International Service Platform Example ===\n";

        // Payment details: €300 consulting service
        $paymentData = [
            'amount' => 30000, // €300.00 in cents
            'currency' => 'EUR',
            'customer_email' => 'client@company.com',
            'customer_name' => 'ABC Corporation',
            'metadata' => [
                'project_id' => 'PROJ-2024-042',
                'service_type' => 'Multi-country Consulting'
            ]
        ];

        // Recipients across Europe
        $recipients = [
            [
                'account_id' => 'acct_consultant_germany',
                'percentage' => 40,
                'name' => 'Schmidt Consulting GmbH',
                'email' => 'info@schmidt-consulting.de',
                'country' => 'DE',
                'metadata' => ['specialization' => 'technical_analysis']
            ],
            [
                'account_id' => 'acct_consultant_france',
                'percentage' => 35,
                'name' => 'Dubois & Associates',
                'email' => 'contact@dubois-assoc.fr',
                'country' => 'FR',
                'metadata' => ['specialization' => 'market_research']
            ],
            [
                'account_id' => 'acct_consultant_uk',
                'percentage' => 25,
                'name' => 'Johnson Advisory Ltd',
                'email' => 'hello@johnson-advisory.co.uk',
                'country' => 'GB',
                'metadata' => ['specialization' => 'strategy']
            ]
        ];

        try {
            $result = $this->stripeService->createPaymentIntent($paymentData, $recipients);
            
            echo "✅ Payment Intent Created:\n";
            echo "   Payment Intent ID: {$result['payment_intent']->id}\n";
            echo "   Total Amount: €" . ($result['payment_intent']->amount / 100) . "\n";
            echo "   German Consultant: €" . (30000 * 0.40 * 0.975 / 100) . "\n";
            echo "   French Consultant: €" . (30000 * 0.35 * 0.975 / 100) . "\n";
            echo "   UK Consultant: €" . (30000 * 0.25 * 0.975 / 100) . "\n";
            echo "   Platform fee: €" . (30000 * 0.025 / 100) . "\n\n";

        } catch (Exception $e) {
            echo "❌ Error: " . $e->getMessage() . "\n\n";
        }
    }

    /**
     * Example 3: Content Creator Platform
     * Split payment between content creator, editor, and platform
     */
    public function contentCreatorExample()
    {
        echo "=== Content Creator Platform Example ===\n";

        // Payment details: $150 video production
        $paymentData = [
            'amount' => 15000, // $150.00 in cents
            'currency' => 'USD',
            'customer_email' => 'brand@company.com',
            'customer_name' => 'Brand Marketing Team',
            'metadata' => [
                'campaign_id' => 'CAMP-2024-007',
                'content_type' => 'promotional_video'
            ]
        ];

        // Recipients: Creator, Editor, Platform
        $recipients = [
            [
                'account_id' => 'acct_creator_usa',
                'percentage' => 70,
                'name' => 'Creative Studios',
                'email' => 'creator@creativestudios.com',
                'country' => 'US',
                'metadata' => ['role' => 'primary_creator']
            ],
            [
                'account_id' => 'acct_editor_india',
                'percentage' => 25,
                'name' => 'Edit Pro India',
                'email' => 'editor@editpro.in',
                'country' => 'IN',
                'metadata' => ['role' => 'video_editor']
            ]
        ];

        try {
            $result = $this->stripeService->createPaymentIntent($paymentData, $recipients);
            
            echo "✅ Payment Intent Created:\n";
            echo "   Payment Intent ID: {$result['payment_intent']->id}\n";
            echo "   Creator gets: $" . (15000 * 0.70 * 0.975 / 100) . "\n";
            echo "   Editor gets: $" . (15000 * 0.25 * 0.975 / 100) . "\n";
            echo "   Platform keeps: $" . (15000 * 0.05 / 100) . " + platform fee\n\n";

        } catch (Exception $e) {
            echo "❌ Error: " . $e->getMessage() . "\n\n";
        }
    }

    /**
     * Example 4: Creating Connected Accounts
     * Demonstrate how to onboard new recipients
     */
    public function createConnectedAccountsExample()
    {
        echo "=== Creating Connected Accounts Example ===\n";

        $accounts = [
            [
                'email' => 'newrecipient@example.com',
                'country' => 'US',
                'business_type' => 'individual'
            ],
            [
                'email' => 'company@example.ca',
                'country' => 'CA',
                'business_type' => 'company'
            ],
            [
                'email' => 'freelancer@example.de',
                'country' => 'DE',
                'business_type' => 'individual'
            ]
        ];

        foreach ($accounts as $index => $accountData) {
            try {
                $account = $this->stripeService->createConnectedAccount($accountData);
                
                echo "✅ Account " . ($index + 1) . " Created:\n";
                echo "   Account ID: {$account->id}\n";
                echo "   Email: {$account->email}\n";
                echo "   Country: {$account->country}\n";
                echo "   Type: {$account->type}\n";
                
                // Create onboarding link
                $accountLink = $this->stripeService->createAccountLink(
                    $account->id,
                    'https://yourapp.com/onboarding/return',
                    'https://yourapp.com/onboarding/refresh'
                );
                
                echo "   Onboarding URL: {$accountLink->url}\n\n";

            } catch (Exception $e) {
                echo "❌ Error creating account " . ($index + 1) . ": " . $e->getMessage() . "\n\n";
            }
        }
    }

    /**
     * Example 5: Processing Transfers Manually
     */
    public function manualTransferExample()
    {
        echo "=== Manual Transfer Processing Example ===\n";

        $paymentIntentId = 'pi_example_payment_intent'; // Replace with actual payment intent ID

        try {
            $transfers = $this->stripeService->processTransfers($paymentIntentId);
            
            echo "✅ Transfers Processed:\n";
            echo "   Number of transfers: " . count($transfers) . "\n";
            
            foreach ($transfers as $index => $transfer) {
                echo "   Transfer " . ($index + 1) . ":\n";
                echo "     ID: {$transfer->id}\n";
                echo "     Amount: $" . ($transfer->amount / 100) . "\n";
                echo "     Destination: {$transfer->destination}\n";
                echo "     Status: {$transfer->status}\n\n";
            }

        } catch (Exception $e) {
            echo "❌ Error processing transfers: " . $e->getMessage() . "\n\n";
        }
    }

    /**
     * Example 6: Getting Supported Countries
     */
    public function supportedCountriesExample()
    {
        echo "=== Supported Countries Example ===\n";

        try {
            $countries = $this->stripeService->getSupportedCountries();
            
            echo "✅ Supported Countries (" . count($countries) . " total):\n";
            
            foreach ($countries as $country) {
                echo "   {$country['code']} - {$country['currency']}\n";
            }
            echo "\n";

        } catch (Exception $e) {
            echo "❌ Error getting countries: " . $e->getMessage() . "\n\n";
        }
    }

    /**
     * Run all examples
     */
    public function runAllExamples()
    {
        echo "🚀 Laravel Stripe Payment Split Examples\n";
        echo "==========================================\n\n";

        $this->ecommerceMarketplaceExample();
        $this->internationalServiceExample();
        $this->contentCreatorExample();
        $this->createConnectedAccountsExample();
        $this->supportedCountriesExample();
        // Note: manualTransferExample requires an actual payment intent ID
        
        echo "✨ All examples completed!\n";
        echo "Remember to use test API keys for development.\n";
    }
}

// Run examples if script is executed directly
if (basename(__FILE__) === basename($_SERVER['SCRIPT_NAME'])) {
    $examples = new PaymentSplitExample();
    $examples->runAllExamples();
}