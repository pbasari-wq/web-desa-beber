<?php
require dirname(__DIR__) . '/includes/init.php';
keluar();
session_start();
flash('info', 'Anda sudah keluar.');
alihkan('admin/login.php');
