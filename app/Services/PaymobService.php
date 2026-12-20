<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaymobService
{
    public function configurationError(): ?string
    {
        foreach (['secret_key', 'public_key', 'card_integration_id', 'hmac_secret', 'public_url'] as $key) {
            if (!config('services.paymob.' . $key))
                return __('Paymob setup is incomplete. Configure the required keys and a public HTTPS URL in .env.');
        }
        if (!ctype_digit((string) config('services.paymob.card_integration_id')))
            return __('The Paymob card integration ID must be numeric.');
        if (!str_starts_with((string) config('services.paymob.public_url'), 'https://'))
            return __('Paymob requires a public HTTPS URL for callbacks.');
        if (!function_exists('curl_init'))
            return __('The PHP cURL extension is required for card payments.');
        return null;
    }

    public function createCheckout(Booking $booking, array $user): string
    {
        if ($error = $this->configurationError())
            throw new RuntimeException($error);
        $phone = preg_replace('/\D/', '', (string) ($user['phone'] ?? ''));
        if (str_starts_with($phone, '0'))
            $phone = '20' . substr($phone, 1);
        elseif (!str_starts_with($phone, '20'))
            $phone = '20' . $phone;
        $parts = preg_split('/\s+/', trim((string) $user['full_name']), 2);
        $amount = (int) round((float) $booking->total_amount * 100);
        $base = rtrim((string) config('services.paymob.public_url'), '/');
        $payload = [
            'amount' => $amount,
            'currency' => 'EGP',
            'payment_methods' => [(int) config('services.paymob.card_integration_id')],
            'items' => [['name' => 'Cinema tickets ' . $booking->booking_ref, 'amount' => $amount, 'description' => 'Movie ticket reservation', 'quantity' => 1]],
            'billing_data' => ['apartment' => 'NA', 'first_name' => $parts[0] ?: 'Guest', 'last_name' => $parts[1] ?? 'Customer', 'street' => 'NA', 'building' => 'NA', 'phone_number' => '+' . $phone, 'city' => 'Cairo', 'country' => 'EG', 'email' => $user['email'], 'floor' => 'NA', 'state' => 'Cairo'],
            'special_reference' => $booking->booking_ref,
            'extras' => ['booking_ref' => $booking->booking_ref],
            'expiration' => 900,
            'notification_url' => $base . route('api.v1.payments.paymob.callback', [], false),
            'redirection_url' => $base . route('bookings.payment-return', ['ref' => $booking->booking_ref], false),
        ];
        $response = Http::withHeaders(['Authorization' => 'Token ' . config('services.paymob.secret_key')])->acceptJson()->timeout(25)->post('https://accept.paymob.com/v1/intention/', $payload);
        if (!$response->successful()) {
            throw new RuntimeException('Paymob could not start checkout (HTTP ' . $response->status() . ').');
        }
        $data = $response->json();
        if (empty($data['client_secret']) || empty($data['id']))
            throw new RuntimeException('Paymob did not return a valid checkout intention.');

        $booking->payments()->create([
            'provider' => 'paymob',
            'provider_reference' => (string) ($data['intention_order_id'] ?? $data['id']),
            'amount' => $booking->total_amount,
            'currency' => 'EGP',
            'status' => 'initiated',
            'payload' => ['intention_id' => $data['id'], 'order_id' => $data['intention_order_id'] ?? null],
        ]);
        return 'https://accept.paymob.com/unifiedcheckout/?publicKey=' . rawurlencode((string) config('services.paymob.public_key')) . '&clientSecret=' . rawurlencode($data['client_secret']);
    }

    public function validHmac(array $object, string $received): bool
    {
        $secret = (string) config('services.paymob.hmac_secret');
        if ($secret === '' || $received === '')
            return false;
        $values = [
            $object['amount_cents'] ?? '',
            $object['created_at'] ?? '',
            $object['currency'] ?? '',
            $object['error_occured'] ?? '',
            $object['has_parent_transaction'] ?? '',
            $object['id'] ?? '',
            $object['integration_id'] ?? '',
            $object['is_3d_secure'] ?? '',
            $object['is_auth'] ?? '',
            $object['is_capture'] ?? '',
            $object['is_standalone_payment'] ?? '',
            $object['is_voided'] ?? '',
            $object['order']['id'] ?? '',
            $object['owner'] ?? '',
            $object['pending'] ?? '',
            $object['source_data']['pan'] ?? '',
            $object['source_data']['sub_type'] ?? '',
            $object['source_data']['type'] ?? '',
            $object['success'] ?? '',
        ];
        $string = implode('', array_map(static function ($value): string {
            if (is_bool($value))
                return $value ? 'true' : 'false';
            return $value === null ? '' : (string) $value;
        }, $values));
        return hash_equals(strtolower(hash_hmac('sha512', $string, $secret)), strtolower($received));
    }
}
