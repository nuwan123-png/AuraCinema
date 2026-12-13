<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Redirecting to Payment Gateway...</title>
</head>
<body style="background:#0b0e17; color:#fff; font-family:sans-serif; display:flex; align-items:center; justify-content:center; height:100vh;">
    <p>Payment Gateway එකට යොමු වෙමින් පවතී...</p>
    <form id="gatewayForm" method="POST" action="{{ $checkoutUrl }}">
        @foreach($payload as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
    </form>
    <script>document.getElementById('gatewayForm').submit();</script>
</body>
</html>