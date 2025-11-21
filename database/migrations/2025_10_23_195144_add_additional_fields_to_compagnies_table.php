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
        Schema::table('compagnies', function (Blueprint $table) {
            $table->text('description')->nullable()->after('nom');
            $table->string('email')->nullable()->after('description');
            $table->string('telephone')->nullable()->after('email');
            $table->string('ville')->nullable()->after('adresse');
            $table->string('pays')->nullable()->after('ville');
            $table->string('site_web')->nullable()->after('pays');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('compagnies', function (Blueprint $table) {
            $table->dropColumn(['description', 'email', 'telephone', 'ville', 'pays', 'site_web']);
        });
    }
};
