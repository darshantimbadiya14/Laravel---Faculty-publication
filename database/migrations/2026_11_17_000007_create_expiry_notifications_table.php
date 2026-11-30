<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expiry_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('certification_id')->constrained('certifications')->cascadeOnDelete();
            $table->unsignedSmallInteger('days_before'); // 30 | 15 | 7
            $table->date('expiry_date');                 // which expiry this reminder was for
            $table->string('sent_to', 150);
            $table->timestamp('sent_at');
            $table->timestamps();

            $table->unique(['certification_id', 'days_before', 'expiry_date'], 'expiry_notif_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expiry_notifications');
    }
};
