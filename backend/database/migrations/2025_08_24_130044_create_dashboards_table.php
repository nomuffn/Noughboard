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
        Schema::create('dashboards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->string('icon')->nullable();
            $table->boolean('encrypt')->default(false);
            $table->boolean('initialEncrypt')->default(false);
            $table->boolean('useTree')->default(false);
            $table->json('tree')->nullable();
            $table->json('selectedTreeNode')->nullable();
            $table->json('treeExpandedKeys')->nullable();
            $table->boolean('verticalCompact')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dashboards');
    }
};
