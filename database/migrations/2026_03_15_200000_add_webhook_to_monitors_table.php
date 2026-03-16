<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->string('webhook_url', 2048)->nullable()->after('notify_on_recovery');
            $table->string('webhook_type', 32)->default('generic')->after('webhook_url'); // generic, slack, discord
        });
    }

    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropColumn(['webhook_url', 'webhook_type']);
        });
    }
};
