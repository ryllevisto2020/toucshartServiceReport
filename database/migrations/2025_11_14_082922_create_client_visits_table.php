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
       Schema::create('client_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_assignment_id')->constrained('shift_assignments')->onDelete('cascade');
            $table->foreignId('client_id')->constrained('clients')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->date('visit_date');
            $table->time('scheduled_start_time')->nullable();
            $table->time('scheduled_end_time')->nullable();
            $table->timestamp('actual_start_time')->nullable();
            $table->timestamp('actual_end_time')->nullable();
            $table->text('agenda')->nullable(); // Checklist items as text (one per line)
            $table->json('checklist_items')->nullable(); // Completed checklist with timestamps
            $table->enum('status', ['pending', 'in_progress', 'completed', 'missed', 'cancelled'])->default('pending');
            $table->text('completion_notes')->nullable();
            $table->integer('display_order')->default(0);
            $table->timestamps();

            $table->index(['shift_assignment_id', 'status']);
            $table->index(['client_id', 'visit_date']);
            $table->index(['user_id', 'visit_date']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('client_visits');
    }
};
