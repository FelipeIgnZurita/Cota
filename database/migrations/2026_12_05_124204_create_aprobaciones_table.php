<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aprobaciones', function (Blueprint $table) {
            $table->foreignId('presupuesto_id')->constrained('presupuestos')->cascadeOnDelete();
            $table->foreignId('socio_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('fecha');

            $table->primary(['presupuesto_id', 'socio_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aprobaciones');
    }
};
