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
        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('dashboard_id')->constrained()->onDelete('cascade');
            $table->string('i');
            $table->integer('x');
            $table->integer('y');
            $table->integer('w');
            $table->integer('h');
            $table->string('type');
            $table->string('treeNode')->nullable();
            $table->longText('inputValues')->nullable();
            $table->boolean('transparent')->default(false);
            $table->boolean('hideResizeHandle')->default(false);
            $table->boolean('showScroll')->default(false);
            $table->boolean('noPadding')->default(false);
            $table->boolean('blur')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blocks');
    }
};
