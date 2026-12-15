<?php

namespace App\Services\Payments;

use App\Enums\PaymentMethod;
use InvalidArgumentException;

class PaymentGatewayManager
{
    public function driver(PaymentMethod|string $method): PaymentGatewayInterface
    {
        $enum = $method instanceof PaymentMethod ? $method : PaymentMethod::tryFrom($method);

        if ($enum === null) {
            throw new InvalidArgumentException("Unsupported payment gateway: {$method}");
        }

        return match ($enum) {
            PaymentMethod::Cod => new ConfigurableGatewayDriver(PaymentMethod::Cod, offline: true),
            PaymentMethod::BankTransfer => new ConfigurableGatewayDriver(PaymentMethod::BankTransfer, offline: true),
            PaymentMethod::Bkash => new ConfigurableGatewayDriver(PaymentMethod::Bkash, offline: false, webhookSecretConfigKey: 'services.payment_gateways.bkash.webhook_secret'),
            PaymentMethod::Nagad => new ConfigurableGatewayDriver(PaymentMethod::Nagad, offline: false, webhookSecretConfigKey: 'services.payment_gateways.nagad.webhook_secret'),
            PaymentMethod::Rocket => new ConfigurableGatewayDriver(PaymentMethod::Rocket, offline: false, webhookSecretConfigKey: 'services.payment_gateways.rocket.webhook_secret'),
            PaymentMethod::Sslcommerz => new ConfigurableGatewayDriver(PaymentMethod::Sslcommerz, offline: false, webhookSecretConfigKey: 'services.payment_gateways.sslcommerz.webhook_secret'),
        };
    }

    /**
     * @return list<array{code: string, label: string, configured: bool}>
     */
    public function allStatuses(): array
    {
        $list = [];
        foreach (PaymentMethod::cases() as $method) {
            $driver = $this->driver($method);
            $list[] = [
                'code' => $driver->code(),
                'label' => $driver->label(),
                'configured' => $driver->isConfigured(),
            ];
        }

        return $list;
    }
}
