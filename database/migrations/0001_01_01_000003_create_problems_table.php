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
        Schema::create('problems', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('tenant_id')->unsigned()->index();
            $table->bigInteger('parent_id')->nullable()->unsigned()->index();
            $table->bigInteger('division_id')->nullable()->unsigned()->index();
            $table->string('division_name')->nullable();
            $table->string('code');
            $table->string('name');
            $table->string('desc', 500)->nullable();
            $table->string('picture_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['tenant_id', 'code']);
            $table->foreign('parent_id')->references('id')->on('problems');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('problems');
    }
};
