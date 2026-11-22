<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paid voting contests (e.g. awards, pageants, "Mr & Miss UCC"): anyone can buy
 * votes for a nominee on the website or by USSD. Amounts are kept in pesewas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contests', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('banner_path')->nullable();
            $table->unsignedInteger('vote_price'); // pesewas per vote
            $table->unsignedInteger('max_votes_per_payment')->default(1000);
            $table->string('status')->default('draft'); // draft, live, closed
            $table->boolean('featured')->default(true);
            $table->boolean('show_tally')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('contest_nominees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contest_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category')->nullable();
            $table->string('code', 12)->unique(); // typed on USSD
            $table->string('photo_path')->nullable();
            $table->text('bio')->nullable();
            $table->unsignedBigInteger('votes')->default(0);
            $table->timestamps();
        });

        Schema::create('contest_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contest_nominee_id')->constrained()->cascadeOnDelete();
            $table->string('reference')->unique();
            $table->string('channel'); // web, ussd
            $table->unsignedInteger('votes');
            $table->unsignedInteger('amount'); // pesewas
            $table->string('currency', 3)->default('GHS');
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('network', 20)->nullable();
            $table->string('status')->default('pending'); // pending, paid, failed
            $table->string('gateway_message')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['contest_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contest_payments');
        Schema::dropIfExists('contest_nominees');
        Schema::dropIfExists('contests');
    }
};
