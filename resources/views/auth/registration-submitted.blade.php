
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Application Submitted | Barangay Disaster Evacuation</title>

    <link rel="stylesheet"
          href="{{ asset('css/register-barangay-admin.css') }}">
</head>

<body>

<main class="confirmation-page">

    <section class="confirmation-card"
             aria-labelledby="confirmation-heading">

        <div class="confirmation-icon" aria-hidden="true">
            ✓
        </div>

        <p class="confirmation-label">
            APPLICATION RECEIVED
        </p>

        <h1 id="confirmation-heading">
            Your application has been submitted successfully!
        </h1>

        <p class="confirmation-description" role="status">
            Your Barangay Administrator application has been
            received and is awaiting Super Admin verification.
        </p>

        <div class="confirmation-steps">

            <div class="confirmation-step completed">
                <span class="step-number">1</span>
                <div>
                    <strong>Application submitted</strong>
                    <p>Your registration information and documents were received.</p>
                </div>
            </div>

            <div class="confirmation-step">
                <span class="step-number">2</span>
                <div>
                    <strong>Super Admin verification</strong>
                    <p>Your official documents will be reviewed.</p>
                </div>
            </div>

            <div class="confirmation-step">
                <span class="step-number">3</span>
                <div>
                    <strong>Account approval</strong>
                    <p>You may log in after your application is approved.</p>
                </div>
            </div>

        </div>

        <div class="confirmation-notice">

            <strong>Please remember</strong>

            <p>
                Your account is not yet activated. You cannot
                access the Barangay Admin dashboard while your
                application is pending.
            </p>

        </div>

        <a href="{{ route('login') }}" class="confirmation-button">
            Return to Login
        </a>

        <p class="confirmation-footer">
            Barangay Disaster Evacuation<br>
            Household Registration &amp; Monitoring
        </p>

    </section>

</main>

</body>
</html>
