<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE mt_titles MODIFY COLUMN source ENUM('manual', 'tmdb', 'archive_org') NOT NULL DEFAULT 'manual'");

        Schema::table('mt_titles', function (Blueprint $table) {
            if (!Schema::hasColumn('mt_titles', 'archive_identifier')) {
                $table->string('archive_identifier')->nullable()->unique()->after('tmdb_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mt_titles', function (Blueprint $table) {
            if (Schema::hasColumn('mt_titles', 'archive_identifier')) {
                $table->dropColumn('archive_identifier');
            }
        });
    }
};
