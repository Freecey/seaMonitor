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
            $table->unsignedTinyInteger('retries')->default(0)->after('interval_minutes');
            $table->unsignedSmallInteger('retry_interval_seconds')->default(60)->after('retries');
            $table->unsignedTinyInteger('consecutive_failures')->default(0)->after('retry_interval_seconds');
            $table->boolean('notify_cert_expiry')->default(false)->after('webhook_type');
            $table->unsignedSmallInteger('cert_expiry_days')->default(14)->after('notify_cert_expiry');
            $table->boolean('ignore_ssl_errors')->default(false)->after('cert_expiry_days');
        });
    }

    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropColumn([
                'retries',
                'retry_interval_seconds',
                'consecutive_failures',
                'notify_cert_expiry',
                'cert_expiry_days',
                'ignore_ssl_errors',
            ]);
        });
    }
};
