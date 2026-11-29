<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hunian_payments') || Schema::hasColumn('hunian_payments', 'discount')) {
            return;
        }

        Schema::table('hunian_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('discount')->default(0)->after('amount');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('hunian_payments', 'discount')) {
            Schema::table('hunian_payments', function (Blueprint $table) {
                $table->dropColumn('discount');
            });
        }
    }
};
