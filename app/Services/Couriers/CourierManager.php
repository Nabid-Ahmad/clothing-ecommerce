<?php

namespace App\Services\Couriers;

use InvalidArgumentException;

class CourierManager
{
    public function driver(string $code): CourierDriverInterface
    {
        return match ($code) {
            'manual' => new ManualCourierDriver,
            'pathao' => new HttpCourierDriver(
                providerCode: 'pathao',
                sandboxEndpoint: 'https://courier-api-sandbox.pathao.com/aladdin/api/v1/orders',
                liveEndpoint: 'https://api-hermes.pathao.com/aladdin/api/v1/orders',
                trackingUrlTemplate: 'https://merchant.pathao.com/tracking?consignment_id={tracking}',
            ),
            'steadfast' => new HttpCourierDriver(
                providerCode: 'steadfast',
                sandboxEndpoint: 'https://portal.packzy.com/api/v1/create_order',
                liveEndpoint: 'https://portal.packzy.com/api/v1/create_order',
                trackingUrlTemplate: 'https://steadfast.com.bd/t/{tracking}',
            ),
            'redx' => new HttpCourierDriver(
                providerCode: 'redx',
                sandboxEndpoint: 'https://sandbox.redx.com.bd/v1.0.0-beta/parcel',
                liveEndpoint: 'https://openapi.redx.com.bd/v1.0.0-beta/parcel',
                trackingUrlTemplate: 'https://redx.com.bd/track-global-parcel/?trackingId={tracking}',
            ),
            default => throw new InvalidArgumentException("Unsupported courier provider: {$code}"),
        };
    }
}
