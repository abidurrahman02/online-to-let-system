<?php
require_once __DIR__ . '/includes/bootstrap.php';

logout();
session_start();
flash('success', 'You have been signed out.');
redirect('index.php');
