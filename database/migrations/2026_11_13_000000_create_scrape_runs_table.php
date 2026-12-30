<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scrape_sources', function (Blueprint $table) {
            // ISO weekday (1 = Senin … 7 = Minggu) for weekly schedules; null keeps "every N weeks from now".
            $table->unsignedTinyInteger('schedule_day')->nullable()->after('schedule_time');
        });

        // One row per scraper run, so admins can see when and why a source failed.
        Schema::create('scrape_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scrape_source_id')->constrained()->cascadeOnDelete();
            $table->string('trigger', 20); // jadwal | manual
            $table->string('status', 20); // berjalan | berhasil | kosong | gagal
            $table->unsignedInteger('item_count')->default(0);
            $table->unsignedInteger('new_count')->default(0);
            $table->string('error_type', 20)->nullable(); // koneksi | http | ai | lainnya
            $table->text('error')->nullable();
            $table->timestamp('started_at')->index();
            $table->timestamp('finished_at')->nullable();
            $table->index(['scrape_source_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scrape_runs');
        Schema::table('scrape_sources', function (Blueprint $table) {
            $table->dropColumn('schedule_day');
        });
    }
};
