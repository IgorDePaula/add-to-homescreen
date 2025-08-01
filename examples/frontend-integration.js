/**
 * Frontend Integration Example
 * Laravel Stripe Payment Split System
 * 
 * This file demonstrates how to integrate the payment split system
 * with a frontend application using Stripe Elements.
 */

class PaymentSplitIntegration {
    constructor(publishableKey, apiBaseUrl = '/api') {
        this.stripe = Stripe(publishableKey);
        this.apiBaseUrl = apiBaseUrl;
        this.elements = null;
        this.cardElement = null;
    }

    /**
     * Initialize Stripe Elements
     */
    initializeElements() {
        this.elements = this.stripe.elements();
        
        const style = {
            base: {
                fontSize: '16px',
                color: '#424770',
                '::placeholder': {
                    color: '#aab7c4',
                },
                padding: '12px',
            },
            invalid: {
                color: '#9e2146',
            },
        };

        this.cardElement = this.elements.create('card', { style });
        this.cardElement.mount('#card-element');

        // Handle real-time validation errors from the card Element
        this.cardElement.on('change', ({ error }) => {
            const displayError = document.getElementById('card-errors');
            if (error) {
                displayError.textContent = error.message;
            } else {
                displayError.textContent = '';
            }
        });
    }

    /**
     * Create payment intent with split recipients
     */
    async createPaymentIntent(paymentData) {
        try {
            const response = await fetch(`${this.apiBaseUrl}/payment-split/create-payment-intent`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.getCSRFToken(),
                },
                body: JSON.stringify(paymentData)
            });

            const result = await response.json();
            
            if (!result.success) {
                throw new Error(result.message || 'Failed to create payment intent');
            }

            return result.data;
        } catch (error) {
            console.error('Error creating payment intent:', error);
            throw error;
        }
    }

    /**
     * Process payment using Stripe
     */
    async processPayment(clientSecret, customerData) {
        try {
            const { error, paymentIntent } = await this.stripe.confirmCardPayment(clientSecret, {
                payment_method: {
                    card: this.cardElement,
                    billing_details: {
                        name: customerData.name,
                        email: customerData.email,
                        address: customerData.address || {}
                    }
                }
            });

            if (error) {
                throw new Error(error.message);
            }

            return paymentIntent;
        } catch (error) {
            console.error('Error processing payment:', error);
            throw error;
        }
    }

    /**
     * Get payment split details
     */
    async getPaymentSplit(paymentIntentId) {
        try {
            const response = await fetch(`${this.apiBaseUrl}/payment-split/payment/${paymentIntentId}`);
            const result = await response.json();
            
            if (!result.success) {
                throw new Error(result.message || 'Failed to get payment split');
            }

            return result.data;
        } catch (error) {
            console.error('Error getting payment split:', error);
            throw error;
        }
    }

    /**
     * Get supported countries
     */
    async getSupportedCountries() {
        try {
            const response = await fetch(`${this.apiBaseUrl}/payment-split/supported-countries`);
            const result = await response.json();
            
            if (!result.success) {
                throw new Error(result.message || 'Failed to get supported countries');
            }

            return result.data;
        } catch (error) {
            console.error('Error getting supported countries:', error);
            throw error;
        }
    }

    /**
     * Create connected account
     */
    async createConnectedAccount(accountData) {
        try {
            const response = await fetch(`${this.apiBaseUrl}/connected-accounts/create`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.getCSRFToken(),
                },
                body: JSON.stringify(accountData)
            });

            const result = await response.json();
            
            if (!result.success) {
                throw new Error(result.message || 'Failed to create connected account');
            }

            return result.data;
        } catch (error) {
            console.error('Error creating connected account:', error);
            throw error;
        }
    }

    /**
     * Create account onboarding link
     */
    async createAccountLink(accountId, returnUrl, refreshUrl) {
        try {
            const response = await fetch(`${this.apiBaseUrl}/connected-accounts/create-link`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': this.getCSRFToken(),
                },
                body: JSON.stringify({
                    account_id: accountId,
                    return_url: returnUrl,
                    refresh_url: refreshUrl
                })
            });

            const result = await response.json();
            
            if (!result.success) {
                throw new Error(result.message || 'Failed to create account link');
            }

            return result.data;
        } catch (error) {
            console.error('Error creating account link:', error);
            throw error;
        }
    }

    /**
     * Get CSRF token for Laravel
     */
    getCSRFToken() {
        const token = document.querySelector('meta[name="csrf-token"]');
        return token ? token.getAttribute('content') : '';
    }

    /**
     * Show loading state
     */
    showLoading(element) {
        element.disabled = true;
        element.textContent = 'Processing...';
    }

    /**
     * Hide loading state
     */
    hideLoading(element, originalText) {
        element.disabled = false;
        element.textContent = originalText;
    }

    /**
     * Display error message
     */
    displayError(message) {
        const errorElement = document.getElementById('error-message');
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.style.display = 'block';
        } else {
            alert(message);
        }
    }

    /**
     * Display success message
     */
    displaySuccess(message) {
        const successElement = document.getElementById('success-message');
        if (successElement) {
            successElement.textContent = message;
            successElement.style.display = 'block';
        } else {
            alert(message);
        }
    }
}

/**
 * Example Usage: E-commerce Marketplace Checkout
 */
async function ecommerceCheckoutExample() {
    // Initialize payment integration
    const paymentIntegration = new PaymentSplitIntegration('pk_test_your_publishable_key_here');
    paymentIntegration.initializeElements();

    // Example: Handle checkout form submission
    document.getElementById('checkout-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        
        const submitButton = event.target.querySelector('[type="submit"]');
        const originalText = submitButton.textContent;
        
        try {
            paymentIntegration.showLoading(submitButton);

            // Collect form data
            const formData = new FormData(event.target);
            
            // Payment data for marketplace split
            const paymentData = {
                amount: parseInt(formData.get('amount')) * 100, // Convert to cents
                currency: formData.get('currency') || 'USD',
                customer_email: formData.get('customer_email'),
                customer_name: formData.get('customer_name'),
                recipients: [
                    {
                        account_id: formData.get('seller_account_id'),
                        percentage: 85, // Seller gets 85%
                        name: formData.get('seller_name'),
                        country: formData.get('seller_country')
                    },
                    {
                        account_id: formData.get('affiliate_account_id'),
                        percentage: 10, // Affiliate gets 10%
                        name: formData.get('affiliate_name'),
                        country: formData.get('affiliate_country')
                    }
                    // Platform keeps 5% + platform fee
                ],
                metadata: {
                    order_id: formData.get('order_id'),
                    product_name: formData.get('product_name')
                }
            };

            // Create payment intent
            const paymentIntent = await paymentIntegration.createPaymentIntent(paymentData);

            // Process payment
            const result = await paymentIntegration.processPayment(
                paymentIntent.client_secret,
                {
                    name: paymentData.customer_name,
                    email: paymentData.customer_email
                }
            );

            // Payment successful
            paymentIntegration.displaySuccess(`Payment successful! Payment ID: ${result.id}`);
            
            // Redirect to success page or update UI
            window.location.href = `/checkout/success?payment_intent=${result.id}`;

        } catch (error) {
            paymentIntegration.displayError(error.message);
        } finally {
            paymentIntegration.hideLoading(submitButton, originalText);
        }
    });
}

/**
 * Example Usage: Service Provider Onboarding
 */
async function serviceProviderOnboardingExample() {
    const paymentIntegration = new PaymentSplitIntegration('pk_test_your_publishable_key_here');

    document.getElementById('onboarding-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        
        const formData = new FormData(event.target);
        
        try {
            // Create connected account
            const account = await paymentIntegration.createConnectedAccount({
                email: formData.get('email'),
                country: formData.get('country'),
                business_type: formData.get('business_type') || 'individual'
            });

            // Create onboarding link
            const accountLink = await paymentIntegration.createAccountLink(
                account.account_id,
                `${window.location.origin}/onboarding/complete`,
                `${window.location.origin}/onboarding/refresh`
            );

            // Redirect to Stripe onboarding
            window.location.href = accountLink.url;

        } catch (error) {
            paymentIntegration.displayError(error.message);
        }
    });
}

/**
 * Example Usage: Payment Status Tracking
 */
async function paymentStatusTrackingExample() {
    const paymentIntegration = new PaymentSplitIntegration('pk_test_your_publishable_key_here');
    
    // Get payment intent ID from URL or form
    const urlParams = new URLSearchParams(window.location.search);
    const paymentIntentId = urlParams.get('payment_intent');
    
    if (paymentIntentId) {
        try {
            const paymentSplit = await paymentIntegration.getPaymentSplit(paymentIntentId);
            
            // Display payment details
            document.getElementById('payment-amount').textContent = paymentSplit.formatted_amount;
            document.getElementById('payment-currency').textContent = paymentSplit.currency;
            document.getElementById('payment-status').textContent = paymentSplit.payment_status;
            
            // Display recipients
            const recipientsList = document.getElementById('recipients-list');
            paymentSplit.recipients.forEach(recipient => {
                const recipientElement = document.createElement('div');
                recipientElement.innerHTML = `
                    <div class="recipient-item">
                        <h4>${recipient.name}</h4>
                        <p>Amount: ${recipient.formatted_amount} ${recipient.currency}</p>
                        <p>Country: ${recipient.country}</p>
                        <p>Transfer Status: ${recipient.transfer_status}</p>
                    </div>
                `;
                recipientsList.appendChild(recipientElement);
            });
            
        } catch (error) {
            paymentIntegration.displayError('Failed to load payment details');
        }
    }
}

/**
 * Example Usage: Country Selection
 */
async function countrySelectionExample() {
    const paymentIntegration = new PaymentSplitIntegration('pk_test_your_publishable_key_here');
    
    try {
        const countries = await paymentIntegration.getSupportedCountries();
        
        const countrySelect = document.getElementById('country-select');
        countries.forEach(country => {
            const option = document.createElement('option');
            option.value = country.code;
            option.textContent = `${country.code} (${country.currency})`;
            countrySelect.appendChild(option);
        });
        
    } catch (error) {
        console.error('Failed to load countries:', error);
    }
}

// Initialize examples when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Initialize based on page
    if (document.getElementById('checkout-form')) {
        ecommerceCheckoutExample();
    }
    
    if (document.getElementById('onboarding-form')) {
        serviceProviderOnboardingExample();
    }
    
    if (document.getElementById('payment-details')) {
        paymentStatusTrackingExample();
    }
    
    if (document.getElementById('country-select')) {
        countrySelectionExample();
    }
});