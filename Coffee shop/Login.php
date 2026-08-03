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
    <title>Log in</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=Poppins:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="Styles/Login.css">
</head>
<body>
    <main class="login-container">
        <div class="login-info">
            <h1>Light shot cafe</h1>
            <p>Your daily dose of perfection. Log in to start your day right.</p>
        </div>
        <div class="login-form-container">
            <form action="login.php" class="login-form" id="loginForm" novalidate method="POST">
                <?php
                if(isset($_POST["login"])){
                    $email = $_POST["email"];
                    $password = $_POST["password"];
                    require_once "DatabaseConnect.php";
                    $sql = "SELECT * FROM userlist WHERE user_email = '$email'";
                    $query = mysqli_query($conn, $sql);
                    $user = mysqli_fetch_array($query, MYSQLI_ASSOC);

                    if($user){
                        $verify = password_verify($password ,$user["user_password"]);
                        session_start();
                        if($verify){
                            $_SESSION["user"] = "yes";
                            $_SESSION["role"] = $user["user_role"];
                            $_SESSION["fullname"] = $user["user_name"];

                            if($_SESSION["role"] == "admin"){
                                header("Location: Adminindex.php");
                                die();
                            }
                            else{
                                header("Location: Buyerindex.php");
                                die();
                            }
                        }
                        else{
                            echo "<div class='alerting'>Incorrect E-mail or Password</div>";
                        }
                    }
                    else{
                        echo "<div class='alerting'>Incorrect E-mail or Password</div>";
                    }
                }
                ?>
                <h2>Welcome Back</h2>
                <p>Sign in to continue</p>
                <div class="form-group">
                    <input type="email" id="email" name="email" required placeholder=" ">
                    <label for="email">Email Address</label>
                </div>
                <div class="form-group">
                    <input type="password" id="password" name="password" required placeholder=" ">
                    <label for="password">Password</label>
                </div>
                <input type="submit" class="login-btn" value="Log in" name="login"></input>
                <div class="form-footer">
                    <a href="#">Forgot Password?</a>
                    <p>Don't have an account? <a href="Signup.php">Sign Up</a></p>
                </div>
            </form>
        </div>
    </main>
</body>
</html>