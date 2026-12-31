<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publications', function (Blueprint $table) {
            $table->string('volume', 20)->nullable();
            $table->string('issue', 20)->nullable();
            $table->string('pages', 30)->nullable();
            $table->string('quartile', 2)->nullable();
            $table->decimal('impact_factor', 6, 3)->nullable();
            $table->unsignedInteger('citations')->default(0);

            $table->string('document_path')->nullable();
            $table->string('document_name')->nullable();

            $table->string('approval_status', 20)->default('pending'); // pending | approved | rejected
            $table->string('approval_remarks', 500)->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->softDeletes();

            $table->index('approval_status');
        });

        // Records that existed before the approval workflow were already public.
        DB::table('publications')->update(['approval_status' => 'approved']);
    }

    public function down(): void
    {
        Schema::table('publications', function (Blueprint $table) {
            $table->dropIndex(['approval_status']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'volume', 'issue', 'pages', 'quartile', 'impact_factor', 'citations',
                'document_path', 'document_name', 'approval_status', 'approval_remarks',
                'reviewed_by', 'reviewed_at', 'created_by',
            ]);
        });
    }
};
