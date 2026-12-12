<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('categories')
                ->restrictOnDelete();
            $table->string('root_name')
                ->nullable()
                ->virtualAs('CASE WHEN parent_id IS NULL THEN name ELSE NULL END');
            $table->unique(['parent_id', 'name']);
            $table->unique('root_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['root_name']);
            $table->dropUnique(['parent_id', 'name']);
            $table->dropForeign(['parent_id']);
            $table->dropColumn('root_name');
            $table->dropColumn('parent_id');
            $table->unique('name');
        });
    }
};
