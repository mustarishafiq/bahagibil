<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->string('token', 32)->unique();
            $table->string('host_key', 64);
            $table->boolean('open')->default(false);
            $table->unsignedInteger('version')->default(1);
            $table->string('merchant')->default('');
            $table->string('currency', 3)->default('MYR');
            // Money is in the smallest unit: sen, cents, yen.
            $table->integer('printed_total')->nullable();
            $table->boolean('hard_to_read')->default(false);
            $table->string('photo')->nullable();
            $table->string('qr')->nullable();
            $table->string('pay_note', 200)->default('');
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
        Schema::create('lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
            // An item is picked by people. A charge (SST, service, rounding, discount) follows what they picked.
            $table->boolean('is_charge')->default(false);
            $table->unsignedSmallInteger('position');
            $table->string('name', 80);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->integer('amount');
        });
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $table->string('name', 30);
            // Empty for someone the host added.
            $table->string('person_key', 64)->nullable();
            $table->boolean('is_payer')->default(false);
            $table->integer('paid_amount')->nullable();
        });
        Schema::create('picks', function (Blueprint $table) {
            $table->foreignId('line_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->unsignedSmallInteger('portions');
            $table->primary(['line_id', 'person_id']);
        });
    }

    public function down(): void
    {
        foreach (['picks', 'people', 'lines', 'bills'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
