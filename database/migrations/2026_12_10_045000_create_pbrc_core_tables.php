<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->dateTime('event_at');
            $table->string('city', 100);
            $table->string('province', 100)->default('Papua');
            $table->text('description')->nullable();
            $table->string('route_image')->nullable();
            $table->dateTime('registration_opens_at')->nullable();
            $table->dateTime('registration_closes_at')->nullable();
            $table->text('rpc_info')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });

        Schema::create('event_faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('question');
            $table->text('answer');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('ticket_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->string('name', 50);
            $table->string('bib_prefix', 10);
            $table->unsignedInteger('quota');
            $table->unsignedInteger('reserved_count')->default(0);
            $table->unsignedInteger('sold_count')->default(0);
            $table->unsignedInteger('last_bib_seq')->default(0);
            $table->unsignedTinyInteger('min_age')->default(0);
            $table->timestamps();
            $table->unique(['event_id', 'name']);
            $table->unique(['event_id', 'bib_prefix']);
        });

        Schema::create('price_phases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('ticket_categories')->cascadeOnDelete();
            $table->string('phase', 20);
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('service_fee')->default(0);
            $table->unsignedInteger('phase_quota')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->timestamps();
            $table->unique(['category_id', 'phase']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 32)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained('ticket_categories')->restrictOnDelete();
            $table->foreignId('price_phase_id')->nullable()->constrained('price_phases')->nullOnDelete();
            $table->unsignedBigInteger('ticket_price');
            $table->unsignedBigInteger('service_fee')->default(0);
            $table->unsignedBigInteger('total_amount');
            $table->string('status', 20)->default('PENDING')->index();
            $table->string('pending_key', 64)->nullable()->unique();
            $table->string('idempotency_key', 64)->unique();
            $table->string('snap_token', 255)->nullable();
            $table->string('payment_type', 50)->nullable();
            $table->string('gateway_transaction_id', 100)->nullable()->index();
            $table->dateTime('expires_at')->nullable()->index();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('emailed_at')->nullable();
            $table->text('refund_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('full_name');
            $table->string('identity_type', 20);
            $table->text('identity_number');
            $table->char('identity_hash', 64)->index();
            $table->string('active_key', 128)->nullable()->unique();
            $table->date('birth_date');
            $table->string('gender', 20);
            $table->string('phone', 30);
            $table->string('email');
            $table->string('city', 100);
            $table->string('jersey_size', 10);
            $table->text('emergency_name');
            $table->text('emergency_phone');
            $table->string('emergency_relation', 80);
            $table->string('guardian_name')->nullable();
            $table->boolean('guardian_consent')->default(false);
            $table->string('terms_version', 30);
            $table->dateTime('terms_consented_at');
            $table->string('privacy_version', 30);
            $table->dateTime('privacy_consented_at');
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained('ticket_categories')->restrictOnDelete();
            $table->unsignedInteger('bib_seq');
            $table->string('bib_number', 20);
            $table->char('qr_token', 64)->unique();
            $table->dateTime('emailed_at')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['event_id', 'bib_number']);
            $table->unique(['category_id', 'bib_seq']);
        });

        Schema::create('payment_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('transaction_id', 100)->nullable()->index();
            $table->string('transaction_status', 50)->nullable();
            $table->char('notification_key', 64)->unique();
            $table->json('payload');
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('rpc_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('staff_id')->constrained('users')->restrictOnDelete();
            $table->string('proxy_name')->nullable();
            $table->string('authorization_reference')->nullable();
            $table->dateTime('claimed_at');
            $table->dateTime('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('revocation_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('rpc_scan_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('staff_id')->constrained('users')->restrictOnDelete();
            $table->string('result', 30);
            $table->text('note')->nullable();
            $table->dateTime('scanned_at')->index();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 100);
            $table->string('subject_type', 100)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('rpc_scan_logs');
        Schema::dropIfExists('rpc_claims');
        Schema::dropIfExists('payment_notifications');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('participants');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('price_phases');
        Schema::dropIfExists('ticket_categories');
        Schema::dropIfExists('event_faqs');
        Schema::dropIfExists('events');
    }
};
