<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('apartment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('landlord_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('national_id', 30);
            $table->string('next_of_kin_name')->nullable();
            $table->string('next_of_kin_phone', 20)->nullable();
            $table->date('move_in_date');
            $table->date('move_out_date')->nullable();
            $table->date('lease_end_date')->nullable();
            $table->integer('notice_period_days')->default(30);
            $table->decimal('deposit_amount', 10, 2)->default(0);
            $table->enum('deposit_status', ['held','partially_refunded','fully_refunded'])->default('held');
            $table->decimal('deposit_refund_amount', 10, 2)->nullable();
            $table->enum('status', ['active','moved_out','blacklisted'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('apartment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('landlord_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recorded_by')->constrained('users');
            $table->string('receipt_number', 30)->unique();
            $table->decimal('amount', 10, 2);
            $table->enum('payment_type', ['rent','water','service_charge','penalty','deposit']);
            $table->enum('payment_mode', ['mpesa','cash','bank_transfer']);
            $table->string('reference_number', 80)->nullable();
            $table->date('payment_date');
            $table->string('period_month', 7)->comment('YYYY-MM');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('water_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('apartment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('landlord_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recorded_by')->constrained('users');
            $table->decimal('previous_reading', 10, 2)->default(0);
            $table->decimal('current_reading', 10, 2);
            $table->decimal('units_used', 10, 2)->default(0);
            $table->decimal('rate_per_unit', 10, 2);
            $table->decimal('amount_billed', 10, 2)->default(0);
            $table->string('period_month', 7);
            $table->date('reading_date');
            $table->boolean('is_paid')->default(false);
            $table->timestamps();
            $table->unique(['unit_id','period_month']);
        });

        Schema::create('rent_penalties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('landlord_id')->constrained('users')->cascadeOnDelete();
            $table->string('period_month', 7);
            $table->integer('days_overdue')->default(0);
            $table->decimal('penalty_per_day', 10, 2)->default(500.00);
            $table->decimal('total_penalty', 10, 2)->default(0);
            $table->boolean('is_paid')->default(false);
            $table->date('calculated_date');
            $table->timestamps();
            $table->unique(['tenant_id','period_month']);
        });

        Schema::create('service_charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('apartment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('landlord_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 10, 2)->default(200.00);
            $table->string('period_month', 7);
            $table->boolean('is_paid')->default(false);
            $table->timestamps();
            $table->unique(['tenant_id','period_month']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('service_charges');
        Schema::dropIfExists('rent_penalties');
        Schema::dropIfExists('water_readings');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('tenants');
    }
};
