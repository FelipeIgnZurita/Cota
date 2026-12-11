<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rubro_id')->constrained('rubros')->cascadeOnDelete();
            $table->foreignId('item_frecuente_id')->nullable()->constrained('items_frecuentes')->nullOnDelete();
            $table->foreignId('contratista_id')->nullable()->constrained('contratistas')->nullOnDelete();
            $table->string('tipo'); // material o mano_obra (TipoItem)
            $table->string('descripcion');
            $table->string('unidad');
            $table->decimal('cantidad', 12, 2);
            $table->decimal('precio_unitario', 14, 2);
            $table->boolean('bonificado')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
