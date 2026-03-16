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
            $table->boolean('notify_on_down')->default(true)->after('expected_keyword');
            $table->boolean('notify_on_recovery')->default(true)->after('notify_on_down');
        });
    }

    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropColumn(['notify_on_down', 'notify_on_recovery']);
        });
    }
};
