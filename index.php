<?php require 'includes/header.php'; ?>

<div class="window-shell mb-3">
    <div class="window-bar">
        <span>USC Contact Tracing System</span>
        <div class="window-controls">
            <span></span><span></span><span></span>
        </div>
    </div>

    <div class="window-content">
        <div class="hero-panel mb-3">
            <div class="eyebrow">&#9679; USC Department of Computer Engineering</div>
            <h2 class="page-title">Contact Tracing<br>System</h2>
            <p class="lead" style="max-width: 52ch; margin-bottom: 2rem; font-size: 1rem;">
                Welcome. All students, faculty, staff, and guests must log their entry
                and exit from the CpE office. Please select an option below to continue.
            </p>

            <div class="grid-3" style="max-width: 860px;">
                <a href="register.php" class="card win-card-link">
                    <div class="panel-titlebar win-mini-title">
                        <span>Register</span>
                        <div class="window-controls"><span></span></div>
                    </div>
                    <div style="font-size: 1.75rem;">📋</div>
                    <strong class="win-card-title">Register</strong>
                    <p class="muted" style="font-size: 0.9rem;">
                        First time here? Fill out your information and sign in to the office.
                    </p>
                    <span class="badge badge-warning" style="align-self: flex-start; margin-top: auto;">First-time visitor</span>
                </a>

                <a href="verify.php" class="card win-card-link">
                    <div class="panel-titlebar win-mini-title">
                        <span>Sign In</span>
                        <div class="window-controls"><span></span></div>
                    </div>
                    <div style="font-size: 1.75rem;">🪪</div>
                    <strong class="win-card-title">Sign In</strong>
                    <p class="muted" style="font-size: 0.9rem;">
                        Returning visitor? Use your ID number to retrieve your info and sign in.
                    </p>
                    <span class="badge badge-success" style="align-self: flex-start; margin-top: auto;">Returning visitor</span>
                </a>

                <a href="signout.php" class="card win-card-link">
                    <div class="panel-titlebar win-mini-title">
                        <span>Sign Out</span>
                        <div class="window-controls"><span></span></div>
                    </div>
                    <div style="font-size: 1.75rem;">🚪</div>
                    <strong class="win-card-title">Sign Out</strong>
                    <p class="muted" style="font-size: 0.9rem;">
                        Leaving the office? Sign out to complete your visit log entry.
                    </p>
                    <span class="badge badge-danger" style="align-self: flex-start; margin-top: auto;">Leaving the office</span>
                </a>
            </div>
        </div>

        <div class="card win-status-panel">
            <div class="panel-titlebar win-mini-title" style="margin-bottom: 14px;">
                <span>System Information</span>
                <div class="window-controls"><span></span></div>
            </div>

            <div style="display:flex; align-items:center; gap:1.5rem; flex-wrap:wrap;">
                <div>
                    <p class="win-label">Current Date &amp; Time</p>
                    <p class="win-value" id="live-clock">—</p>
                </div>
                <div class="win-divider"></div>
                <div>
                    <p class="win-label">Office</p>
                    <p class="win-value-small">Dept. of Computer Engineering</p>
                </div>
                <div class="win-divider"></div>
                <div>
                    <p class="win-label">Institution</p>
                    <p class="win-value-small">University of San Carlos</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function updateClock() {
    const now = new Date();
    const options = {
        weekday:'long',
        year:'numeric',
        month:'long',
        day:'numeric',
        hour:'2-digit',
        minute:'2-digit',
        second:'2-digit'
    };
    document.getElementById('live-clock').textContent = now.toLocaleString('en-PH', options);
}
updateClock();
setInterval(updateClock, 1000);
</script>

<?php require 'includes/footer.php'; ?>