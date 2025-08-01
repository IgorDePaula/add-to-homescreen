# Laravel Stripe Payment Split System

A comprehensive Laravel application for processing payment splits across multiple countries using Stripe Connect. This system enables platforms to automatically distribute payments to multiple recipients in different countries with configurable fees and real-time webhook handling.

## 🚀 Quick Start

1. **Install Dependencies**
   ```bash
   chmod +x install.sh
   ./install.sh
   ```

2. **Configure Stripe**
   - Add your Stripe keys to `.env`
   - Set up your platform account
   - Configure webhook endpoints

3. **Run Migrations**
   ```bash
   php artisan migrate
   ```

4. **Start Development Server**
   ```bash
   php artisan serve
   ```

## ✨ Features

- **Multi-Country Support**: Process payments across 40+ countries
- **Automatic Transfers**: Split payments automatically to recipients
- **Platform Fees**: Configurable commission structure
- **Real-time Webhooks**: Live updates for payments and transfers
- **Connected Accounts**: Easy recipient onboarding
- **Currency Management**: Automatic currency detection per country
- **Comprehensive API**: RESTful endpoints for all operations
- **Frontend Integration**: JavaScript SDK for easy integration

## 🌍 Supported Countries

The system supports payments and transfers to recipients in:

**North America**: US, CA, MX  
**Europe**: GB, DE, FR, ES, IT, NL, SE, NO, DK, FI, IE, AT, BE, CH, LU, PT, GR, PL, CZ, SK, HU, SI, LV, LT, EE, MT, CY, BG, RO, HR  
**Asia Pacific**: JP, SG, HK, NZ, MY, TH, IN, AU  
**South America**: BR

## 📚 Documentation

- **[Complete Documentation](PAYMENT_SPLIT_DOCUMENTATION.md)** - Comprehensive guide
- **[PHP Examples](examples/payment-split-example.php)** - Backend integration examples
- **[JavaScript Examples](examples/frontend-integration.js)** - Frontend integration guide

## 🏗️ Architecture

```
├── app/
│   ├── Http/Controllers/
│   │   ├── PaymentSplitController.php
│   │   └── StripeWebhookController.php
│   ├── Models/
│   │   ├── PaymentSplit.php
│   │   └── SplitRecipient.php
│   └── Services/
│       └── StripePaymentSplitService.php
├── config/
│   └── stripe.php
├── database/migrations/
├── routes/api.php
└── examples/
```

## 🔧 API Endpoints

### Payment Operations
- `POST /api/payment-split/create-payment-intent` - Create split payment
- `GET /api/payment-split/payment/{id}` - Get payment details
- `POST /api/payment-split/process-transfers/{id}` - Process transfers
- `GET /api/payment-split/supported-countries` - List supported countries

### Account Management
- `POST /api/connected-accounts/create` - Create connected account
- `POST /api/connected-accounts/create-link` - Generate onboarding link

### Webhooks
- `POST /api/stripe/webhook` - Handle Stripe events

## 💡 Usage Example

```php
use App\Services\StripePaymentSplitService;

$stripeService = app(StripePaymentSplitService::class);

$paymentData = [
    'amount' => 10000, // $100.00
    'currency' => 'USD',
    'customer_email' => 'customer@example.com'
];

$recipients = [
    [
        'account_id' => 'acct_seller',
        'percentage' => 80,
        'name' => 'Seller',
        'country' => 'US'
    ],
    [
        'account_id' => 'acct_affiliate',
        'percentage' => 15,
        'name' => 'Affiliate',
        'country' => 'CA'
    ]
    // Platform keeps 5% + platform fee
];

$result = $stripeService->createPaymentIntent($paymentData, $recipients);
```

## 🔐 Security Features

- **Webhook Signature Verification**: All webhooks verified with Stripe signatures
- **Input Validation**: Comprehensive validation for all API inputs
- **Error Handling**: Graceful error handling with detailed logging
- **Environment Variables**: Secure storage of sensitive configurations

## 🚀 Use Cases

- **E-commerce Marketplaces**: Split payments between sellers and affiliates
- **Service Platforms**: Distribute payments to international service providers
- **Content Platforms**: Share revenue between creators and editors
- **Consulting Networks**: Split fees among consultants in different countries

## 📊 Workflow

1. **Account Setup**: Recipients create and verify Stripe Connect accounts
2. **Payment Intent**: Platform creates payment with split configuration
3. **Customer Payment**: Customer completes payment via Stripe
4. **Automatic Distribution**: System automatically transfers funds to recipients
5. **Real-time Updates**: Webhooks provide live status updates

## 🛠️ Development

### Requirements
- PHP 8.1+
- Laravel 10+
- MySQL/PostgreSQL
- Stripe Account with Connect enabled

### Environment Variables
```env
STRIPE_KEY=pk_test_your_publishable_key
STRIPE_SECRET=sk_test_your_secret_key
STRIPE_WEBHOOK_SECRET=whsec_your_webhook_secret
PAYMENT_SPLIT_PLATFORM_STRIPE_ACCOUNT=acct_your_platform_account
PAYMENT_SPLIT_PLATFORM_FEE_PERCENTAGE=2.5
```

### Testing
```bash
# Run with test data
php examples/payment-split-example.php

# Test webhooks with Stripe CLI
stripe listen --forward-to localhost:8000/api/stripe/webhook
```

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## 📄 License

This project is open-sourced software licensed under the [MIT license](LICENSE).

## 🆘 Support

For support and questions:
- Check the [documentation](PAYMENT_SPLIT_DOCUMENTATION.md)
- Review [examples](examples/)
- Check Laravel logs for debugging

---

Built with ❤️ using Laravel and Stripe Connect