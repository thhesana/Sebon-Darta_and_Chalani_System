<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NEW tables for the user Profile feature. Does NOT alter any existing table.
 *
 * DartaChalaniUserProfile — one row per login (DartaChalaniUsers.user_id, no foreign key so the
 *   existing table's behaviour is unchanged). EmpPersonalCode is optional: once set, the profile
 *   page takes the name and email from Employee_Information.
 * DartaChalaniLoginAudit  — one row per login attempt (for "Last 12 Login Activity").
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('DartaChalaniUserProfile')) {
            Schema::create('DartaChalaniUserProfile', function (Blueprint $table) {
                $table->increments('profile_id');
                $table->integer('user_id')->unique();              // DartaChalaniUsers.user_id
                $table->string('EmpPersonalCode', 50)->nullable(); // to be linked later
                $table->string('full_name', 150)->nullable();
                $table->string('email', 150)->nullable();
                $table->dateTime('password_changed_at')->nullable();
                $table->dateTime('last_login')->nullable();
                $table->integer('failed_login_attempts')->default(0);
                $table->dateTime('last_failed_login')->nullable();
                $table->dateTime('created_at')->useCurrent();
                $table->dateTime('updated_at')->nullable();
            });
        }

        if (! Schema::hasTable('DartaChalaniLoginAudit')) {
            Schema::create('DartaChalaniLoginAudit', function (Blueprint $table) {
                $table->bigIncrements('log_id');
                $table->integer('user_id')->nullable();            // null when the username was not found
                $table->string('username', 50)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->string('login_status', 30);                // SUCCESS, FAILED, PASSWORD_CHANGE_REQUIRED
                $table->string('additional_info', 255)->nullable();
                $table->dateTime('attempt_time')->useCurrent();

                $table->index(['user_id', 'attempt_time']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('DartaChalaniLoginAudit');
        Schema::dropIfExists('DartaChalaniUserProfile');
    }
};
