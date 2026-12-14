<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The profile no longer uses an employee code, name or email.
 * Drops those columns from the NEW table DartaChalaniUserProfile only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('DartaChalaniUserProfile', function (Blueprint $table) {
            $table->dropColumn(['EmpPersonalCode', 'full_name', 'email']);
        });
    }

    public function down(): void
    {
        Schema::table('DartaChalaniUserProfile', function (Blueprint $table) {
            $table->string('EmpPersonalCode', 50)->nullable();
            $table->string('full_name', 150)->nullable();
            $table->string('email', 150)->nullable();
        });
    }
};
