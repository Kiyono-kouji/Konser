<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_registrations', function (Blueprint $table) {
            $table->string('user_id', 36)->nullable()->index();
            $table->string('status', 20)->default('pending')->index();
            $table->string('reviewed_by', 255)->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_registrations', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropIndex(['status']);
            $table->dropColumn(['user_id', 'status', 'reviewed_by', 'reviewed_at']);
        });
    }
};
