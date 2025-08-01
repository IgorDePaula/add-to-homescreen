# Laravel Stripe Payment Split System

A comprehensive Laravel application for handling payment splits across multiple countries using Stripe Connect.

## Features

- **Multi-Country Support**: Process payments and splits across 40+ countries
- **Automatic Transfers**: Automatically distribute payments to recipients
- **Platform Fees**: Configurable platform commission
- **Webhook Handling**: Real-time updates for payments and transfers
- **Connected Accounts**: Easy onboarding for recipients
- **Currency Management**: Automatic currency detection per country

## Installation

1. **Install Dependencies**
   ```bash
   composer install
   ```

2. **Environment Configuration**
   Copy `.env.example` to `.env` and configure your Stripe settings:
   ```bash
   cp .env.example .env
   ```

3. **Configure Stripe Settings**
   ```env
   STRIPE_KEY=pk_test_your_publishable_key_here
   STRIPE_SECRET=sk_test_your_secret_key_here
   STRIPE_WEBHOOK_SECRET=whsec_your_webhook_secret_here
   PAYMENT_SPLIT_PLATFORM_STRIPE_ACCOUNT=acct_your_platform_account_id
   PAYMENT_SPLIT_PLATFORM_FEE_PERCENTAGE=2.5
   ```

4. **Run Migrations**
   ```bash
   php artisan migrate
   ```

## API Endpoints

### Payment Split Endpoints

#### Create Payment Intent
**POST** `/api/payment-split/create-payment-intent`

Creates a payment intent with multiple recipients for splitting payments.

**Request Body:**
```json
{
  "amount": 10000,
  "currency": "USD",
  "customer_email": "customer@example.com",
  "customer_name": "John Doe",
  "recipients": [
    {
      "account_id": "acct_recipient1",
      "percentage": 60,
      "name": "Recipient 1",
      "email": "recipient1@example.com",
      "country": "US"
    },
    {
      "account_id": "acct_recipient2", 
      "percentage": 40,
      "name": "Recipient 2",
      "email": "recipient2@example.com",
      "country": "CA"
    }
  ],
  "metadata": {
    "order_id": "order_123"
  }
}
```

**Response:**
```json
{
  "success": true,
  "message": "Payment intent created successfully",
  "data": {
    "payment_intent_id": "pi_xxxxxxxxxxxx",
    "client_secret": "pi_xxxxxxxxxxxx_secret_xxxxxx",
    "amount": 10000,
    "currency": "usd",
    "payment_split_id": 1
  }
}
```

#### Get Payment Split Details
**GET** `/api/payment-split/payment/{paymentIntentId}`

Retrieves detailed information about a payment split.

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "payment_intent_id": "pi_xxxxxxxxxxxx",
    "total_amount": 10000,
    "formatted_amount": "100.00",
    "currency": "USD",
    "platform_fee_amount": 250,
    "platform_fee_percentage": "2.50",
    "payment_status": "succeeded",
    "customer_email": "customer@example.com",
    "customer_name": "John Doe",
    "recipients": [
      {
        "id": 1,
        "name": "Recipient 1",
        "email": "recipient1@example.com",
        "country": "US",
        "amount": 5850,
        "formatted_amount": "58.50",
        "currency": "USD",
        "percentage": "60.00",
        "transfer_status": "paid",
        "transfer_id": "tr_xxxxxxxxxxxx"
      }
    ]
  }
}
```

#### Process Transfers Manually
**POST** `/api/payment-split/process-transfers/{paymentIntentId}`

Manually triggers transfer processing for a completed payment.

#### Get Supported Countries
**GET** `/api/payment-split/supported-countries`

Returns list of supported countries and their currencies.

### Connected Account Endpoints

#### Create Connected Account
**POST** `/api/connected-accounts/create`

Creates a new Stripe Connect account for a recipient.

**Request Body:**
```json
{
  "email": "recipient@example.com",
  "country": "US",
  "business_type": "individual"
}
```

#### Create Account Onboarding Link
**POST** `/api/connected-accounts/create-link`

Creates an onboarding link for account setup.

**Request Body:**
```json
{
  "account_id": "acct_xxxxxxxxxxxx",
  "return_url": "https://yourapp.com/onboarding/return",
  "refresh_url": "https://yourapp.com/onboarding/refresh"
}
```

### Webhook Endpoint
**POST** `/api/stripe/webhook`

Handles Stripe webhook events for payment and transfer updates.

## Supported Countries

The system supports payments and transfers to 40+ countries including:

- **North America**: US, CA, MX
- **Europe**: GB, DE, FR, ES, IT, NL, SE, NO, DK, FI, IE, AT, BE, CH, LU, PT, GR, PL, CZ, SK, HU, SI, LV, LT, EE, MT, CY, BG, RO, HR
- **Asia Pacific**: JP, SG, HK, NZ, MY, TH, IN, AU
- **South America**: BR

Each country has its default currency automatically configured.

## Usage Examples

### Frontend Integration (JavaScript)

```javascript
// Create payment intent
const response = await fetch('/api/payment-split/create-payment-intent', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
  },
  body: JSON.stringify({
    amount: 10000, // $100.00
    currency: 'USD',
    customer_email: 'customer@example.com',
    recipients: [
      {
        account_id: 'acct_recipient1',
        percentage: 70,
        name: 'Store Owner',
        country: 'US'
      },
      {
        account_id: 'acct_recipient2',
        percentage: 30,
        name: 'Affiliate Partner',
        country: 'CA'
      }
    ]
  })
});

const { client_secret } = await response.json();

// Use with Stripe.js
const stripe = Stripe('pk_test_your_publishable_key');
const { error } = await stripe.confirmCardPayment(client_secret, {
  payment_method: {
    card: cardElement,
    billing_details: {
      name: 'Customer Name',
      email: 'customer@example.com'
    }
  }
});
```

### Backend Usage (PHP)

```php
use App\Services\StripePaymentSplitService;

// Inject the service
$stripeService = app(StripePaymentSplitService::class);

// Create payment intent
$paymentData = [
    'amount' => 10000,
    'currency' => 'USD',
    'customer_email' => 'customer@example.com'
];

$recipients = [
    [
        'account_id' => 'acct_recipient1',
        'percentage' => 70,
        'name' => 'Store Owner',
        'country' => 'US'
    ],
    [
        'account_id' => 'acct_recipient2',
        'percentage' => 30,
        'name' => 'Affiliate Partner',
        'country' => 'CA'
    ]
];

$result = $stripeService->createPaymentIntent($paymentData, $recipients);
```

## Workflow

1. **Account Creation**: Recipients create Stripe Connect accounts
2. **Onboarding**: Complete account verification through Stripe
3. **Payment Intent**: Create payment with split configuration
4. **Payment Processing**: Customer completes payment
5. **Automatic Transfers**: System automatically transfers funds to recipients
6. **Webhook Updates**: Real-time status updates via webhooks

## Configuration Options

### Platform Fees
Configure your platform commission in the environment file:
```env
PAYMENT_SPLIT_PLATFORM_FEE_PERCENTAGE=2.5
```

### Automatic Transfers
Enable/disable automatic transfer processing:
```env
STRIPE_AUTO_TRANSFER=true
```

### Transfer Limits
Set minimum and maximum transfer amounts:
```env
STRIPE_MIN_TRANSFER_AMOUNT=50
STRIPE_MAX_TRANSFER_AMOUNT=100000000
```

## Security Considerations

1. **Webhook Verification**: All webhooks are verified using Stripe signatures
2. **Environment Variables**: Store sensitive keys in environment variables
3. **Validation**: All inputs are validated before processing
4. **Logging**: Comprehensive logging for audit trails
5. **Error Handling**: Graceful error handling with detailed logging

## Testing

1. Use Stripe test keys for development
2. Test with different countries and currencies
3. Verify webhook handling with Stripe CLI
4. Test payment failures and edge cases

## Troubleshooting

### Common Issues

1. **Invalid Country**: Ensure country codes are supported
2. **Percentage Validation**: Total recipient percentages cannot exceed 100%
3. **Account Not Ready**: Connected accounts must complete onboarding
4. **Currency Mismatch**: Ensure currencies match country defaults
5. **Webhook Failures**: Verify webhook endpoint and secret configuration

### Logs
Check Laravel logs for detailed error information:
```bash
tail -f storage/logs/laravel.log
```

## Support

For technical support or questions about implementation, refer to:
- [Stripe Connect Documentation](https://stripe.com/docs/connect)
- [Laravel Documentation](https://laravel.com/docs)
- System logs for debugging information