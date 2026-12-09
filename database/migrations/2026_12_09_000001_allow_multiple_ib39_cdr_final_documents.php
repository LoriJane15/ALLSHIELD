<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ib39_cdr_final_documents', function (Blueprint $table): void {
            $table->dropUnique('ib39_cdr_final_document_processing_unique');
            $table->index('cdr_processing_id', 'ib39_cdr_final_document_processing_index');
        });
    }

    public function down(): void
    {
        Schema::table('ib39_cdr_final_documents', function (Blueprint $table): void {
            $table->dropIndex('ib39_cdr_final_document_processing_index');
            $table->unique('cdr_processing_id', 'ib39_cdr_final_document_processing_unique');
        });
    }
};
