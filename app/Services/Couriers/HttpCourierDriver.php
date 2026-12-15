<?php

namespace App\Services\Couriers;

use App\Models\Courier;
use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Support\Facades\Http;
use Throwable;

class HttpCourierDriver implements CourierDriverInterface
{
    public function __construct(
        private readonly string $providerCode,
        private readonly string $sandboxEndpoint,
        private readonly string $liveEndpoint,
        private readonly string $trackingUrlTemplate,
    ) {}

    public function code(): string
    {
        return $this->providerCode;
    }

    public function isConfigured(Courier $courier): bool
    {
        $settings = $courier->settings_json ?? [];

        return $courier->is_configured
            && ! empty($settings['api_key']);
    }

    public function createConsignment(Courier $courier, Order $order, Shipment $shipment): array
    {
        $endpoint = $courier->sandbox_mode ? $this->sandboxEndpoint : $this->liveEndpoint;
        $address = $order->shipping_address_json ?? [];

        $payload = [
            'merchant_order_id' => $order->order_number,
            'recipient_name' => $order->customer_name,
            'recipient_phone' => $order->customer_phone,
            'recipient_address' => trim(($address['address_line'] ?? '').', '.($address['upazila_thana'] ?? '').', '.($address['district'] ?? '')),
            'cod_amount' => (float) $shipment->cod_amount,
            'note' => $order->customer_note ?? '',
        ];

        if (! $this->isConfigured($courier)) {
            return [
                'success' => false,
                'consignment_id' => null,
                'tracking_number' => null,
                'tracking_url' => null,
                'delivery_fee' => null,
                'endpoint' => $endpoint,
                'request' => $payload,
                'response_status' => null,
                'response' => [],
                'error' => "{$courier->name} API credentials are not configured.",
            ];
        }

        $settings = $courier->settings_json ?? [];
        $headers = [
            'Accept' => 'application/json',
            'Api-Key' => (string) ($settings['api_key'] ?? ''),
        ];

        if (! empty($settings['api_secret'])) {
            $headers['Secret-Key'] = (string) $settings['api_secret'];
        }
        if (! empty($settings['access_token'])) {
            $headers['Authorization'] = 'Bearer '.$settings['access_token'];
        }

        try {
            $response = Http::timeout(15)
                ->retry(2, 200)
                ->withHeaders($headers)
                ->post($endpoint, $payload);

            $body = $response->json() ?? [];

            if (! $response->successful()) {
                return [
                    'success' => false,
                    'consignment_id' => null,
                    'tracking_number' => null,
                    'tracking_url' => null,
                    'delivery_fee' => null,
                    'endpoint' => $endpoint,
                    'request' => $payload,
                    'response_status' => $response->status(),
                    'response' => is_array($body) ? $body : [],
                    'error' => (string) ($body['message'] ?? "Courier API returned HTTP {$response->status()}."),
                ];
            }

            $consignmentId = (string) ($body['consignment_id'] ?? $body['data']['consignment_id'] ?? $body['tracking_id'] ?? '');
            $trackingNumber = (string) ($body['tracking_code'] ?? $body['data']['tracking_code'] ?? $consignmentId);

            if ($consignmentId === '') {
                return [
                    'success' => false,
                    'consignment_id' => null,
                    'tracking_number' => null,
                    'tracking_url' => null,
                    'delivery_fee' => null,
                    'endpoint' => $endpoint,
                    'request' => $payload,
                    'response_status' => $response->status(),
                    'response' => is_array($body) ? $body : [],
                    'error' => 'Courier response did not contain a consignment identifier.',
                ];
            }

            return [
                'success' => true,
                'consignment_id' => $consignmentId,
                'tracking_number' => $trackingNumber,
                'tracking_url' => str_replace('{tracking}', urlencode($trackingNumber), $this->trackingUrlTemplate),
                'delivery_fee' => isset($body['delivery_fee']) ? (float) $body['delivery_fee'] : (float) $shipment->delivery_fee,
                'endpoint' => $endpoint,
                'request' => $payload,
                'response_status' => $response->status(),
                'response' => is_array($body) ? $body : [],
                'error' => null,
            ];
        } catch (Throwable $exception) {
            return [
                'success' => false,
                'consignment_id' => null,
                'tracking_number' => null,
                'tracking_url' => null,
                'delivery_fee' => null,
                'endpoint' => $endpoint,
                'request' => $payload,
                'response_status' => null,
                'response' => [],
                'error' => $exception->getMessage(),
            ];
        }
    }
}
