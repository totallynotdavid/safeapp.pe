<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Sign-in looks an account up by this name alone.
        Schema::table('usuario', static function (Blueprint $table) {
            $table->unique('usuario');
        });
    }

    public function down(): void
    {
        Schema::table('usuario', static function (Blueprint $table) {
            $table->dropUnique(['usuario']);
        });
    }
};
