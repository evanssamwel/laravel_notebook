<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            if (! Schema::hasColumn('notes', 'is_pinned')) {
                $table->boolean('is_pinned')->default(false)->after('tags');
            }
            if (! Schema::hasColumn('notes', 'photos')) {
                $table->text('photos')->nullable()->after('is_pinned');
            }
        });

        Schema::table('note_books', function (Blueprint $table) {
            if (! Schema::hasColumn('note_books', 'passcode_hash')) {
                $table->string('passcode_hash')->nullable()->after('font_family');
            }
        });

        if (! Schema::hasTable('note_revisions')) {
            Schema::create('note_revisions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('note_id');
                $table->string('title');
                $table->text('content')->nullable();
                $table->date('entry_date')->nullable();
                $table->string('mood', 32)->nullable();
                $table->text('tags')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('note_id')->references('id')->on('notes')->onDelete('cascade');
                $table->index(['note_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('note_revisions');

        Schema::table('notes', function (Blueprint $table) {
            $columns = array_filter(
                ['is_pinned', 'photos'],
                fn (string $column) => Schema::hasColumn('notes', $column)
            );
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('note_books', function (Blueprint $table) {
            if (Schema::hasColumn('note_books', 'passcode_hash')) {
                $table->dropColumn('passcode_hash');
            }
        });
    }
};
