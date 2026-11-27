<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faculty_id')->constrained('faculties')->cascadeOnDelete();
            $table->string('title');
            $table->string('publication_type', 30);
            $table->string('venue');
            $table->string('co_authors', 500)->nullable();
            $table->date('publication_date');
            $table->string('issn_isbn', 20)->nullable();
            $table->string('doi')->nullable()->unique();
            $table->string('indexing', 30)->default('None');
            $table->string('status', 20)->default('Published');
            $table->string('url')->nullable();
            $table->text('abstract')->nullable();
            $table->timestamps();

            $table->index('publication_date');
            $table->index('publication_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publications');
    }
};
