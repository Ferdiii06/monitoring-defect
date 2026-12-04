<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('defect_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('defect_id')->constrained('defects')->cascadeOnDelete();
            $table->string('path');
            $table->string('thumb_path');
            $table->string('original_name')->nullable();
            $table->string('mime_type');
            $table->unsignedInteger('size_bytes');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('defect_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('defect_photos');
    }
};
