<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            // Pehle check karo sender_id hai ya nahi
            if (!Schema::hasColumn('messages', 'sender_id')) {
                $table->foreignId('sender_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('users')
                    ->onDelete('cascade');
            }
        });

        DB::statement('UPDATE messages SET sender_id = user_id WHERE sender_id IS NULL');
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            if (Schema::hasColumn('messages', 'sender_id')) {
                $table->dropForeign(['sender_id']);
                $table->dropColumn('sender_id');
            }
        });
    }
};
