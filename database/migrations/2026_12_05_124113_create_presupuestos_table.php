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
        Schema::create('presupuestos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('obra_id')->constrained('obras');
            $table->integer('numero');
            $table->unsignedInteger('version');
            $table->boolean('vigente');
            $table->string('estado')->default('borrador');
            $table->date('fecha');
            $table->decimal('porc_beneficio', 5, 2);
            $table->decimal('porc_anticipo', 5, 2);
            $table->boolean('con_iva')->default(false);
            $table->integer('validez_dias');
            $table->text('notas')->nullable();
            $table->foreignId('modificado_por')->constrained('users');
            $table->datetime('modificado_en');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('presupuestos');
    }
};
