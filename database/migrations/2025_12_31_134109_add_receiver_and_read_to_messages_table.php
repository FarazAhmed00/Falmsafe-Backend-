<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::table('messages', function (Blueprint $table) {
        if (!Schema::hasColumn('messages', 'receiver_id')) {
            $table->foreignId('receiver_id')->constrained('users')->onDelete('cascade');
        }
        if (!Schema::hasColumn('messages', 'is_read')) {
            $table->boolean('is_read')->default(false);
        }
    });
}

public function down(): void
{
    Schema::table('messages', function (Blueprint $table) {
        if (Schema::hasColumn('messages', 'receiver_id')) {
            $table->dropConstrainedForeignId('receiver_id');
        }
        if (Schema::hasColumn('messages', 'is_read')) {
            $table->dropColumn('is_read');
        }
    });
}

};
