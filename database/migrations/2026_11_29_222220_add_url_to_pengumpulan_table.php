<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengumpulan', function (Blueprint $table) {
            $table->string('file_path')->nullable()->change();
            $table->string('file_name')->nullable()->change();
            $table->text('url')->nullable();
        });
    }

    public function down(): void
    {
        $adaPengumpulanTautan = DB::table('pengumpulan')
            ->whereNotNull('url')
            ->orWhereNull('file_path')
            ->orWhereNull('file_name')
            ->exists();

        if ($adaPengumpulanTautan) {
            throw new RuntimeException(
                'Migration tidak bisa dibatalkan selama masih ada pengumpulan dengan tautan atau tanpa file.'
            );
        }

        Schema::table('pengumpulan', function (Blueprint $table) {
            $table->string('file_path')->nullable(false)->change();
            $table->string('file_name')->nullable(false)->change();
            $table->dropColumn('url');
        });
    }
};
