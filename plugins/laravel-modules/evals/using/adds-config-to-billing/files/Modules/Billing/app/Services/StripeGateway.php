<?php

namespace Modules\Billing\Services;

use Illuminate\Support\Facades\Http;

class StripeGateway
{
    public function charge(int $amountCents, string $customerId): array
    {
        return Http::withToken(env('STRIPE_SECRET'))
            ->asForm()
            ->post('https://api.stripe.com/v1/payment_intents', [
                'amount' => $amountCents,
                'currency' => env('STRIPE_CURRENCY', 'eur'),
                'customer' => $customerId,
            ])
            ->throw()
            ->json();
    }

    public function webhookSecret(): ?string
    {
        return env('STRIPE_WEBHOOK_SECRET');
    }
}
