<?php
    $hostname = "localhost";
    $dbuser = "root";
    $dbpass = "";
    $dbname = "coffee shop";

    $conn = mysqli_connect("$hostname", "$dbuser", "$dbpass", "$dbname");

    if(!$conn){
        die("Something went wrong!". mysqli_connect_error());
    }
?>