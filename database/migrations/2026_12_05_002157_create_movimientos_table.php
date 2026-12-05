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
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('obra_id')->constrained('obras')->cascadeOnDelete();
            // Socio que puso o recibió la plata (el de la sesión). FK a users.
            $table->foreignId('socio_id')->constrained('users')->restrictOnDelete();
            $table->string('tipo'); // cobro o pago (TipoMovimiento)
            $table->date('fecha');
            $table->decimal('monto', 14, 2); // siempre positivo; el signo lo da el tipo
            $table->string('medio'); // transferencia o efectivo (MedioPago)
            $table->string('concepto')->nullable();
            $table->text('detalle')->nullable();
            $table->boolean('es_adelanto')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('movimientos');
    }
};
