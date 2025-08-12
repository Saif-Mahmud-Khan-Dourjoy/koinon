<?php

global $user_type,$url, $url_ftp,$url_lang;
const koinon_cms = true;

$access = 0;
$rights = 0;
require_once('includes/global.php');

if (class_exists('SentryPerformance')) {
    SentryPerformance::startTransaction('index', 'http.request');
}

$filename = 'index';
$title = menu($filename);
$dir = 'index';


$config['box_right'] = content(2);



if ($user_type < 1) {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = gen_code(50);
    }

    echo '<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-type" content="text/html; charset=utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->

        <meta name="keywords" content="'.$config['title'].', Koinon, Verwaltungsportal, TUM, TU München">
        <meta name="robots" content="index,follow">
        <meta name="author" content="Koinon Dev TEAM, IT Management TUM">
        <link rel="icon" href="'.$url.'img/favicon.ico" type="image/vnd.microsoft.icon">
        <title>'. menu($filename).' | '.$config['title'].'</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
       
        /* Add smooth transitions for better user experience */
        .logo, .content, h1, .cta-button {
            transition: all 0.3s ease;
        }

        body {
            font-family: Arial, sans-serif;
        }
  .header {
            position: absolute;
            top: 20px;
            left: 20px;
            display: flex;
            align-items: center;
            gap: 20px;
            z-index: 10;
        }
        .logo_tum	{
            height: 3rem;
            width: 6rem;
            background: url("../assets/img/tum-logo.svg") no-repeat right;
        }
        
        .koinon-logo {
            max-height: 3rem;
            max-width: 10rem;
            object-fit: contain;
        }
        
        .logo {
            font-weight: bold;
            color: white;
            right: 2rem;
            font-size: 3.2rem;
        }
        
        .hero {
            height: 100vh;
            width: 100%;
            background-image: url("../assets/img/tum_login.jpg");
            background-size: cover;
            background-position: center;
            position: relative;
            display: flex;
            align-items: center;
            padding-left: 15%;
        }

        .hero::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.3);
        }

        .content {
            position: relative;
            z-index: 2;
        }

        h1 {
            color: white;
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 2rem;
            line-height: 1.2;
            width: 6rem;
        }
        .btnContainer {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .cta-button,.mbi-button,.prak-button {
            display: inline-block;
            background-color: #FFD700;
            color: black;
            padding: 1rem 2rem;
            text-decoration: none;
            font-weight: bold;
            border-radius: 4px;
            transition: background-color 0.3s ease;
            width: 100%;
            text-align: left;
            border: none;
        }
          

        .cta-button:hover {
            background-color: #FFC700;
        }
        /* For medium screens (e.g., tablets) */
        @media (min-width: 768px) and (max-width: 1024px) {
            .hero {
                background-image: url("../assets/img/smalldesktopn_tum_login.jpg");
            }
        }
        
   
   
        @media screen and (max-width: 768px) {
                .header {
                    top: 1rem;
                    left: 1rem;
                    gap: 10px;
                }
            
                .logo {
                    font-size: 2rem;
                }
            
                .logo_tum {
                    height: 2rem;
                    width: 5rem;
                }
                
                .koinon-logo {
                    max-height: 2rem;
                    max-width: 8rem;
                }
            
                .hero {
                    padding-left: 0 !important;
                    padding-right: 1rem;
                    justify-content: center;
                }
            
                .content {
                    max-width: 100%;
                    padding: 0 1rem;
                    width: 100%; /* Added to ensure content takes full width */
                }
            
                h1 {
                    font-size: 2.5rem;
                    margin-bottom: 1.5rem;
                    /* Fix for text overflow */
                    word-wrap: break-word;
                    overflow-wrap: break-word;
                    hyphens: auto;
                    max-width: 100%;
                    line-height: 1.3;
                    padding: 0 10px;
                    width: 100% !important;
                }
            
                .cta-button {
                    padding: 0.8rem 1.6rem;
                    font-size: 0.9rem;
                }
                
                 .hero {
                    background-image: url("../assets/img/tablet_tum_login.jpg");
                }
            }
            
            /* Additional mobile optimizations for very small screens */
            @media screen and (max-width: 480px) {
                .header {
                    flex-direction: column;
                    align-items: end !important;
                    gap: 10px !important;
                }
            
                .logo {
                    font-size: 1.8rem;
                }
                
                .koinon-logo {
                    max-height: 1.8rem;
                    max-width: 6rem;
                }
            
            
                h1 {
                    font-size: 2.9rem !important; /* Further reduced font size */
                    padding: 0 5px;
                    margin-bottom: 1rem;
                    width: 100% !important;
                    
                }
            
                .hero {
                    background-position: 70% center;
                }
            
                /* Ensure content stays within viewport */
                .content {
                    width: 100%;
                    max-width: calc(100vw - 2rem);
                    margin: 40% auto 0 auto;
                }
                .hero {
                    background-image: url("../assets/img/mob_tum_login.jpg");
                }
            }
            
            
        
        
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">
            <img src="../assets/img/KOINON_Logo_Weiss_rgb.png" class="koinon-logo">
        </div>
        <div class="logo"><div class="order-md-3 col-md-4 d-none d-md-block">
                    <a href="https://www.tum.de" target="_self">
                        <div class="logo_tum"></div>
                    </a>
                </div></div>
    </header>
    <main class="hero">
        <div class="content">
            <h1 class="school"><p id="changing-text">The Administration Portal Of</p> '.$config["school"].'</h1> <div class="btnContainer">
             ';
    echo '  <form action="'.$url_lang . 'Login" method="post" class="form-horizontal">
        <input type="hidden" name="login" value="true">
        <input type="hidden" name="csrf_token" value="' . $_SESSION['csrf_token'] . '">
         <button type="submit" class="cta-button""><p id="cta-button">LOG IN</p></button>
        </form>';
    // if (module_active('masterbi')) {
    //     echo '<a href="'.$url_lang.'Lehrverwaltung/Master-Vertiefung-BI" class="mbi-button"><p id="cta-button">Specialization Civil Eng</p></a></div>';
    // }
    echo '<a href="'.$url_lang.'Lehrverwaltung/Master-Vertiefung-BI" class="mbi-button"><p id="cta-button">Specialization Civil Eng</p></a></div>';
    echo '<br>';

    // if (module_active('praktikum')) {
    //     echo '<a href="'.$url_lang.'Praktikum" class="prak-button"><p id="cta-button">Praktikum</p></a></div>';
    // }
    echo '<a href="'.$url_lang.'Praktikum" class="prak-button"><p id="cta-button">Praktikum</p></a></div>';

    echo '
        </div>
    </main>
     <script>
        const textElement = document.getElementById("changing-text");
        const btnElement = document.querySelector(".cta-button");
        const mbiBtnElement = document.querySelector(".mbi-button");
        const school = document.querySelector(".school");
        const texts = [
            "The Administration Portal Of ",
            "Das Verwaltungs Portal  von  "
        ];
        const btnText = [
            "LOG IN",
            "EINLOGGEN"
        ];
        const masterbiBtn = [
            "Specialization Civil Eng",
            "Meldung Vertiefung Master BI"
        ];
        const mobileFonts = [
            "2.9rem",
            "3.5rem"
        ];
        let currentIndex = 0;

        function changeText() {
            textElement.classList.add("fade");
            btnElement.classList.add("fade");
            mbiBtnElement.classList.add("fade");
            
            setTimeout(() => {
                currentIndex = (currentIndex + 1) % texts.length;
                textElement.textContent = texts[currentIndex];
                if (window.innerWidth < 480) {
                textElement.style.fontSize = mobileFonts[currentIndex];
                school.style.fontSize = mobileFonts[currentIndex];
                }
             
                btnElement.textContent = btnText[currentIndex];
                mbiBtnElement.textContent = masterbiBtn[currentIndex];
                textElement.classList.remove("fade");
                btnElement.classList.remove("fade");
                mbiBtnElement.classList.remove("fade");
            }, 500);
        }

        // Change text every 10 seconds
        setInterval(changeText, 10000);
    </script>
</body>
</html>';
} else {
    require_once(__DIR__ . '/templates/top.php');
    echo content(14);

    require_once('index_includes.php');
    require_once($url_ftp . 'templates/bottom.php');
}
