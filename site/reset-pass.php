<?php
require 'wp-load.php'; 

$user = get_user_by('email', 'tusharsinghal@gmail.com');
if ($user) {
    wp_set_password('123456', $user->ID);
    echo "Password reset to 123456 for user ID: " . $user->ID . "\n";
} else {
    echo "User not found with email: tusharsinghal@gmail.com\n";
}
