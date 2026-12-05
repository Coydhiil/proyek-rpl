<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->enum('record_type', ['pengadaan', 'inventaris'])->default('pengadaan');
            $table->string('item_name');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('total_value', 15, 2);
            $table->date('recorded_date');
            $table->string('budget_source')->nullable();
            $table->text('usage_purpose');
            $table->string('recipient_unit');
            $table->foreignId('giver_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('receiver_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->enum('data_status', [
                'baru_dimasukkan',
                'terverifikasi',
                'disetujui_publik',
            ])->default('baru_dimasukkan');
            $table->enum('handover_status', [
                'menunggu_pemberi',
                'menunggu_penerima',
                'sudah_diserahkan',
            ])->default('menunggu_pemberi');
            $table->text('verification_notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};