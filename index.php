<?php
require_once 'config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin_dashboard.php');
    } else {
        header('Location: citizen_dashboard.php');
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GoSafeLink - Disaster Relief System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #fef3c7;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            max-width: 500px;
            width: 100%;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            color: #1f2937;
        }

        .header h1 {
            font-size: 42px;
            font-weight: bold;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
            color: #dc2626;
        }

        .header p {
            font-size: 16px;
            color: #6b7280;
        }

        .card {
            background: white;
            border-radius: 25px;
            padding: 35px;
            margin-bottom: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            display: block;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(0,0,0,0.25);
        }

        .card-signup {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: white;
        }

        .card-login {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: white;
        }

        .card-content {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .icon-container {
            width: 70px;
            height: 70px;
            background: rgba(255,255,255,0.2);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            flex-shrink: 0;
        }

        .card-text h2 {
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .card-text p {
            font-size: 14px;
            opacity: 0.9;
        }

        .footer {
            text-align: center;
            color: #6b7280;
            margin-top: 30px;
            font-size: 14px;
        }

        @media (max-width: 600px) {
            .header h1 {
                font-size: 32px;
            }
            
            .card {
                padding: 25px;
            }

            .icon-container {
                width: 60px;
                height: 60px;
                font-size: 30px;
            }

            .card-text h2 {
                font-size: 18px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-shield-alt"></i> GoSafeLink</h1>
            <p>Your safety, our priority</p>
        </div>

        <a href="signup.php" class="card card-signup">
            <div class="card-content">
                <div class="icon-container">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="card-text">
                    <h2>Sign Up</h2>
                    <p>Create a new GoSafeLink account</p>
                </div>
            </div>
        </a>

        <a href="login.php" class="card card-login">
            <div class="card-content">
                <div class="icon-container">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
                <div class="card-text">
                    <h2>Already have an account?</h2>
                    <p>Login to continue</p>
                </div>
            </div>
        </a>

        <div class="footer">
            <p>&copy; <?php echo date('Y'); ?> GoSafeLink. Disaster Relief Resource Allocation System.</p>
        </div>
    </div>
</body>
</html>