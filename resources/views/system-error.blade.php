<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>System Notice</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f8;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .card {
            max-width: 1200px;
            background: #fff;
            border-left: 8px solid #e63d2a;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
        }


        .notice-header {
            max-width: 200px;
            background: #fff;
            border-left: 8px solid #e63d2a;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
            margin: 0 auto;
            line-height: 1;
        }

        .notice-text {
            max-width: 1000px;
            background: #f9f9f9;
            border-left: 5px solid #e63d2a;
            border-radius: 5px;
            padding: 15px 20px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            margin: 15px auto;
            line-height: 1;
            font-size: 16px;
            color: #555;
        }

        .logo-card {
            display: inline-block;
            background: #fff;
            border-left: 8px solid #e63d2a;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
            transition: transform 0.3s ease;
        }

        .logo {
            margin-bottom: 20px;
        }

        .logo-card img {
            width: 130px;
        }

        h1 {
            color: #e63d2a;
            margin-bottom: 20px;
            font-size: 28px;
        }

        p {
            color: #555;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        a.contact {
            display: inline-block;
            margin-top: 10px;
            text-decoration: none;
            color: #fff;
            background-color: #e63d2a;
            padding: 10px 20px;
            border-radius: 5px;
            font-weight: bold;
        }

        a.contact:hover {
            background-color: #b92515;
        }

        .button-row {
            display: flex;
            justify-content: space-between;
            max-width: 1000px;
            margin: 20px auto 0 auto;
        }
    </style>

    <script>
        document.addEventListener('contextmenu', function(e) {
            e.preventDefault();
        });

        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && (e.key === 'u' || e.key === 'U')) {
                e.preventDefault();
            }
            if (e.ctrlKey && e.shiftKey && e.key === 'I') {
                e.preventDefault();
            }
            if (e.key === 'F12') {
                e.preventDefault();
            }
        });
    </script>


</head>

<body>
    <div class="card">

        <div class="logo-card">
            <img src="{{ asset('admin_assets/img/Error.png') }}" alt="Logo">
        </div>


        <h1 class="notice-header">System Notice</h1>


        <p class="notice-text">We apologize for any inconvenience caused. Your system is currently experiencing a temporary technical issue that is restricting full access.</p>

        <p class="notice-text">To resolve this matter promptly, please contact your administrator or our support team.</p>

        <p class="notice-text">For assistance, you may reach out to our support team via Email or WhatsApp.</p>

        <p class="notice-text">Thank you for your understanding and patience.</p>

        <div class="button-row">
            <a href="https://mail.google.com/mail/?view=cm&fs=1&to=net3ilyas@gmail.com" target="_blank" class="contact">
                Contact via Email
            </a>

            <a href="https://wa.me/923490971912?text=Hello%20Ilyas,%20I%20need%20assistance%20with%20the%20system." target="_blank" class="contact">
                Contact via WhatsApp
            </a>
        </div>

    </div>
</body>

</html>