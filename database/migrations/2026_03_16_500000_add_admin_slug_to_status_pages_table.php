<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SLUG_LENGTH = 8;

    public function up(): void
    {
        Schema::table('status_pages', function (Blueprint $table): void {
            $table->string('admin_slug', 24)->nullable()->after('slug');
        });

        $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
        $used = [];
        foreach (DB::table('status_pages')->orderBy('id')->get(['id']) as $row) {
            do {
                $slug = '';
                for ($i = 0; $i < self::SLUG_LENGTH; $i++) {
                    $slug .= $chars[random_int(0, strlen($chars) - 1)];
                }
            } while (isset($used[$slug]));
            $used[$slug] = true;
            DB::table('status_pages')->where('id', $row->id)->update(['admin_slug' => $slug]);
        }

        Schema::table('status_pages', function (Blueprint $table): void {
            $table->string('admin_slug', 24)->nullable(false)->change();
            $table->unique('admin_slug');
        });
    }

    public function down(): void
    {
        Schema::table('status_pages', function (Blueprint $table): void {
            $table->dropUnique(['admin_slug']);
            $table->dropColumn('admin_slug');
        });
    }
};
