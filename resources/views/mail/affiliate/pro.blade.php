<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome PRO Member</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f9f9f9;
        }
        .email-container {
            max-width: 600px;
            margin: 30px auto;
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        .email-header {
            background: linear-gradient(90deg, #4caf50, #2e7d32);
            color: #ffffff;
            text-align: center;
            padding: 30px 20px;
        }
        .email-header h1 {
            font-size: 28px;
            margin: 0;
            letter-spacing: 1px;
        }
        .email-body {
            padding: 20px;
            text-align: center;
        }
        .email-body h2 {
            font-size: 22px;
            color: #333;
            margin-bottom: 10px;
        }
        .email-body p {
            font-size: 16px;
            color: #555;
            margin: 10px 0;
            line-height: 1.6;
        }
        .feature-list {
            text-align: left;
            margin: 20px auto;
            padding: 0 30px;
        }
        .feature-list ul {
            list-style-type: none;
            padding: 0;
            margin: 0;
        }
        .feature-list ul li {
            font-size: 16px;
            color: #555;
            margin: 10px 0;
            line-height: 1.5;
            display: flex;
            align-items: center;
        }
        .feature-list ul li::before {
            content: '✔️';
            color: #4caf50;
            margin-right: 10px;
        }
        .cta-button {
            display: inline-block;
            margin-top: 20px;
            padding: 12px 30px;
            background: #4caf50;
            color: #ffffff;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            font-size: 16px;
        }
        .cta-button:hover {
            background: #2e7d32;
        }
        .email-footer {
            text-align: center;
            background: #f4f4f4;
            padding: 15px;
            font-size: 14px;
            color: #777;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <!-- Header Section -->
        <div class="email-header">
            <h1>Welcome to PRO Membership!</h1>
        </div>

        <!-- Body Section -->
        <div class="email-body">
            <h2>Hi {{$name}} ,Congratulations on becoming a PRO!</h2>
            <p>Your journey to success starts now. As a PRO member, you gain access to exclusive features that unlock your earning potential and take your benefits to the next level.</p>
            
            <div class="feature-list">
                <h3>Here's what you can do as a PRO Member:</h3>
                <ul>
                    <li>Generate Affiliate Links and track your referrals.</li>
                    <li>Earn Purchase Refer Income for every successful referral.</li>
                    <li>Enjoy Cashback Offers from our system.</li>
                    <li>And many more exciting benefits exclusive to PRO members!</li>
                </ul>
            </div>

            <a href="{{env('FRONT_URL')}}/profile" target="_blank" class="cta-button">Go to My PRO Dashboard</a>
        </div>

        <!-- Footer Section -->
        <div class="email-footer">
            <p>Thank you for joining the PRO family. We look forward to your success!</p>
            <p>© 2025 AleefMart. All rights reserved.</p>
        </div>
    </div>
</body>
</html>