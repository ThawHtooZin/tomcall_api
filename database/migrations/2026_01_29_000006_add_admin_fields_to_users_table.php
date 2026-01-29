<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('api_token');
            $table->boolean('is_disabled')->default(false)->after('is_admin');

            $table->index(['is_admin', 'is_disabled']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['is_admin', 'is_disabled']);
            $table->dropColumn(['is_admin', 'is_disabled']);
        });
    }
};

