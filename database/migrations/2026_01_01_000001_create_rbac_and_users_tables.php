<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->integer('role_id')->primary();
            $table->string('role_name')->unique();
            $table->text('description')->nullable();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->integer('permission_id')->primary();
            $table->string('permission_name')->unique();
            $table->text('description')->nullable();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->integer('role_id');
            $table->integer('permission_id');
            $table->primary(['role_id', 'permission_id']);
            $table->foreign('role_id')->references('role_id')->on('roles')->onDelete('cascade');
            $table->foreign('permission_id')->references('permission_id')->on('permissions')->onDelete('cascade');
        });

        Schema::create('users', function (Blueprint $table) {
            $table->increments('user_id');
            $table->string('username')->unique();
            $table->string('password_hash');
            $table->string('full_name');
            $table->integer('role_id');
            $table->string('class_dept')->nullable();
            $table->string('phone')->nullable();
            $table->string('line_id')->nullable();
            $table->string('status')->default('active');
            $table->dateTime('created_at')->useCurrent();
            $table->foreign('role_id')->references('role_id')->on('roles');
            $table->index('username', 'idx_users_username');
            $table->index('role_id', 'idx_users_role');
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
