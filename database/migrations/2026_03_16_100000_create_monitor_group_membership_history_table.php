<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitor_group_membership_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monitor_group_id')->nullable()->constrained('monitor_groups')->nullOnDelete();
            $table->string('group_name')->nullable(); // conservé si le groupe est supprimé
            $table->dateTime('joined_at');
            $table->dateTime('left_at')->nullable(); // null = encore dans le groupe à ce moment

            $table->index(['monitor_group_id', 'left_at']);
            $table->index(['monitor_id', 'joined_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitor_group_membership_history');
    }
};
