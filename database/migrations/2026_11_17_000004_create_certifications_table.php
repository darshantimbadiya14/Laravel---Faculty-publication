<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certifications', function (Blueprint $table) {
            $table->id();
            $table->string('certificate_number', 30)->unique();
            $table->string('certificate_name', 150);
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('issuing_organization', 150);
            $table->date('issue_date');
            $table->date('expiry_date')->nullable();
            $table->string('status', 20)->default('pending'); // active | pending | expired | rejected
            $table->string('file_path')->nullable();
            $table->text('description')->nullable();
            $table->string('verification_token', 36)->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('expiry_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certifications');
    }
};
