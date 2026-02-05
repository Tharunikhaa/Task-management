<?php
/**
 * Database Connection
 * 
 * This file handles the connection to the MySQL database for the Task Management System.
 * It creates a reusable connection that can be included in other PHP files.
 * 
 * Usage: include('db_connect.php');
 */

// Database configuration
$dbHost = "localhost";     // Database host (usually localhost)
$dbUser = "root";          // Database username (default is root)
$dbPass = "";              // Database password (default is empty)
$dbName = "task_management"; // Database name
?>