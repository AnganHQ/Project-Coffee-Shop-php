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
                    $email = trim($_POST["email"] ?? "");
                    $password = $_POST["password"] ?? "";
                    require_once "DatabaseConnect.php";
                    $sql = "SELECT user_id, user_name, user_email, user_password, user_role
                            FROM userlist
                            WHERE user_email = ?";
                    $stmt = mysqli_stmt_init($conn);

                    if(!mysqli_stmt_prepare($stmt, $sql)){
                        die("Could not prepare the login query: " . mysqli_error($conn));
                    }

                    mysqli_stmt_bind_param($stmt, "s", $email);
                    if(!mysqli_stmt_execute($stmt)){
                        die("Could not check the login details: " . mysqli_stmt_error($stmt));
                    }

                    $query = mysqli_stmt_get_result($stmt);
                    $user = $query ? mysqli_fetch_assoc($query) : null;
                    mysqli_stmt_close($stmt);

                    if($user){
                        $verify = password_verify($password ,$user["user_password"]);
                        if($verify){
                            session_regenerate_id(true);
                            $_SESSION["user"] = "yes";
                            $_SESSION["user_id"] = (int) $user["user_id"];
                            $_SESSION["role"] = $user["user_role"];
                            $_SESSION["fullname"] = $user["user_name"];

                            if($_SESSION["role"] == "admin"){
                                header("Location: Adminindex.php");
                                die();
                            } else{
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