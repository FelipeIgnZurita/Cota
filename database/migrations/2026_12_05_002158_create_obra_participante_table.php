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
        Schema::create('obra_participante', function (Blueprint $table) {
            $table->foreignId('obra_id')->constrained('obras')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            // Porcentaje de la ganancia de esta obra para este participante.
            // Los porcentajes de una obra deben sumar 100 (se valida en la app).
            $table->decimal('porcentaje', 5, 2);
            $table->timestamps();

            $table->primary(['obra_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('obra_participante');
    }
};
