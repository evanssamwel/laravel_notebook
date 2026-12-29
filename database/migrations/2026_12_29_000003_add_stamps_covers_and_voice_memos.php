<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            if (! Schema::hasColumn('notes', 'location')) {
                $table->string('location', 120)->nullable()->after('entry_date');
            }
            if (! Schema::hasColumn('notes', 'weather')) {
                $table->string('weather', 80)->nullable()->after('location');
            }
            if (! Schema::hasColumn('notes', 'voice_memos')) {
                $table->text('voice_memos')->nullable()->after('photos');
            }
        });

        Schema::table('note_books', function (Blueprint $table) {
            if (! Schema::hasColumn('note_books', 'cover_color')) {
                $table->string('cover_color', 32)->default('walnut')->after('font_family');
            }
            if (! Schema::hasColumn('note_books', 'cover_texture')) {
                $table->string('cover_texture', 24)->default('linen')->after('cover_color');
            }
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $columns = array_filter(
                ['location', 'weather', 'voice_memos'],
                fn (string $column) => Schema::hasColumn('notes', $column)
            );
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('note_books', function (Blueprint $table) {
            $columns = array_filter(
                ['cover_color', 'cover_texture'],
                fn (string $column) => Schema::hasColumn('note_books', $column)
            );
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
