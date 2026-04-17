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
        Schema::create('machines', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('model');
            $table->string('serial_number')->unique();
            $table->text('description')->nullable();
            $table->date('installation_date');
            $table->enum('status', ['Operational', 'Maintenance', 'Standby', 'Not Operational'])->default('Operational');
            $table->string('client_location'); 
            $table->string('region');
            $table->string('city');
            $table->date('last_service_date');
            $table->date('next_service_date')->nullable();
            $table->integer('service_interval_days')->default(90);
            $table->string('image_path')->nullable();
            $table->softDeletes();
            $table->timestamps();
            
            // Add indexes for better performance
            $table->index('status');
            $table->index('client_location');
            $table->index('region');
            $table->index('next_service_date');
            $table->index(['status', 'next_service_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('machines');
    }
};