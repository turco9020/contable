<?php
session_start();
// La primera vez en la sesión la clave no existe: se toma como modo claro
$_SESSION['dark'] = (($_SESSION['dark'] ?? '') === 'dark') ? '' : 'dark';
