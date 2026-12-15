<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('estado')->default('pendiente');
            $table->string('mp_preference_id')->nullable();
            $table->string('mp_payment_id')->nullable();
            $table->string('mp_status')->nullable();
            $table->timestamp('pagado_at')->nullable();
        });

        // Los pedidos que ya existan se consideran como pagados, ya que se crearon antes de la integración con MercadoPago
        DB::table('pedidos')->update(['estado' => 'pagado']);
    }

    function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn(['estado', 'mp_preference_id', 'mp_payment_id', 'mp_status', 'pagado_at']);
        });
    }
};