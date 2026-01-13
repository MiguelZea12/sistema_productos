<?php
session_start();
require_once __DIR__ . '/config/auth.php';

cerrarSesion();

header('Location: login.php?mensaje=logout');
exit;
