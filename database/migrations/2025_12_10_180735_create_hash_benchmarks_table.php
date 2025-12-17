<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hash_benchmarks', function (Blueprint $table) {
            $table->id();
            $table->string('algorithm'); // JANGAN pakai ->after('id')
            $table->enum('operation_type', ['hash', 'verify']);
            $table->decimal('execution_time', 10, 6);
            $table->bigInteger('memory_used');
            $table->json('parameters')->nullable();
            $table->timestamps();
            
            // Index untuk query yang lebih cepat
            $table->index(['algorithm', 'operation_type']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hash_benchmarks');
    }
};