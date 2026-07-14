<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>

    <!-- INLINE CSS (pa ui.css, pa Forbidden) -->
    <style>
        body.ui-bg{
            min-height:100vh;
            background-image: var(--bg-image);
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            margin:0;
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
            position: relative;
        }
        body.ui-bg::before{
            content:"";
            position: fixed;
            inset:0;
            background: linear-gradient(120deg, rgba(0,0,0,.55), rgba(0,0,0,.25));
            pointer-events:none;
        }
        .ui-wrap{
            position: relative;
            z-index: 1;
            min-height: 100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            padding: 48px 16px;
        }
        .glass{
            width: min(460px, 92vw);
            background: rgba(255,255,255,.14);
            border: 1px solid rgba(255,255,255,.22);
            border-radius: 16px;
            box-shadow: 0 12px 40px rgba(0,0,0,.25);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 22px;
            color: #f8fafc;
        }
        .title{
            margin:0 0 10px;
            font-size: 28px;
        }
        .subtitle{
            margin:0 0 18px;
            opacity:.9;
        }
        .center{ text-align:center; }
        .form-row{
            display:flex;
            flex-direction:column;
            gap:8px;
            margin-top: 12px;
        }
        label{
            font-size: 13px;
            opacity:.95;
        }
        input{
            width:100%;
            padding: 10px 12px;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,.28);
            background: rgba(255,255,255,.9);
            outline:none;
            color:#0b1220;
        }
        .help{
            font-size:12px;
            opacity:.85;
            margin-top:4px;
        }
        .btn{
            width:100%;
            margin-top: 14px;
            padding: 10px 12px;
            border-radius: 12px;
            border:none;
            background:#2563eb;
            color:white;
            cursor:pointer;
        }
        .btn:hover{ background:#1d4ed8; }
        .mtop{ margin-top: 14px; }
        .link{
            color: rgba(255,255,255,.92);
            text-decoration:none;
        }
        .link:hover{ text-decoration: underline; }
    </style>
</head>

<body class="ui-bg" style="--bg-image:url('assets/img/auth-bg.jpg');">

<div class="ui-wrap">
    <div class="glass">
        <h2 class="title center">Register</h2>
        <p class="subtitle center">Krijo llogari të re</p>

        <!-- LOGJIKA NUK ËSHTË PREKUR -->
        <form method="POST" action="register_process.php">
            <div class="form-row">
                <label>First Name</label>
                <input type="text" name="first_name" placeholder="First Name" required>
            </div>

            <div class="form-row">
                <label>Last Name</label>
                <input type="text" name="last_name" placeholder="Last Name" required>
            </div>

            <div class="form-row">
                <label>Email</label>
                <input type="email" name="email" placeholder="Email" required>
            </div>

            <div class="form-row">
                <label>Password</label>
                <input type="password" name="password" placeholder="Password" required>
                <div class="help">Minimum 6 karaktere</div>
            </div>

            <div class="form-row">
                <label>Confirm Password</label>
                <input type="password" name="password_confirm" placeholder="Confirm Password" required>
            </div>

            <button type="submit" name="register" class="btn">Register</button>
        </form>

        <div class="center mtop">
            <a class="link" href="login.php">Already have an account? Login</a>
        </div>
    </div>
</div>

</body>
</html>
