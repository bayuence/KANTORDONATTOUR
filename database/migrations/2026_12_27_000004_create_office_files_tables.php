<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('office_folders')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->index();
            $table->string('division', 64)->index();
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('office_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')->constrained('office_folders')->cascadeOnDelete();
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('storage_path');
            $table->string('mime_type', 120)->nullable();
            $table->string('extension', 20)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamps();
        });

        Schema::create('office_file_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('file_id')->nullable()->constrained('office_files')->nullOnDelete();
            $table->string('file_name');
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('admin_name');
            $table->string('action', 32)->index(); // upload, download, preview, delete, create_folder
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_file_logs');
        Schema::dropIfExists('office_files');
        Schema::dropIfExists('office_folders');
    }
};
