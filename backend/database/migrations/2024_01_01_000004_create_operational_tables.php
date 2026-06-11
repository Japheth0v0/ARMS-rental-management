<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('apartment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('landlord_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('conducted_by')->constrained('users');
            $table->enum('type', ['check_in','check_out']);
            $table->date('inspection_date');
            $table->enum('walls',    ['good','fair','damaged'])->default('good');
            $table->enum('windows',  ['good','fair','damaged'])->default('good');
            $table->enum('doors',    ['good','fair','damaged'])->default('good');
            $table->enum('floor',    ['good','fair','damaged'])->default('good');
            $table->enum('sink',     ['good','fair','damaged'])->default('good');
            $table->enum('toilet',   ['good','fair','damaged'])->default('good');
            $table->enum('electrical',   ['good','fair','damaged'])->default('good');
            $table->enum('water_system', ['good','fair','damaged'])->default('good');
            $table->text('damage_notes')->nullable();
            $table->decimal('repair_cost', 10, 2)->default(0);
            $table->json('photos')->nullable();
            $table->boolean('is_complete')->default(false);
            $table->timestamps();
        });

        Schema::create('maintenance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('apartment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('landlord_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reported_by')->constrained('users');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->enum('priority', ['low','medium','high','urgent'])->default('medium');
            $table->enum('status', ['pending','in_progress','resolved','cancelled'])->default('pending');
            $table->decimal('repair_cost', 10, 2)->nullable();
            $table->date('resolved_date')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('message');
            $table->enum('type', ['rent_due','rent_overdue','penalty_applied','water_due',
                'service_charge_due','maintenance_update','deposit_pending','unit_vacant','general'])
                ->default('general');
            $table->string('notifiable_type')->nullable();
            $table->unsignedBigInteger('notifiable_id')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('landlord_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->string('model_type', 100);
            $table->unsignedBigInteger('model_id');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('maintenance_requests');
        Schema::dropIfExists('inspections');
    }
};
