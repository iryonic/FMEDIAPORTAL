<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'permission_overrides')) {
                $table->json('permission_overrides')->nullable()->after('notification_preferences');
            }
            if (! Schema::hasColumn('users', 'nav_permissions')) {
                $table->json('nav_permissions')->nullable()->after('permission_overrides');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'nav_permissions')) {
                $table->dropColumn('nav_permissions');
            }
            if (Schema::hasColumn('users', 'permission_overrides')) {
                $table->dropColumn('permission_overrides');
            }
        });
    }
};
