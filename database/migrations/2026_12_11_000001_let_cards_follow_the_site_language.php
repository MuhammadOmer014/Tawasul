<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A card's language now decides what visitors see first, so "not chosen"
     * has to be told apart from "English".
     *
     * Until now the column did nothing and every card was stored as English
     * by default, so those become "not chosen": they keep following the site
     * default rather than all switching to English at once.
     */
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('locale', 5)->nullable()->default(null)->change();
        });

        DB::table('profiles')->where('locale', 'en')->update(['locale' => null]);
    }

    public function down(): void
    {
        DB::table('profiles')->whereNull('locale')->update(['locale' => 'en']);

        Schema::table('profiles', function (Blueprint $table) {
            $table->string('locale', 5)->default('en')->nullable(false)->change();
        });
    }
};
