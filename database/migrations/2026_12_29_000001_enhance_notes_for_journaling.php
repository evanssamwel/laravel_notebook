<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            if (! Schema::hasColumn('notes', 'entry_date')) {
                $table->date('entry_date')->nullable()->after('content');
            }
            if (! Schema::hasColumn('notes', 'mood')) {
                $table->string('mood', 32)->nullable()->after('entry_date');
            }
            if (! Schema::hasColumn('notes', 'tags')) {
                $table->text('tags')->nullable()->after('mood');
            }
            if (! Schema::hasColumn('notes', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        DB::table('notes')
            ->whereNull('entry_date')
            ->whereNotNull('created_at')
            ->update([
                'entry_date' => DB::raw('substr(created_at, 1, 10)'),
            ]);

        Schema::table('note_books', function (Blueprint $table) {
            if (! Schema::hasColumn('note_books', 'deleted_at')) {
                $table->softDeletes();
            }
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $columns = array_filter(
                ['entry_date', 'mood', 'tags', 'deleted_at'],
                fn (string $column) => Schema::hasColumn('notes', $column)
            );
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('note_books', function (Blueprint $table) {
            if (Schema::hasColumn('note_books', 'deleted_at')) {
                $table->dropColumn('deleted_at');
            }
        });
    }
};
