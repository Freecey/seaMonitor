<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitor_group_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitor_group_id')->constrained('monitor_groups')->cascadeOnDelete();
            $table->string('status', 16); // up, degraded, down
            $table->unsignedSmallInteger('up_count')->default(0);
            $table->unsignedSmallInteger('down_count')->default(0);
            $table->unsignedSmallInteger('unknown_count')->default(0);
            $table->timestamp('recorded_at');

            $table->index(['monitor_group_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitor_group_snapshots');
    }
};
