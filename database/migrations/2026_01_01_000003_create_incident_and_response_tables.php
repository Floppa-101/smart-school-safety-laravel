<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->increments('incident_id');
            $table->string('incident_code')->unique();
            $table->string('incident_type');
            $table->string('severity')->default('urgent');
            $table->unsignedInteger('building_id');
            $table->unsignedInteger('floor_id');
            $table->unsignedInteger('room_id')->nullable();
            $table->string('specific_location')->nullable();
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->unsignedInteger('announced_by');
            $table->dateTime('announced_at')->useCurrent();
            $table->dateTime('resolved_at')->nullable();
            $table->integer('report_count')->default(1);
            $table->foreign('building_id')->references('building_id')->on('buildings');
            $table->foreign('floor_id')->references('floor_id')->on('floors');
            $table->foreign('room_id')->references('room_id')->on('rooms');
            $table->foreign('announced_by')->references('user_id')->on('users');
            $table->index('status', 'idx_incidents_status');
        });

        Schema::create('incident_locations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('incident_id');
            $table->unsignedInteger('room_id');
            $table->float('map_x')->default(0);
            $table->float('map_y')->default(0);
            $table->string('zone_status')->default('danger');
            $table->foreign('incident_id')->references('incident_id')->on('incidents')->onDelete('cascade');
            $table->foreign('room_id')->references('room_id')->on('rooms')->onDelete('cascade');
        });

        Schema::create('user_responses', function (Blueprint $table) {
            $table->increments('response_id');
            $table->unsignedInteger('incident_id');
            $table->unsignedInteger('user_id');
            $table->string('status');
            $table->integer('needs_help')->default(0);
            $table->text('help_details')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent();
            $table->foreign('incident_id')->references('incident_id')->on('incidents')->onDelete('cascade');
            $table->foreign('user_id')->references('user_id')->on('users')->onDelete('cascade');
            $table->unique(['incident_id', 'user_id']);
            $table->index('incident_id', 'idx_user_responses_incident');
        });

        Schema::create('user_locations', function (Blueprint $table) {
            $table->increments('location_id');
            $table->unsignedInteger('response_id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('incident_id');
            $table->unsignedInteger('building_id')->nullable();
            $table->unsignedInteger('floor_id')->nullable();
            $table->unsignedInteger('room_id')->nullable();
            $table->text('location_note')->nullable();
            $table->float('latitude')->nullable();
            $table->float('longitude')->nullable();
            $table->dateTime('updated_at')->useCurrent();
            $table->foreign('response_id')->references('response_id')->on('user_responses')->onDelete('cascade');
            $table->foreign('user_id')->references('user_id')->on('users')->onDelete('cascade');
            $table->foreign('incident_id')->references('incident_id')->on('incidents')->onDelete('cascade');
            $table->foreign('building_id')->references('building_id')->on('buildings');
            $table->foreign('floor_id')->references('floor_id')->on('floors');
            $table->foreign('room_id')->references('room_id')->on('rooms');
            $table->index('incident_id', 'idx_user_locations_incident');
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->increments('notification_id');
            $table->unsignedInteger('incident_id')->nullable();
            $table->unsignedInteger('user_id');
            $table->string('title');
            $table->text('message');
            $table->string('channel')->default('web');
            $table->string('status')->default('sent');
            $table->dateTime('sent_at')->useCurrent();
            $table->dateTime('read_at')->nullable();
            $table->foreign('incident_id')->references('incident_id')->on('incidents')->onDelete('set null');
            $table->foreign('user_id')->references('user_id')->on('users')->onDelete('cascade');
            $table->index('user_id', 'idx_notifications_user');
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->increments('log_id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('action');
            $table->text('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->foreign('user_id')->references('user_id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('user_locations');
        Schema::dropIfExists('user_responses');
        Schema::dropIfExists('incident_locations');
        Schema::dropIfExists('incidents');
    }
};
