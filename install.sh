#!/bin/bash

# Laravel Stripe Payment Split System - Installation Script
# This script sets up the complete payment split system

echo "🚀 Installing Laravel Stripe Payment Split System..."
echo "=================================================="

# Check if composer is installed
if ! command -v composer &> /dev/null; then
    echo "❌ Composer is not installed. Please install Composer first."
    exit 1
fi

# Check if PHP is installed
if ! command -v php &> /dev/null; then
    echo "❌ PHP is not installed. Please install PHP 8.1 or higher."
    exit 1
fi

# Create Laravel project if it doesn't exist
if [ ! -f "artisan" ]; then
    echo "📦 Installing Laravel dependencies..."
    composer install --no-dev --optimize-autoloader
else
    echo "✅ Laravel project detected."
fi

# Copy environment file
if [ ! -f ".env" ]; then
    echo "📝 Setting up environment configuration..."
    cp .env.example .env
    echo "✅ Environment file created. Please configure your Stripe settings in .env"
else
    echo "✅ Environment file already exists."
fi

# Generate application key if not set
if grep -q "APP_KEY=$" .env; then
    echo "🔑 Generating application key..."
    php artisan key:generate
fi

# Create database and run migrations
echo "🗄️  Setting up database..."
read -p "Do you want to run migrations now? (y/N): " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    php artisan migrate
    echo "✅ Database migrations completed."
else
    echo "⚠️  Remember to run 'php artisan migrate' when your database is ready."
fi

# Create storage link
echo "🔗 Creating storage link..."
php artisan storage:link

# Set permissions
echo "🔐 Setting file permissions..."
chmod -R 755 storage
chmod -R 755 bootstrap/cache

# Display configuration instructions
echo ""
echo "🎉 Installation completed!"
echo "========================="
echo ""
echo "Next steps:"
echo "1. Configure your Stripe settings in .env file:"
echo "   - STRIPE_KEY=pk_test_your_publishable_key_here"
echo "   - STRIPE_SECRET=sk_test_your_secret_key_here"
echo "   - STRIPE_WEBHOOK_SECRET=whsec_your_webhook_secret_here"
echo "   - PAYMENT_SPLIT_PLATFORM_STRIPE_ACCOUNT=acct_your_platform_account_id"
echo ""
echo "2. Configure your database settings in .env file"
echo ""
echo "3. Run migrations if you haven't already:"
echo "   php artisan migrate"
echo ""
echo "4. Set up Stripe webhooks at https://dashboard.stripe.com/webhooks"
echo "   Point to: YOUR_DOMAIN/api/stripe/webhook"
echo "   Events to include:"
echo "   - payment_intent.succeeded"
echo "   - payment_intent.payment_failed"
echo "   - transfer.created"
echo "   - transfer.updated"
echo "   - transfer.paid"
echo "   - transfer.failed"
echo "   - account.updated"
echo ""
echo "5. Start the development server:"
echo "   php artisan serve"
echo ""
echo "📚 Documentation available in PAYMENT_SPLIT_DOCUMENTATION.md"
echo "💡 Examples available in examples/ directory"
echo ""
echo "Happy coding! 🎉"