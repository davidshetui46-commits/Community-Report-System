<?php

require_once "security.php";

start_session();

?>

<!DOCTYPE html>
<html lang="sw">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Karibu - Huduma za Kuripoti Jamii</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            min-height: 100vh;
            color: #fff;
            display: flex;
            flex-direction: column;
        }

        .bg-slideshow,
        .bg-slideshow .slide {
            position: fixed;
            inset: 0;
            z-index: 0;
        }

        .bg-slideshow .slide {
            background-size: cover;
            background-position: center;
            opacity: 0;
            animation: crossfade 25s infinite;
        }

        .bg-slideshow .slide:nth-child(1) {
            background-image: url("assets/bg/tz-1-highway.jpg");
            animation-delay: 0s;
        }

        .bg-slideshow .slide:nth-child(2) {
            background-image: url("assets/bg/tz-2-bridge.jpg");
            animation-delay: 5s;
        }

        .bg-slideshow .slide:nth-child(3) {
            background-image: url("assets/bg/tz-3-hospital.jpg");
            animation-delay: 10s;
        }

        .bg-slideshow .slide:nth-child(4) {
            background-image: url("assets/bg/tz-4-school.jpg");
            animation-delay: 15s;
        }

        .bg-slideshow .slide:nth-child(5) {
            background-image: url("assets/bg/tz-5-road.jpg");
            animation-delay: 20s;
        }

        @keyframes crossfade {
            0%   { opacity: 0; }
            4%   { opacity: 1; }
            16%  { opacity: 1; }
            20%  { opacity: 0; }
            100% { opacity: 0; }
        }

        //.slide-caption {
            position: absolute;
            bottom: 40px;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(0, 0, 0, 0.45);
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            padding: 10px 22px;
            border-radius: 30px;
            letter-spacing: 0.5px;
            white-space: nowrap;
            opacity: 0;
            transition: opacity 0.6s ease;
            max-width: 92%;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .slide-caption.show {
            opacity: 1;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            z-index: 1;
            background: linear-gradient(
                135deg,
                rgba(23, 20, 56, 0.82),
                rgba(88, 49, 135, 0.70)
            );
            pointer-events: none;
        }

        .topbar {
            padding: 18px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }

        .topbar .brand {
            font-size: 20px;
            font-weight: 700;
        }

        .topbar .brand span {
            opacity: 0.85;
            font-weight: 400;
        }

        .topbar .nav a {
            color: #fff;
            text-decoration: none;
            font-size: 14px;
            margin-left: 18px;
            font-weight: 600;
        }

        .topbar .nav a:hover {
            text-decoration: underline;
        }

        .container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .hero {
            max-width: 820px;
            text-align: center;
        }

        .hero h1 {
            font-size: 42px;
            font-weight: 800;
            margin-bottom: 14px;
            line-height: 1.8;
        }

        .hero p.lead {
            font-size: 17px;
            opacity: 0.92;
            line-height: 1.6;
            margin-bottom: 30px;
        }

        .cta-row {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 36px;
        }

        .cta {
            display: inline-block;
            padding: 14px 32px;
            border-radius: 30px;
            background: #fff;
            color: #583187;
            font-size: 16px;
            font-weight: 700;
            text-decoration: none;
            transition: transform 0.2s, box-shadow 0.2s;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
        }

        .cta:hover {
            transform: translateY(-2px);
        }

        .cta.secondary {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
            border: 2px solid rgba(255, 255, 255, 0.6);
            box-shadow: none;
        }

        .features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            text-align: left;
        }

        @media (max-width: 760px) {
            .features {
                grid-template-columns: 1fr;
            }

            .hero h1 {
                font-size: 30px;
            }
        }

        .feature {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(4px);
            border-radius: 14px;
            padding: 20px;
        }

        .feature h3 {
            font-size: 16px;
            margin-bottom: 6px;
        }

        .feature p {
            font-size: 13px;
            opacity: 0.9;
            line-height: 1.5;
        }

        .footer {
            text-align: center;
            padding: 16px;
            font-size: 13px;
            opacity: 0.75;
        }

        .topbar,
        .container,
        .footer {
            position: relative;
            z-index: 2;
        }

    </style>

</head>

<body>

    <div class="bg-slideshow" aria-hidden="true">

        <div class="slide"></div>

        <div class="slide"></div>

        <div class="slide"></div>

        <div class="slide"></div>

        <div class="slide"></div>

        <div class="slide-caption"></div>

    </div>

    <div class="topbar">

        <div class="brand">

            <span></span>

        </div>

        <div class="nav">

            <a href="report.php">Ripoti Tatizo</a>

            <a href="track.php">Fuatilia Ripoti</a>

            <a href="login.php">Kuingia kwa Msimamizi</a>

        </div>

    </div>

    <div class="container">

        <div class="hero">

            <h1>Karibu Huduma za Kuripoti Jamii</h1>

            <p class="lead">
                Ripoti matatizo ya jamii yako kwa urahisi &mdash; kama barabara mbovu,
                maji, umeme, mazingira na mengine. Weka ripoti, fuatilia maendeleo yake,
                na ushirikiane na mamlaka kutatua changamoto zenu.
            </p>

            <div class="cta-row">

                <a class="cta" href="report.php">Ripoti Tatizo</a>

                <a class="cta secondary" href="track.php">Fuatilia Ripoti</a>

            </div>

            <div class="features">

                <div class="feature">

                    <h3>Weka Ripoti</h3>

                    <p>
                        Toa taarifa ya tatizo kwa kuchagua kategoria, eneo na picha.
                    </p>

                </div>

                <div class="feature">

                    <h3>Fuatilia Maendeleo</h3>

                    <p>
                        Angalia hali ya ripoti yako: Inasubiri, Inakaguliwa, Inaendelea, Imetatuliwa na zaidi.
                    </p>

                </div>

                <div class="feature">

                    <h3>Shirikiana na Jamii</h3>

                    <p>
                        Toa maoni na tathmini baada ya tatizo kutatuliwa.
                    </p>

                </div>

            </div>

        </div>

    </div>

  
    <script>

        var slides = document.querySelectorAll(".slide");
        var caption = document.querySelector(".slide-caption");

        for (var i = 0; i < slides.length; i++) {
            slides[i].addEventListener("animationstart", (function (slide, cap) {
                return function () {
                    cap.textContent = slide.getAttribute("data-caption");
                    cap.classList.add("show");
                };
            })(slides[i], caption));
        }

        </script>

    <?php include "ai_assistant.php"; ?>

</body>

</html>