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
                    $fullname = trim($_POST["fullname"] ?? "");
                    $email = trim($_POST["email"] ?? "");
                    $password = $_POST["password"] ?? "";
                    $confopassword = $_POST["confirm-password"] ?? "";
                    $role = "buyer";
                    $errors = [];

                    if($fullname === "" || $email === "" || $password === "" || $confopassword === ""){
                        $errors[] = "Please complete all fields.";
                    }

                    if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
                        $errors[] = "Enter a valid email address.";
                    }

                    if($password !== $confopassword){
                        $errors[] = "Passwords do not match.";
                    }

                    if(strlen($password) < 8){
                        $errors[] = "Password must be at least 8 characters long.";
                    }

                    require_once "DatabaseConnect.php";
                    $check_stmt = mysqli_stmt_init($conn);
                    if(!mysqli_stmt_prepare($check_stmt, "SELECT user_id FROM userlist WHERE user_email = ?")){
                        die("Could not prepare account check: " . mysqli_error($conn));
                    }
                    mysqli_stmt_bind_param($check_stmt, "s", $email);
                    if(!mysqli_stmt_execute($check_stmt)){
                        die("Could not check the account: " . mysqli_stmt_error($check_stmt));
                    }
                    $check_result = mysqli_stmt_get_result($check_stmt);
                    if(mysqli_num_rows($check_result) > 0){
                        $errors[] = "An account with this email already exists.";
                    }
                    mysqli_stmt_close($check_stmt);

                    if(count($errors) > 0){
                        foreach($errors as $error){
                            echo "<div class='alerting'>" . htmlspecialchars($error, ENT_QUOTES, "UTF-8") . "</div>";
                        }
                    }else{
                        $sql = "INSERT INTO userlist(user_name, user_email, user_password, user_role) VALUES(?, ?, ?, ?)";
                        $passhash = password_hash($password, PASSWORD_DEFAULT);
                        $insert_stmt = mysqli_stmt_init($conn);

                        if(!mysqli_stmt_prepare($insert_stmt, $sql)){
                            die("Could not prepare account creation: " . mysqli_error($conn));
                        }
                        mysqli_stmt_bind_param($insert_stmt, "ssss", $fullname, $email, $passhash, $role);
                        if(!mysqli_stmt_execute($insert_stmt)){
                            die("Could not create the account: " . mysqli_stmt_error($insert_stmt));
                        }
                        mysqli_stmt_close($insert_stmt);
                        echo "<div class='alerting'>You registered successfully. <a href='Login.php'>Log in</a></div>";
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
                <p class="account-note">Creating a customer account</p>
                <input type="submit" class="signup-btn" value="Sign up" name="submit">
                <div class="form-footer">
                    <p>Already have an account? <a href="Login.php">Log In</a></p>
                </div>
            </form>
        </div>
    </main>
</body>
</html>