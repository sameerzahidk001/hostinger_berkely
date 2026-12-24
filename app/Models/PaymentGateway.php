<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentGateway extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'test_keys',
        'production_keys',
        'active',
        'status',
    ];

    protected $casts = [
        'test_keys' => 'array',
        'production_keys' => 'array',
        'active' => 'boolean',
    ];

    public static function stripeSlugForCurrency(string $currency): string
    {
        $code = strtoupper(trim($currency));

        return $code === 'USD' || $code === '' ? 'stripe' : 'stripe-' . strtolower($code);
    }

    public static function ensureStripe(): self
    {
        return static::query()->firstOrCreate(
            ['slug' => 'stripe'],
            [
                'name' => 'Stripe (USD)',
                'status' => 'test',
                'active' => false,
                'test_keys' => ['client_id' => '', 'secret_key' => '', 'webhook_secret' => ''],
                'production_keys' => ['client_id' => '', 'secret_key' => '', 'webhook_secret' => ''],
            ]
        );
    }

    public static function ensureEventStripeGateways(): void
    {
        $usd = self::ensureStripe();
        $emptyKeys = ['client_id' => '', 'secret_key' => '', 'webhook_secret' => ''];
        foreach (Event::CURRENCIES as $code) {
            if ($code === 'USD') {
                continue;
            }
            $slug = self::stripeSlugForCurrency($code);
            if (self::query()->where('slug', $slug)->exists()) {
                continue;
            }
            self::query()->create([
                'slug' => $slug,
                'name' => 'Stripe (' . $code . ')',
                'status' => $usd->status ?: 'test',
                'active' => (bool) $usd->active,
                'test_keys' => is_array($usd->test_keys) ? $usd->test_keys : $emptyKeys,
                'production_keys' => is_array($usd->production_keys) ? $usd->production_keys : $emptyKeys,
            ]);
        }
    }

    public function isStripe(): bool
    {
        $slug = strtolower((string) $this->slug);

        return $slug === 'stripe' || str_starts_with($slug, 'stripe-');
    }

    public function stripeCurrency(): string
    {
        $slug = strtolower((string) $this->slug);
        if ($slug === 'stripe') {
            return 'USD';
        }
        if (str_starts_with($slug, 'stripe-')) {
            return strtoupper(substr($slug, 7));
        }

        return '';
    }
}
