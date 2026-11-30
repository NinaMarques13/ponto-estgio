<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Higieniza CPFs existentes que possam conter máscara antes de reduzir a coluna para 11 dígitos.
        DB::table('estagiarios')
            ->select('id', 'cpf')
            ->orderBy('id')
            ->chunkById(100, function ($estagiarios) {
                foreach ($estagiarios as $estagiario) {
                    $cpfLimpo = preg_replace('/\D/', '', (string) $estagiario->cpf);
                    if ($cpfLimpo !== $estagiario->cpf) {
                        DB::table('estagiarios')
                            ->where('id', $estagiario->id)
                            ->update(['cpf' => $cpfLimpo]);
                    }
                }
            });

        Schema::table('estagiarios', function (Blueprint $table) {
            $table->string('cpf', 11)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('estagiarios', function (Blueprint $table) {
            $table->string('cpf', 14)->change();
        });
    }
};
