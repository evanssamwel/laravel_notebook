<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAppearanceToNoteBooksTable extends Migration
{
    public function up()
    {
        Schema::table('note_books', function (Blueprint $table) {
            $table->string('paper_color')->default('linen');
            $table->string('font_family')->default('serif');
        });
    }

    public function down()
    {
        Schema::table('note_books', function (Blueprint $table) {
            $table->dropColumn(['paper_color', 'font_family']);
        });
    }
}
