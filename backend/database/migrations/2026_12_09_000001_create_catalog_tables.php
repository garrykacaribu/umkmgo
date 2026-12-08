<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('tagline');
            $table->unsignedInteger('price');
            $table->unsignedSmallInteger('est_days');
            $table->unsignedTinyInteger('revisions')->default(2);
            $table->unsignedInteger('renewal_price')->default(0);
            $table->string('domain_ext', 20)->default('.com');
            $table->string('pages_label')->nullable();
            $table->string('products_label')->nullable();
            $table->unsignedTinyInteger('emails')->default(0);
            $table->boolean('has_shop')->default(false);
            $table->boolean('has_training')->default(false);
            $table->json('features');
            $table->boolean('is_visible')->default(true);
            $table->boolean('is_recommended')->default(false);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('addons', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description');
            $table->unsignedInteger('price');
            $table->string('unit', 20)->default('sekali'); // sekali | bulan
            $table->string('icon', 30)->default('box');
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('addons');
        Schema::dropIfExists('packages');
    }
};
