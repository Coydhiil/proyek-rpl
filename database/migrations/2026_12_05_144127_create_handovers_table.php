<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->unique()->constrained('assets')->cascadeOnDelete();
            $table->timestamp('giver_confirmed_at')->nullable();
            $table->text('giver_notes')->nullable();
            $table->timestamp('receiver_confirmed_at')->nullable();
            $table->enum('item_condition', [
                'baik_lengkap',
                'kekurangan_ringan',
                'rusak_tidak_sesuai',
            ])->nullable();
            $table->text('receiver_notes')->nullable();
            $table->string('bast_number')->unique()->nullable();
            $table->timestamp('bast_generated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handovers');
    }
};