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
        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->string('incident_id')->unique();
            $table->string('client_name');
            $table->string('issue_title');
            $table->text('issue_description');
            $table->string('reported_by');
            $table->string('reporter_position');
            $table->enum('department', [
                'Information Technology', 
                'Technical Engineer', 
                'Specialist', 
                'Logistics'
            ])->nullable();
            $table->enum('assisted_through', [
                'Viber', 
                'Messenger', 
                'WhatsApp', 
                'Onsite', 
                'AnyDesk'
            ])->nullable();
            $table->enum('status', [
                'pending', 
                'ongoing', 
                'resolved', 
                'critical'
            ])->default('pending');
            $table->string('resolved_by')->nullable();
            $table->timestamp('reported_at');
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->json('attachments')->nullable(); // Store file paths as JSON array
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('issues');
    }
};
