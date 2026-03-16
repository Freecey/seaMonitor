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
        Schema::table('monitors', function (Blueprint $table): void {
            $table->string('slug', 24)->nullable()->after('name');
        });

        $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
        $used = [];
        foreach (DB::table('monitors')->orderBy('id')->get(['id']) as $row) {
            do {
                $slug = '';
                for ($i = 0; $i < self::SLUG_LENGTH; $i++) {
                    $slug .= $chars[random_int(0, strlen($chars) - 1)];
                }
            } while (isset($used[$slug]));
            $used[$slug] = true;
            DB::table('monitors')->where('id', $row->id)->update(['slug' => $slug]);
        }

        Schema::table('monitors', function (Blueprint $table): void {
            $table->string('slug', 24)->nullable(false)->change();
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
