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
        Schema::create('service_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained()->onDelete('cascade');
            
            $table->json('service_type')->nullable(); // array of service types
            $table->string('other_service_type')->nullable();
            $table->text('identification_verification')->nullable();
            $table->text('root_cause_findings')->nullable();
            $table->text('action_taken')->nullable();
            $table->string('equipment_status')->nullable();
            $table->text('recommendations')->nullable();
            $table->json('parts_replaced')->nullable(); // array of parts
            $table->string('approved_by')->nullable();
            $table->text('medtech_signature')->nullable();
            $table->string('service_engineer')->nullable();
             
            $table->timestamp('service_date')->nullable();
            $table->json('service_images')->nullable(); 
             $table->json('before_images')->nullable();
            $table->json('after_images')->nullable();
          $table->json('calibration_images')->nullable();
            $table->foreignId('completed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('completion_notes')->nullable();

            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_records');
    }
};
