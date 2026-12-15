<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 40)->unique();
            $table->boolean('is_active')->default(false);
            $table->boolean('is_configured')->default(false);
            $table->boolean('sandbox_mode')->default(true);
            $table->text('settings_json')->nullable();
            $table->decimal('inside_dhaka_fee', 10, 2)->default(70.00);
            $table->decimal('outside_dhaka_fee', 10, 2)->default(130.00);
            $table->timestamps();
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('courier_id')->constrained('couriers')->restrictOnDelete();
            $table->string('idempotency_key', 100)->unique();
            $table->string('consignment_id', 120)->nullable()->index();
            $table->string('tracking_number', 120)->nullable()->index();
            $table->string('tracking_url', 500)->nullable();
            $table->decimal('cod_amount', 12, 2)->default(0.00);
            $table->decimal('delivery_fee', 10, 2)->default(0.00);
            $table->enum('status', [
                'pending',
                'booked',
                'picked_up',
                'in_transit',
                'out_for_delivery',
                'delivered',
                'failed',
                'returned',
                'cancelled',
            ])->default('pending');
            $table->boolean('is_return')->default(false);
            $table->string('failure_reason', 255)->nullable();
            $table->json('courier_response_json')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('courier_id');
            $table->index('status');
        });

        Schema::create('courier_api_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courier_id')->constrained('couriers')->cascadeOnDelete();
            $table->foreignId('shipment_id')->nullable()->constrained('shipments')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('action', 60);
            $table->string('endpoint', 300);
            $table->json('request_payload')->nullable();
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->json('response_payload')->nullable();
            $table->boolean('is_success')->default(false);
            $table->string('error_message', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('courier_id');
            $table->index('order_id');
            $table->index('created_at');
        });

        Schema::create('webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40);
            $table->string('event_type', 80)->nullable();
            $table->string('external_id', 150)->nullable()->index();
            $table->boolean('signature_valid')->default(false);
            $table->json('payload_json')->nullable();
            $table->string('status', 40)->default('received');
            $table->string('error_message', 500)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['provider', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_logs');
        Schema::dropIfExists('courier_api_logs');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('couriers');
    }
};
