<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddChaptersTableAndColumn extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Add chapter_id column to courses table
        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedBigInteger('chapter_id')->nullable()->after('subject_id');
            $table->foreign('chapter_id')->references('id')->on('chapters')->onDelete('set null');
        });

        // Create chapters table
        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('course_id');
            $table->string('title');
            $table->text('description')->nullable();
            $table->integer('order')->default(0);
            $table->timestamps();
            
            $table->foreign('course_id')
                  ->references('id')
                  ->on('courses')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Drop foreign key first to avoid errors
        Schema::table('courses', function (Blueprint $table) {
            $table->dropForeign(['chapter_id']);
            $table->dropColumn('chapter_id');
        });

        // Drop chapters table
        Schema::dropIfExists('chapters');
    }
}
