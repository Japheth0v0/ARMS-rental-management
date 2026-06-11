<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('apartments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('landlord_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('location');
            $table->text('address')->nullable();
            $table->decimal('water_rate', 10, 2)->default(60.00)->comment('KSh per cubic metre');
            $table->boolean('is_active')->default(true);
            $table->date('sold_date')->nullable();
            $table->text('sold_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('caretaker_apartments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caretaker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('apartment_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['caretaker_id','apartment_id']);
        });

        Schema::create('unit_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apartment_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100)->comment('e.g. Bedsitter, 1 Bedroom, 2 Bedroom');
            $table->text('description')->nullable();
            $table->decimal('rent_amount', 10, 2);
            $table->timestamps();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apartment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_type_id')->constrained()->restrictOnDelete();
            $table->string('unit_number', 20)->comment('e.g. A1, B3');
            $table->string('floor', 30)->nullable();
            $table->enum('status', ['occupied','vacant'])->default('vacant');
            $table->string('water_meter_number', 50)->nullable();
            $table->decimal('previous_water_reading', 10, 2)->default(0.00);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['apartment_id','unit_number']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('units');
        Schema::dropIfExists('unit_types');
        Schema::dropIfExists('caretaker_apartments');
        Schema::dropIfExists('apartments');
    }
};
