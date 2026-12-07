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
        Schema::create('ticketings', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('tenant_id')->unsigned()->index();
            $table->bigInteger('previous_id')->nullable()->unsigned()->index();
            $table->bigInteger('asset_type_id')->nullable()->unsigned()->index();
            $table->bigInteger('asset_id')->nullable()->unsigned()->index();
            $table->bigInteger('division_id')->nullable()->unsigned()->index();
            $table->bigInteger('location_id')->nullable()->unsigned()->index();
            $table->bigInteger('warehouse_id')->nullable()->unsigned()->index();
            $table->bigInteger('floor_id')->nullable()->unsigned()->index();
            $table->bigInteger('room_id')->nullable()->unsigned()->index();
            $table->bigInteger('receive_order_id')->nullable()->unsigned()->index();
            $table->bigInteger('customer_id')->nullable()->unsigned()->index();
            $table->bigInteger('employee_id')->nullable()->unsigned()->index();
            $table->bigInteger('vendor_id')->nullable()->unsigned()->index();
            $table->enum('created_from', ['customer', 'employee', 'vendor'])->default('customer');
            $table->enum('created_to', ['customer', 'employee', 'vendor'])->default('employee');
            $table->enum('allotment', ['location', 'floor', 'room', 'asset', 'receive_order'])->default('location');
            $table->enum('status', ['open', 'on progress', 'resolved', 'closed', 'pending', 'rejected'])->default('open');
            $table->boolean('is_reopen')->default(false);
            $table->string('code');
            $table->string('division_name')->nullable();
            $table->string('source')->nullable();
            $table->string('subject'); // Could be use as title
            $table->text('desc');
            $table->string('picture_1')->nullable();
            $table->string('picture_2')->nullable();
            $table->string('picture_3')->nullable();
            $table->string('timezone')->default('UTC');
            $table->double('rating')->nullable();
            $table->string('feedback')->nullable();
            $table->boolean('is_finish')->default(false);
            $table->integer('total_reopen')->default(0);
            $table->string('rejected_reason')->nullable();
            $table->timestamps();
            $table->dateTime('response_at')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->integer('response_time_in_sec')->nullable();
            $table->integer('resolution_time_in_sec')->nullable();
            $table->softDeletes();
            $table->unique(['tenant_id', 'code']);
            $table->foreign('previous_id')->references('id')->on('ticketings');
        });

        Schema::create('problem_ticketing', function (Blueprint $table) {
            $table->bigInteger('problem_id')->unsigned()->index();
            $table->bigInteger('ticketing_id')->unsigned()->index();
            $table->timestamps();
            $table->primary(['problem_id', 'ticketing_id']);
            $table->foreign('problem_id')->references('id')->on('problems');
            $table->foreign('ticketing_id')->references('id')->on('ticketings');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('problem_ticketing');
        Schema::dropIfExists('ticketings');
    }
};
