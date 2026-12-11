<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ib39_cdr_processings', function (Blueprint $table): void {
            $table->unsignedBigInteger('draft_editor_generation')->default(0);
        });

        foreach (['ib39_cdr_final_documents', 'ib39_cdr_photo_versions'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->string('storage_disk', 64)->nullable();
            });
        }

        Schema::create('ib39_cdr_document_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cdr_processing_id')->constrained('ib39_cdr_processings', indexName: 'cdr_revision_processing_fk')->restrictOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('source', 20);
            $table->string('state', 10);
            $table->string('storage_disk', 64);
            $table->string('storage_path');
            $table->string('original_filename');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64);
            $table->foreignId('saved_by')->nullable()->constrained('users', indexName: 'cdr_revision_actor_fk')->nullOnDelete();
            $table->foreignId('final_document_id')->nullable()->constrained('ib39_cdr_final_documents', indexName: 'cdr_revision_final_fk')->restrictOnDelete();
            $table->foreignId('photo_version_id')->nullable()->constrained('ib39_cdr_photo_versions', indexName: 'cdr_revision_photo_fk')->restrictOnDelete();
            $table->char('callback_fingerprint', 64)->nullable();
            $table->timestamp('created_at');
            $table->unique(['cdr_processing_id', 'version_number'], 'cdr_revision_number_unique');
            $table->unique(['cdr_processing_id', 'callback_fingerprint'], 'cdr_revision_callback_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ib39_cdr_document_revisions');
        Schema::table('ib39_cdr_processings', function (Blueprint $table): void {
            $table->dropColumn('draft_editor_generation');
        });
        foreach (['ib39_cdr_final_documents', 'ib39_cdr_photo_versions'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn('storage_disk');
            });
        }
    }
};
