# Snippe Laravel Package

A Laravel package for integrating the Snippe Payment Gateway.

## Installation

You can install the package via composer:

```bash
composer require tairocruiz/laravel-snippe-pg
```

If you are developing locally, add the local path to your project's `composer.json`:

```json
"repositories": [
    {
        "type": "path",
        "url": "./laravel-snippe-pg"
    }
]
```

## Configuration

You can publish the config file with:

```bash
php artisan vendor:publish --provider="Snippe\LaravelSnippePg\SnippeServiceProvider" --tag="config"
```

### Automatic Database Configuration

If your app uses a `settings` table to store configurations, you can enable automatic fetching in `config/snippe.php` or your `.env`:

```env
SNIPPE_DB_CONFIG=true
SNIPPE_DB_TABLE=settings           # Your table name
SNIPPE_DB_KEY_COLUMN=key           # Column name for the key
SNIPPE_DB_VALUE_COLUMN=value       # Column name for the value
```

The package will look for the following keys in your table:
- `snippe_secret_key`
- `snippe_webhook_secret`

If found, these will take precedence over `.env` values but can still be overridden at runtime.

## Usage

### Using Database-Stored Keys (Dynamic)

If your keys change frequently and are stored in the database, you can set them at runtime before making requests:

```php
use Snippe\LaravelSnippePg\Facades\Snippe;
use App\Models\Setting; // Example model

// Fetch your key from DB
$secretKey = Setting::where('key', 'snippe_secret')->value('value');

// Set it dynamically
Snippe::setSecretKey($secretKey);

// Now create the payment
$payment = Snippe::createPayment([
    'amount' => 1000,
    'phone_number' => '255712345678',
    // ...
]);
```

### Creating a Payment (Static/Default Config)
```php
use Snippe\LaravelSnippePg\Facades\Snippe;

$payment = Snippe::createPayment([
    'amount' => 1000,
    'phone_number' => '255712345678',
    'first_name' => 'John',
    'last_name' => 'Doe',
    'email' => 'john@example.com',
    'webhook_url' => 'https://your-site.com/api/webhooks/snippe',
    'metadata' => [
        'order_id' => '12345'
    ]
]);
```

### Handling Webhooks with Dynamic Secrets

```php
public function handle(Request $request)
{
    $signature = $request->header('X-Webhook-Signature');
    $payload = $request->getContent();
    
    // Fetch dynamic webhook secret
    $webhookSecret = Setting::where('key', 'snippe_webhook_secret')->value('value');

    if (!Snippe::setWebhookSecret($webhookSecret)->verifyWebhook($signature, $payload)) {
        return response()->json(['message' => 'Invalid signature'], 400);
    }
    
    // ...
}
```

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.
