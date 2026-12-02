<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buildings', function (Blueprint $table) {
            $table->increments('building_id');
            $table->string('building_name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
        });

        Schema::create('floors', function (Blueprint $table) {
            $table->increments('floor_id');
            $table->unsignedInteger('building_id');
            $table->integer('floor_number');
            $table->string('floor_name');
            $table->foreign('building_id')->references('building_id')->on('buildings')->onDelete('cascade');
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->increments('room_id');
            $table->unsignedInteger('floor_id');
            $table->string('room_code');
            $table->string('room_name');
            $table->string('room_type')->default('classroom');
            $table->float('map_position_x')->default(0);
            $table->float('map_position_y')->default(0);
            $table->float('width')->default(100);
            $table->float('height')->default(60);
            $table->integer('is_exit')->default(0);
            $table->integer('is_assembly_point')->default(0);
            $table->foreign('floor_id')->references('floor_id')->on('floors')->onDelete('cascade');
            $table->index('floor_id', 'idx_rooms_floor');
        });

        Schema::create('sensors', function (Blueprint $table) {
            $table->increments('sensor_id');
            $table->unsignedInteger('room_id')->unique();
            $table->string('device_id');
            $table->string('device_status')->default('online');
            $table->dateTime('last_seen_at')->useCurrent();
            $table->text('fault_note')->nullable();
            $table->dateTime('offline_notified_at')->nullable();
            $table->dateTime('updated_at')->useCurrent();
            $table->foreign('room_id')->references('room_id')->on('rooms')->onDelete('cascade');
            $table->index('device_status', 'idx_sensors_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensors');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('floors');
        Schema::dropIfExists('buildings');
    }
};
