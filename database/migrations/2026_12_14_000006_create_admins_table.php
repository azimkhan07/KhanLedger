<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admins')) {
            Schema::create('admins', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('avatar')->nullable();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->boolean('is_super_admin')->default(true);
                $table->string('status')->default('active');
                $table->json('preferences')->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('users')) {
            $admins = DB::table('users')
                ->where('is_super_admin', true)
                ->orWhere('role', 'super_admin')
                ->get();

            foreach ($admins as $admin) {
                $exists = DB::table('admins')->where('email', $admin->email)->exists();
                if (! $exists) {
                    DB::table('admins')->insert([
                        'id' => $admin->id,
                        'name' => $admin->name,
                        'email' => $admin->email,
                        'avatar' => $admin->avatar ?? null,
                        'email_verified_at' => $admin->email_verified_at,
                        'password' => $admin->password,
                        'is_super_admin' => true,
                        'status' => $admin->status ?? 'active',
                        'preferences' => is_string($admin->preferences ?? null) ? $admin->preferences : json_encode($admin->preferences ?? []),
                        'remember_token' => $admin->remember_token,
                        'created_at' => $admin->created_at,
                        'updated_at' => $admin->updated_at,
                    ]);
                }
            }

            DB::table('users')
                ->where('is_super_admin', true)
                ->orWhere('role', 'super_admin')
                ->delete();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('admins') && Schema::hasTable('users')) {
            $admins = DB::table('admins')->get();
            foreach ($admins as $admin) {
                $exists = DB::table('users')->where('email', $admin->email)->exists();
                if (! $exists) {
                    DB::table('users')->insert([
                        'name' => $admin->name,
                        'email' => $admin->email,
                        'avatar' => $admin->avatar ?? null,
                        'email_verified_at' => $admin->email_verified_at,
                        'password' => $admin->password,
                        'role' => 'super_admin',
                        'is_super_admin' => true,
                        'status' => $admin->status ?? 'active',
                        'preferences' => is_string($admin->preferences ?? null) ? $admin->preferences : json_encode($admin->preferences ?? []),
                        'remember_token' => $admin->remember_token,
                        'created_at' => $admin->created_at,
                        'updated_at' => $admin->updated_at,
                    ]);
                }
            }
        }

        Schema::dropIfExists('admins');
    }
};
