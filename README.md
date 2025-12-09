# Laravel Payment Gateway System

This project is a Laravel-based payment processing system that supports multiple payment gateways through a clean, extensible architecture. It uses JWT authentication and includes full API documentation and testing support.

---

## 📦 Setup Instructions

Follow these steps to set up the project locally:
```bash
# Clone the project
git clone <your-repo-url>

# Install dependencies
composer install

# Create environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Run Migrations
php artisan migrate

# Generate JWT secret
php artisan jwt:secret

# Run Test Cases
php artisan test
```

### View the Application

Start the development server:
```bash
php artisan serve
```

Then open your browser and navigate to:
- `http://127.0.0.1:8000` or
- `http://localhost:8000`

### View API Documentation

Generate the API documentation:
```bash
php artisan scribe:generate
```

**Access the documentation:**
- **Browser:** Visit `http://localhost:8000/docs`
- **Postman:** Import the collection from one of these locations:
    - `public/docs/collection.json` (generated output after run the command)
    - `collection.json` (project root - if available - previously generated one)

**Postman Collection Features:**
- ✅ Automatic token management
- ✅ Bearer authentication pre-configured
- ✅ Token auto-saves on login/register
- ✅ Token auto-clears on logout
- ✅ Base URL variable included

**How to use in Postman:**
1. Import the collection file
2. Call **login** or **register** endpoint
3. Token will be automatically saved
4. All subsequent requests will use the token
5. Call **logout** to clear the token

---

## 🔌 How to Add a New Payment Gateway

This system is built using a **plug-and-play gateway architecture**, which makes it very easy to add new payment providers without modifying existing business logic.

Follow these simple steps to add a new gateway.

---

### 1. Create a New Gateway Class

Create a new file: `app/Services/Payment/Gateway/NewBankGateway.php`
```php
<?php

namespace App\Services\Payment\Gateway;

use App\Models\Order;
use App\Services\Payment\PaymentGatewayInterface;
use Illuminate\Support\Str;

class NewBankGateway implements PaymentGatewayInterface
{
    public function pay(Order $order): array
    {
        // Replace this with real API/SDK calls
        return [
            'success' => true,
            'id' => 'new_bank_' . Str::random(12),
            'meta' => ['raw' => 'ok'],
        ];
    }
}
```

### 2. Register the Gateway in GatewayManager

Open `app/Services/Payment/GatewayManager.php`

Add your new gateway to the `$gateways` array:
```php
protected array $gateways = [
    'credit_card' => CreditCardGateway::class,
    'paypal' => PaypalGateway::class,

    // ✅ Add your new gateway here
    'new_bank' => NewBankGateway::class,
];
```

### 3. (Optional) Add Configuration

If your gateway needs credentials, follow these steps:

#### Step 3.1: Update config/payments.php

Add your gateway configuration:
```php
return [
    'gateways' => [
        'credit_card' => [
            'key' => env('PAYMENT_CREDIT_CARD_KEY'),
            'secret' => env('PAYMENT_CREDIT_CARD_SECRET'),
        ],
        'paypal' => [
            'key' => env('PAYMENT_PAYPAL_KEY'),
            'secret' => env('PAYMENT_PAYPAL_SECRET'),
        ],

        // ✅ Add your new gateway here
        'new_bank' => [
            'key' => env('PAYMENT_NEW_BANK_KEY'),
            'secret' => env('PAYMENT_NEW_BANK_SECRET'),
        ],
    ],
];
```

#### Step 3.2: Add credentials to .env

Add these lines to your `.env` file:
```env
PAYMENT_NEW_BANK_KEY=your_api_key
PAYMENT_NEW_BANK_SECRET=your_secret_key
```

---

## 🔐 Using Gateway Credentials

Your gateway class can access credentials like this:

### Using Constructor
```php
protected $apiKey;
protected $secretKey;

public function __construct()
{
    $this->apiKey = config('payments.gateways.new_bank.key');
    $this->secretKey = config('payments.gateways.new_bank.secret');
}

public function pay(Order $order): array
{
    // ... your payment logic
}
```
---

### Step 4: Validation Works Automatically ✨

Once you've registered your gateway in Step 2, validation is handled automatically!

Because the system uses:
```php
$gatewayManager->supportedGateways()
```

Your new gateway is automatically:

- ✅ **Validated in requests** - The system checks if the gateway exists before processing
- ✅ **Available for API usage** - Your gateway can be used immediately via API endpoints

**No extra validation code needed!** The `GatewayManager` handles everything for you.

---

## 🎉 That's It!

Your new payment gateway is now ready to use. The system will automatically detect and use it when the gateway name is specified in payment requests.

---

