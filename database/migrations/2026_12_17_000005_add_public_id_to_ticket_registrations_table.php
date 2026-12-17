<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_registrations', function (Blueprint $table) {
            $table->uuid('public_id')->nullable()->after('id');
        });

        DB::table('ticket_registrations')
            ->whereNull('public_id')
            ->orderBy('id')
            ->each(function (object $row): void {
                DB::table('ticket_registrations')
                    ->where('id', $row->id)
                    ->update(['public_id' => (string) Str::uuid()]);
            });

        Schema::table('ticket_registrations', function (Blueprint $table) {
            $table->uuid('public_id')->nullable(false)->unique()->change();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_registrations', function (Blueprint $table) {
            $table->dropUnique(['public_id']);
            $table->dropColumn('public_id');
        });
    }
};
