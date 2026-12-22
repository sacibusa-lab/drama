<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            if (!Schema::hasColumn('categories', 'image')) {
                $table->string('image')->nullable()->after('icon');
            }
            if (!Schema::hasColumn('categories', 'parent_id')) {
                $table->unsignedBigInteger('parent_id')->nullable()->after('sort_order');
            }
            if (!Schema::hasColumn('categories', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE categories
                MODIFY description TEXT NULL AFTER slug,
                MODIFY icon VARCHAR(255) NOT NULL DEFAULT 'clapperboard' AFTER description,
                MODIFY is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER image,
                MODIFY sort_order INT NOT NULL DEFAULT 0 AFTER is_active,
                MODIFY deleted_at TIMESTAMP NULL AFTER parent_id");
        }
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['image', 'parent_id']);
        });
    }
};
