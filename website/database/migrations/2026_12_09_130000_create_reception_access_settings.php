<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('reception_access_settings', function(Blueprint $t){$t->unsignedTinyInteger('id')->primary();$t->string('password_hash',255);$t->timestamps();});
  DB::table('reception_access_settings')->insert(['id'=>1,'password_hash'=>Hash::make('141414'),'created_at'=>now(),'updated_at'=>now()]);
 }
 public function down(): void { Schema::dropIfExists('reception_access_settings'); }
};