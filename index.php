<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AI FaceAttend</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            overflow-x: hidden;
            overflow-y: auto;
            background: #020617;
        }

        /* VIDEO BACKGROUND */
        .hero {
            position: relative;
            width: 100%;
            height: 100vh;
            overflow: hidden;
            background: linear-gradient(135deg, #020617, #071b3d, #001b35);
        }

        .hero-video {
            position: absolute;
            top: 50;
            left: 56;
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
            transform: translate(-50%, -50%);
            z-index: 0;
            display: block;
            mix-blend-mode: screen;
        }

        /* DARK OVERLAY */
        .overlay {
            position: absolute;
            inset: 0;
            z-index:1;
            background: rgba(2, 6, 23, 0.15);            
        }

        /* CONTENT */
        .content {
            position: relative;
            z-index: 2;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: white;
            padding: 20px;
        }

        .badge {
            padding: 10px 22px;
            border-radius: 50px;
            background: rgba(0, 150, 255, 0.15);
            border: 1px solid rgba(0, 180, 255, 0.5);
            backdrop-filter: blur(10px);
            color: #6ddcff;
            font-size: 13px;
            letter-spacing: 2px;
            margin-bottom: 20px;
            animation: fadeDown 1s ease;
        }

        .content h1 {
            font-size: clamp(55px, 9vw, 110px);
            font-weight: 800;
            letter-spacing: -3px;
            margin-bottom: 10px;

            background: linear-gradient(
                90deg,
                #ffffff,
                #53c8ff,
                #ffffff
            );

            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;

            animation: fadeUp 1.2s ease;
        }

        .content h2 {
            font-size: clamp(20px, 3vw, 32px);
            font-weight: 400;
            color: #dbeafe;
            margin-bottom: 15px;
            animation: fadeUp 1.4s ease;
        }

        .content p {
            color: #b9c7dd;
            font-size: 17px;
            margin-bottom: 35px;
            animation: fadeUp 1.6s ease;
        }

        /* BUTTONS */
        .buttons {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            justify-content: center;
            animation: fadeUp 1.8s ease;
        }

        .btn {
            min-width: 190px;
            padding: 16px 28px;
            border-radius: 14px;
            text-decoration: none;
            color: white;
            font-size: 16px;
            font-weight: bold;
            transition: 0.3s;
            backdrop-filter: blur(15px);
        }

        .admin {
            background: rgba(0, 140, 255, 0.75);
            border: 1px solid #48baff;
            box-shadow: 0 0 25px rgba(0, 150, 255, 0.3);
        }

        .employee {
            background: rgba(255, 255, 255, 0.10);
            border: 1px solid rgba(255,255,255,0.4);
        }

        .btn:hover {
            transform: translateY(-6px) scale(1.04);
            box-shadow: 0 15px 40px rgba(0, 150, 255, 0.35);
        }

        /* SMALL AI SCANNING LINE */
        .scan-line {
            position: absolute;
            width: 280px;
            height: 2px;
            background: #38bdf8;
            box-shadow: 0 0 15px #38bdf8;
            z-index: 3;
            right: 10%;
            top: 30%;
            opacity: 0.7;
            animation: scan 3s infinite ease-in-out;
        }

        /* ANIMATIONS */
        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes scan {
            0%, 100% {
                transform: translateY(-100px);
                opacity: 0;
            }

            50% {
                transform: translateY(180px);
                opacity: 0.8;
            }
        }

        /* MOBILE */
        @media(max-width: 600px) {

            .content h1 {
                font-size: 55px;
                letter-spacing: -2px;
            }

            .content h2 {
                font-size: 20px;
            }

            .content p {
                font-size: 14px;
            }

            .buttons {
                flex-direction: column;
                width: 100%;
                max-width: 300px;
            }

            .btn {
                width: 100%;
            }

            .scan-line {
                display: none;
            }
        }
/* FINAL VIDEO POSITION FIX */
.hero-video {
    position: absolute !important;
    top: 50% !important;
    left: 50% !important;

    width: 100% !important;
    height: 100% !important;

    object-fit: contain !important;
    object-position: center !important;

    transform: translate(-35%, -50%) !important;

    z-index: 0 !important;
    display: block !important;

    mix-blend-mode: screen !important;
}
/* ===== BOTTOM INFO SECTION ===== */

.info-section {
    background: linear-gradient(135deg, #020617, #071b3d, #001b35);
    padding: 80px 7% 30px;
    color: white;
    position: relative;
}

.info-title {
    text-align: center;
    margin-bottom: 50px;
}

.info-title h2 {
    font-size: 42px;
    margin-bottom: 12px;
    background: linear-gradient(90deg, #ffffff, #38bdf8);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.info-title p {
    color: #b8c7d9;
    font-size: 16px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
    max-width: 1100px;
    margin: auto;
}

.info-card {
    background: rgba(255,255,255,0.07);
    border: 1px solid rgba(56,189,248,0.25);
    border-radius: 20px;
    padding: 30px 22px;
    text-align: center;
    backdrop-filter: blur(15px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.25);
    transition: 0.3s;
}

.info-card:hover {
    transform: translateY(-8px);
    border-color: #38bdf8;
    box-shadow: 0 20px 45px rgba(14,165,233,0.25);
}

.info-icon {
    font-size: 38px;
    margin-bottom: 15px;
}

.info-card h3 {
    margin-bottom: 10px;
    color: #ffffff;
}

.info-card p {
    color: #b8c7d9;
    font-size: 14px;
    line-height: 1.6;
}

.contact-box {
    max-width: 900px;
    margin: 55px auto 40px;
    padding: 35px;
    text-align: center;
    border-radius: 25px;
    background: rgba(14,165,233,0.10);
    border: 1px solid rgba(56,189,248,0.3);
}

.contact-box h2 {
    margin-bottom: 12px;
}

.contact-box p {
    color: #cbd5e1;
}

.footer {
    text-align: center;
    border-top: 1px solid rgba(255,255,255,0.12);
    padding-top: 25px;
    margin-top: 30px;
    color: #94a3b8;
    font-size: 14px;
}

/* ===== 3D INFORMATION POPUP ===== */

.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(2, 6, 23, 0.75);
    backdrop-filter: blur(10px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    padding: 20px;
}

.modal-box {
    width: min(500px, 92%);
    background: linear-gradient(
        145deg,
        rgba(14, 165, 233, 0.25),
        rgba(15, 23, 42, 0.95)
    );
    border: 1px solid rgba(56, 189, 248, 0.45);
    border-radius: 25px;
    padding: 32px;
    text-align: center;
    color: white;

    box-shadow:
        0 25px 60px rgba(0,0,0,0.55),
        0 0 35px rgba(14,165,233,0.25);

    backdrop-filter: blur(20px);
    transform: perspective(1000px) rotateX(5deg);
    animation: popup3D 0.35s ease forwards;
}

@keyframes popup3D {
    from {
        opacity: 0;
        transform: perspective(1000px)
                   rotateX(15deg)
                   scale(0.75);
    }
    to {
        opacity: 1;
        transform: perspective(1000px)
                   rotateX(0)
                   scale(1);
    }
}

.modal-icon {
    width: 75px;
    height: 75px;
    margin: 0 auto 18px;

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 35px;
    border-radius: 22px;

    background: linear-gradient(
        145deg,
        #38bdf8,
        #2563eb
    );

    box-shadow:
        0 10px 25px rgba(37,99,235,0.45),
        inset 0 2px 8px rgba(255,255,255,0.25);
}

.modal-box h2 {
    font-size: 26px;
    margin-bottom: 15px;
}

.modal-content {
    color: #cbd5e1;
    line-height: 1.7;
    font-size: 15px;
    white-space: pre-line;
}

.modal-close {
    margin-top: 22px;
    padding: 12px 30px;

    border: none;
    border-radius: 12px;

    background: linear-gradient(
        135deg,
        #0ea5e9,
        #2563eb
    );

    color: white;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;

    box-shadow: 0 8px 20px rgba(14,165,233,0.35);
    transition: 0.3s;
}

.modal-close:hover {
    transform: translateY(-3px) scale(1.03);
    box-shadow: 0 12px 30px rgba(14,165,233,0.55);
}

/* ===== 3D BLUE POPUP ===== */

.popup-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(0, 10, 30, 0.72);
    backdrop-filter: blur(8px);
    align-items: center;
    justify-content: center;
}

.popup-overlay.active {
    display: flex;
}

.popup-box {
    width: 90%;
    max-width: 550px;
    padding: 35px;
    position: relative;
    text-align: center;
    color: white;

    background: linear-gradient(
        145deg,
        rgba(8, 90, 170, 0.95),
        rgba(5, 25, 65, 0.98)
    );

    border: 1px solid rgba(80, 200, 255, 0.55);
    border-radius: 25px;

    box-shadow:
        0 25px 60px rgba(0, 0, 0, 0.65),
        inset 0 1px 1px rgba(255,255,255,0.25),
        0 0 35px rgba(0, 180, 255, 0.25);

    transform: perspective(1000px) rotateX(0deg);
    animation: popup3D 0.35s ease;
}

@keyframes popup3D {
    from {
        opacity: 0;
        transform: perspective(1000px) rotateX(-15deg) scale(0.8);
    }
    to {
        opacity: 1;
        transform: perspective(1000px) rotateX(0) scale(1);
    }
}

.popup-close {
    position: absolute;
    top: 12px;
    right: 15px;

    width: 35px;
    height: 35px;

    border: none;
    border-radius: 50%;

    background: rgba(255,255,255,0.15);
    color: white;
    font-size: 25px;
    cursor: pointer;
}

.popup-close:hover {
    background: rgba(255,70,90,0.8);
}

.popup-icon {
    font-size: 55px;
    margin-bottom: 10px;
}

.popup-box h2 {
    margin-bottom: 20px;
    font-size: 28px;
    color: #ffffff;
}

#popupContent {
    color: #d8efff;
    font-size: 16px;
    line-height: 1.8;
}

#popupContent p {
    margin: 8px 0;
}

/* POPUP HIDDEN BY DEFAULT */
.popup-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9999;
    align-items: center;
    justify-content: center;
}

/* SHOW POPUP */
.popup-overlay.active {
    display: flex;
}

/* FORCE HIDE POPUP */
#infoPopup {
    display: none !important;
}

/* SHOW ONLY WHEN ACTIVE */
#infoPopup.active {
    display: flex !important;
}
    </style>
</head>
<body>

<div class="hero">

    <!-- FACE ANIMATION VIDEO -->
<video id="faceVideo"
       class="hero-video"
       autoplay
       muted
       loop
       playsinline
       preload="auto">

    <source src="assets/face-webcam.webm" type="video/webm">

</video>

    <!-- DARK OVERLAY -->
    <div class="overlay"></div>

    <!-- AI SCAN EFFECT -->
    <div class="scan-line"></div>

    <!-- MAIN CONTENT -->
    <div class="content">

        <div class="badge">
            ✦ AI POWERED FACE RECOGNITION
        </div>

        <h1>AI FaceAttend</h1>

        <h2>Smart Face Recognition Attendance System</h2>

        <p>
            Fast • Secure • Intelligent • Contactless Attendance
        </p>

        <div class="buttons">

            <a href="admin/login.php" class="btn admin">
                🔐 Admin Login
            </a>

            <a href="employee/login.php" class="btn employee">
                👤 Employee Login
            </a>

        </div>

    </div>

</div>
<!-- ===== HELP & SUPPORT SECTION ===== -->

<section class="info-section">

    <div class="info-title">
        <h2>AI FaceAttend</h2>
        <p>Smart • Secure • Intelligent • Contactless Attendance</p>
    </div>

   <div class="info-grid">

    <!-- CONTACT -->
    <div class="info-card" onclick="openContact()">
        <div class="info-icon">📞</div>
        <h3>Contact Us</h3>
        <p>
            Have any questions or need assistance?
            Contact the AI FaceAttend support team.
        </p>
    </div>

    <!-- HELP -->
    <div class="info-card" onclick="openHelp()">
        <div class="info-icon">🆘</div>
        <h3>Help & Support</h3>
        <p>
            Get help with login, face recognition,
            attendance and account-related issues.
        </p>
    </div>

    <!-- ABOUT -->
    <div class="info-card" onclick="openAbout()">
        <div class="info-icon">🤖</div>
        <h3>About System</h3>
        <p>
            AI FaceAttend uses face recognition technology
            for smart and contactless attendance.
        </p>
    </div>

</div>

    <div class="contact-box">

        <h2>Need Help?</h2>

        <p>
            Our system is designed to make attendance
            fast, secure and easy.
        </p>

        <p>
            📧 Email: support@aifaceattend.com
            &nbsp;&nbsp; | &nbsp;&nbsp;
            📞 Support: Available during working hours
        </p>

    </div>


    <div class="footer">

        <p>
            © 2026 AI FaceAttend. All Rights Reserved.
        </p>

        <p>
            AI Based Face Recognition Attendance System
        </p>

    </div>

</section>
<script>

function showPopup(icon, title, content) {
    document.getElementById("popupIcon").innerHTML = icon;
    document.getElementById("popupTitle").innerHTML = title;
    document.getElementById("popupContent").innerHTML = content;

    document.getElementById("infoPopup").classList.add("active");
}

function closePopup() {
    document.getElementById("infoPopup").classList.remove("active");
}

function openContact() {
    showPopup(
        "📞",
        "Contact Us",
        `
        <p>📧 <b>Email:</b> support@aifaceattend.com</p>
        <p>📞 <b>Support:</b> Available during working hours</p>
        <p>💬 Our support team is here to help you.</p>
        `
    );
}

function openHelp() {
    showPopup(
        "🆘",
        "Help & Support",
        `
        <p>🔐 <b>Admin Login:</b> Admin panel se login karein.</p>
        <p>👤 <b>Employee Login:</b> Employee account se login karein.</p>
        <p>📷 <b>Face Recognition:</b> Camera permission Allow karein.</p>
        <p>✅ <b>Attendance:</b> Face verify hone ke baad attendance mark hogi.</p>
        `
    );
}

function openAbout() {
    showPopup(
        "🤖",
        "About AI FaceAttend",
        `
        <p>AI FaceAttend is an AI-based face recognition attendance system.</p>
        <p>✨ Face Recognition</p>
        <p>📱 Contactless Attendance</p>
        <p>👨‍💼 Admin Dashboard</p>
        <p>👤 Employee Dashboard</p>
        <p>📊 Attendance Management</p>
        `
    );
}


</script>

<!-- 3D POPUP -->
<div id="infoPopup" class="popup-overlay">
    <div class="popup-box">
        <button class="popup-close" onclick="closePopup()">×</button>

        <div id="popupIcon" class="popup-icon">ℹ️</div>
        <h2 id="popupTitle">AI FaceAttend</h2>
        <div id="popupContent"></div>
    </div>
</div>
 
</body>
</html>