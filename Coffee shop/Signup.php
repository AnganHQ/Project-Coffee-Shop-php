<?php
session_start();
if(isset($_SESSION["user"])){
    if($_SESSION["role"] == "admin"){
        header("Location: Adminindex.php");
    }else{
        header("Location: Buyerindex.php");
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign up</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Poppins:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="Styles/Signup.css">
</head>
<body>
    <main class="signup-container">
        <div class="signup-info">
            <h1>Join The Cafe</h1>
            <p>Create an account to enjoy exclusive offers, faster checkouts, and a community of coffee lovers.</p>
        </div>
        <div class="signup-form-container">
            <form class="signup-form" id="signupForm" novalidate method="POST">

                <?php
                if(isset($_POST["submit"])){
                    
                    $fullname = $_POST["fullname"];
                    $email = $_POST["email"];
                    $password = $_POST["password"];
                    $confopassword = $_POST["confirm-password"];
                    $role = $_POST["role"];
                    $errors = array();

                    $passhash = password_hash($password, PASSWORD_DEFAULT);

                    if(empty($fullname) || empty($email) || empty($password) || empty($confopassword) || empty($role)){
                        array_push($errors, "All forms are required to fill up");
                    }

                    if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
                        array_push($errors,"Enter a valid E-mail");
                    }

                    if($password !== $confopassword){
                        array_push($errors, "Password didn't match");
                    }

                    if(strlen($password) < 8){
                        array_push($errors, "Password must be at least 8 characters long");
                    }

                    require_once "DatabaseConnect.php";
                    $sql = "SELECT * FROM userlist WHERE user_email = '$email'";
                    $result = mysqli_query($conn, $sql);
                    $rowcount = mysqli_num_rows($result);

                    if($rowcount > 0){
                        array_push($errors, "User already exists");
                    }

                    if(count($errors) > 0){
                        foreach($errors as $error){
                            echo"<div class = 'alerting'>".$error."</div>";
                        }
                    }else{
                        $sql = "INSERT INTO userlist(user_name, user_email, user_password, user_role) VALUES(?, ?, ?, ?)";

                        $state = mysqli_stmt_init($conn);
                        $preparestmt = mysqli_stmt_prepare($state, $sql);

                        if($preparestmt){
                            mysqli_stmt_bind_param($state, "ssss", $fullname, $email, $passhash, $role);
                            mysqli_stmt_execute($state);

                            echo"<div class = 'alerting'>You registered successfully</div>";
                        }else{
                            die("Something went wrong!");
                        }
                    }
                }
                ?>
                <h2>Create Your Account</h2>
                <div class="form-group">
                    <input type="text" id="fullname" name="fullname" placeholder=" ">
                    <label for="fullname">Full Name</label>
                </div>
                <div class="form-group">
                    <input type="email" id="email" name="email" required placeholder=" ">
                    <label for="email">Email Address</label>
                </div>
                <div class="form-group">
                    <input type="password" id="password" name="password" required placeholder=" ">
                    <label for="password">Password</label>
                </div>
                <div class="form-group">
                    <input type="password" id="confirm-password" name="confirm-password" required placeholder=" ">
                    <label for="confirm-password">Confirm Password</label>
                    <span class="error-message" id="password-error">Passwords do not match.</span>
                </div>
                <label for="role">Choose your role</label>
                <select name="role" id="role">
                    <option value="buyer">Buyer</option>
                    <option value="admin">Admin</option>
                </select>
                <input type="submit" class="signup-btn" value="Sign up" name="submit">
                <div class="form-footer">
                    <p>Already have an account? <a href="Login.php">Log In</a></p>
                </div>
            </form>
        </div>
    </main>
</body>
</html>