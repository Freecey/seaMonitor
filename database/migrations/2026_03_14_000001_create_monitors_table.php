<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 32)->default('http'); // http, keyword, ping, port...
            $table->string('target', 2048); // URL or host
            $table->unsignedSmallInteger('interval_minutes')->default(5);
            $table->timestamp('next_check_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->string('status', 16)->default('unknown'); // up, down, unknown
            $table->unsignedSmallInteger('timeout_seconds')->default(15)->nullable();
            $table->unsignedSmallInteger('expected_status_code')->default(200)->nullable();
            $table->string('expected_keyword')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'next_check_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitors');
    }
};
