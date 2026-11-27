<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAiDocumentsTable extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ai_documents', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('source_table')->index();
            $table->unsignedBigInteger('source_id')->index();
            $table->string('title')->nullable();
            $table->text('content');
            $table->json('embedding')->nullable();
            $table->string('access')->default('all');
            $table->timestamps();
            $table->unique(['source_table', 'source_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_documents');
    }
}
