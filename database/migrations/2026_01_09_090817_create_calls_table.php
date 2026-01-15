<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calls', function (Blueprint $table) {
            $table->id();

            // Foreign keys
            $table->foreignId('appointment_id')
                ->constrained()
                ->onDelete('cascade');

            $table->foreignId('caller_id')
                ->constrained('users')
                ->onDelete('cascade');

            $table->foreignId('receiver_id')
                ->constrained('users')
                ->onDelete('cascade');

            // Call details
            $table->enum('call_type', ['audio', 'video']);
            $table->string('channel_name', 255);
            $table->enum('status', ['ringing', 'accepted', 'rejected', 'ended'])
                ->default('ringing');

            // Timestamps for call tracking
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();

            // Laravel timestamps (created_at, updated_at)
            $table->timestamps();

            // Index for faster queries
            $table->index(['appointment_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calls');
    }
};
