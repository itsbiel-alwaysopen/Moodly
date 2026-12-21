<?php

Schema::create('users', function (Blueprint $table) {
    $table->id();
    $table->string('fullname', 100);
    $table->string('alias', 100)->nullable();
    $table->string('email', 100)->unique();
    $table->string('password');
    $table->string('role', 50)->default('Mahasiswa');
    $table->string('phone', 50)->default('+62 812-3456-7890');
    $table->string('birthdate', 50)->default('14/05/2003');
    $table->string('institution', 150)->default('Psikologi Klinis S1 • Universitas Indonesia');
    $table->string('emergency_contact', 255)->default('Ibu Maya (+62 811-9876-5432) • Hubungan: Orang Tua');
    $table->text('bio')->nullable();
    $table->rememberToken();
    $table->timestamps();
});
