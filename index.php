<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Selection</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        body {
            background-color: #f8f9fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            font-family: 'Times New Roman', Times, serif; /* Consistent font */
        }
        .login-selection-container {
            background-color: #ffffff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 450px;
            text-align: center;
        }
        .btn-custom-green {
            background-color: rgb(155, 194, 84);
            border-color: rgb(155, 194, 84);
            color: white;
            font-size: 1.2em;
            padding: 12px 25px;
            border-radius: 8px;
            transition: background-color 0.3s ease;
        }
        .btn-custom-green:hover {
            background-color: rgb(130, 170, 70);
            border-color: rgb(130, 170, 70);
            color: white;
        }
        h1 {
            color: rgb(155, 194, 84);
            margin-bottom: 30px;
            font-size: 2.5em;
        }
        .d-grid button {
            margin-bottom: 20px; /* Spacing between buttons */
        }
    </style>
</head>
<body>
    <div class="login-selection-container">
        <h1>Welcome to AutoMate</h1>
        <div class="d-grid gap-3">
            <button class="btn btn-custom-green" type="button" onclick="window.location.href='Login.php'">
                Student Login
            </button>
            <button class="btn btn-custom-green" type="button" onclick="window.location.href='D_Login.php'">
                Admin Login
            </button>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
