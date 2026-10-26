<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/config/app.php';

if (is_logged_in()) Auth::redirect_to_dashboard();

//fetch Services to show
$services_stmt = db()->prepare('SELECT name, category, description, price, duration_minutes FROM services WHERE is_active = 1 ORDER BY category, name');

$services_stmt->execute();
$all_services = $services_stmt->fetchAll();

$popular_cats = ['Preventive','Restorative','Cosmetic','Diagnostic','Pediatric'];
$specialized_cats = ['Endodontics','Oral Surgery','Periodontics','Prosthodontics','Orthodontics','Implants'];

$row1 = array_filter($all_services, fn($s) => in_array($s['category'], $popular_cats));
$row2 = array_filter($all_services, fn($s) => in_array($s['category'], $specialized_cats));

$service_backgrounds = [
    'Oral Prophylaxis (Regular Cleaning)' => 'assets/img/services/oral-prophylaxis-regular-cleaning.jpg',
    'Oral Prophylaxis (Deep Cleaning)' => 'assets/img/services/oral-prophylaxis-deep-cleaning.jpg',
    'Fluoride Treatment' => 'assets/img/services/fluoride-treatment.jpg',
    'Dental Sealants' => 'assets/img/services/dental-sealants.jpg',
    'Pit and Fissure Sealant' => 'assets/img/services/pit-and-fissure-sealant.jpg',
    'Tooth-Colored Filling (Composite)' => 'assets/img/services/tooth-colored-filling-composite.jpg',
    'Amalgam Filling' => 'assets/img/services/amalgam-filling.jpg',
    'Inlay / Onlay' => 'assets/img/services/inlay-onlay.jpg',
    'Dental Crown (Porcelain)' => 'assets/img/services/dental-crown-porcelain.jpg',
    'Dental Crown (Metal)' => 'assets/img/services/dental-crown-metal.jpg',
    'Dental Bridge' => 'assets/img/services/dental-bridge.jpg',
    'Root Canal Treatment (Anterior)' => 'assets/img/services/root-canal-treatment-anterior.jpg',
    'Root Canal Treatment (Premolar)' => 'assets/img/services/root-canal-treatment-premolar.jpg',
    'Root Canal Treatment (Molar)' => 'assets/img/services/root-canal-treatment-molar.jpg',
    'Pulpotomy' => 'assets/img/services/pulpotomy.jpg',
    'Simple Tooth Extraction' => 'assets/img/services/simple-tooth-extraction.jpg',
    'Surgical Tooth Extraction' => 'assets/img/services/surgical-tooth-extraction.jpg',
    'Wisdom Tooth Extraction' => 'assets/img/services/wisdom-tooth-extraction.jpg',
    'Alveoloplasty' => 'assets/img/services/alveoloplasty.jpg',
    'Scaling and Root Planing' => 'assets/img/services/scaling-and-root-planing.jpg',
    'Gum Treatment (Gingivectomy)' => 'assets/img/services/gum-treatment-gingivectomy.jpg',
    'Curettage' => 'assets/img/services/curettage.jpg',
    'Complete Denture (Upper or Lower)' => 'assets/img/services/complete-denture-upper-or-lower.jpg',
    'Partial Denture (Acrylic)' => 'assets/img/services/partial-denture-acrylic.jpg',
    'Partial Denture (Flexible)' => 'assets/img/services/partial-denture-flexible.jpg',
    'Immediate Denture' => 'assets/img/services/immediate-denture.jpg',
    'Denture Relining' => 'assets/img/services/denture-relining.jpg',
    'Denture Repair' => 'assets/img/services/denture-repair.jpg',
    'Orthodontic Consultation' => 'assets/img/services/orthodontic-consultation.jpg',
    'Metal Braces (Full Arch)' => 'assets/img/services/metal-braces-full-arch.jpg',
    'Ceramic Braces (Full Arch)' => 'assets/img/services/ceramic-braces-full-arch.jpg',
    'Retainer (Hawley)' => 'assets/img/services/retainer-hawley.jpg',
    'Retainer (Fixed/Bonded)' => 'assets/img/services/retainer-fixed-bonded.jpg',
    'Teeth Whitening (In-Office)' => 'assets/img/services/teeth-whitening-in-office.jpg',
    'Teeth Whitening (Take-Home Kit)' => 'assets/img/services/teeth-whitening-take-home-kit.jpg',
    'Dental Veneers (Porcelain)' => 'assets/img/services/dental-veneers-porcelain.jpg',
    'Dental Veneers (Composite)' => 'assets/img/services/dental-veneers-composite.jpg',
    'Diastema Closure' => 'assets/img/services/diastema-closure.jpg',
    'Smile Makeover Consultation' => 'assets/img/services/smile-makeover-consultation.jpg',
    'Pediatric Dental Check-Up' => 'assets/img/services/pediatric-dental-check-up.jpg',
    'Stainless Steel Crown (Pedia)' => 'assets/img/services/stainless-steel-crown-pedia.jpg',
    'Space Maintainer' => 'assets/img/services/space-maintainer.jpg',
    'Pit and Fissure Sealant (Pedia)' => 'assets/img/services/pit-and-fissure-sealant-pedia.jpg',
    'Dental Implant Consultation' => 'assets/img/services/dental-implant-consultation.jpg',
    'Single Tooth Implant' => 'assets/img/services/single-tooth-implant.jpg',
    'Implant-Supported Denture' => 'assets/img/services/implant-supported-denture.jpg',
    'Dental X-Ray (Periapical)' => 'assets/img/services/dental-x-ray-periapical.jpg',
    'Dental X-Ray (Panoramic)' => 'assets/img/services/dental-x-ray-panoramic.jpg',
    'Dental X-Ray (Bitewing)' => 'assets/img/services/dental-x-ray-bitewing.jpg',
    'Comprehensive Oral Examination' => 'assets/img/services/comprehensive-oral-examination.jpg',
    'Periodontal Charting' => 'assets/img/services/periodontal-charting.jpg',
];

function service_card_style(string $service_name, array $service_backgrounds): string
{
    $path = $service_backgrounds[$service_name] ?? '';
    return $path !== '' ? "--svc-bg:url('" . e(BASE_URL . '/' . ltrim($path, '/')) . "');" : '';
}

//fetch Reviews
$reviews_stmt = db()->prepare(
    'SELECT r.rating, 
    r.r_comment, 
    r.created_at, 
    u.first_name, 
    u.last_name, 
    u.profile_photo, 
    s.name 
    AS service_name 
    FROM reviews r 
    JOIN appointments a ON a.id = r.appointment_id 
    JOIN users u ON u.id = r.patient_id 
    JOIN services s ON s.id = a.service_id 
    WHERE r.is_visible = 1 ORDER BY r.created_at DESC LIMIT 6'
);

$reviews_stmt->execute();
$reviews = $reviews_stmt->fetchAll();
$reviews_grouped = array_chunk($reviews, ceil(count($reviews)/3));

$avg_stmt = db()->prepare('SELECT AVG(rating) as avg, COUNT(*) as total FROM reviews WHERE is_visible = 1');
$avg_stmt->execute();
$rating_info = $avg_stmt->fetch();
$avg_rating = round((float)($rating_info['avg'] ?? 0), 1);
$total_reviews = (int)($rating_info['total'] ?? 0);

// fetch FAQs to show
$faqs_stmt = db()->prepare('SELECT question, answer FROM faqs WHERE is_visible = 1 ORDER BY sort_order');
$faqs_stmt->execute();
$faqs = $faqs_stmt->fetchAll();

// fetch dentist profile for about section
$dentist_stmt = db()->prepare('SELECT first_name, last_name, bio, specializations, years_practice, profile_photo FROM users WHERE role = ? AND is_active = 1 LIMIT 1');
$dentist_stmt->execute(['dentist']);
$dentist = $dentist_stmt->fetch();

// patients served (count completed appointments)
$patients_stmt = db()->prepare('SELECT COUNT(DISTINCT patient_id) as total FROM appointments WHERE a_status = ?');
$patients_stmt->execute(['completed']);
$patients_served = (int)($patients_stmt->fetch()['total'] ?? 0);

// Settings
$announcement = get_setting('announcement_banner');
$announcement_active = get_setting('announcement_active','0');
$maps_embed = get_setting('google_maps_embed','');

$float_announcements = [];
if ($announcement_active === '1' && $announcement) {
    $lines = array_filter(array_map('trim', explode("\n", $announcement)));
    foreach ($lines as $line) {
        $float_announcements[] = ['message' => $line];
    }
}

//flash errors
$login_error = get_flash('login_error');
$register_error = get_flash('register_error');
$open_modal = get_flash('open_modal');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?> — <?= e(APP_TAGLINE) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=DM+Sans:wght@300;400;500;600&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!--NAVBAR-->
    <nav class="navbar navbar-expand-lg" id="mainNav">
        <div class="container p-0">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <img src="<?= BASE_URL ?>/assets/img/logo.svg" alt="put clinic logo img here" class="navbar-logo" onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'bi bi-hospital-fill\' style=\'color:#fff;font-size:19px;\'></i>'">
                <div>
                    <div class="brand-name"> AGL </div>
                    <div class="brand-tag"> Dental Point Clinic </div>
                </div>
            </a>

            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse justify-content-end" id="navMenu">
                <div class="d-flex flex-column flex-lg-row align-items-start align-items-lg-center gap-1 gap-lg-4 mt-3 mt-lg-0">
                    <ul class="navbar-nav gap-3 me-2">
                        <li class="nav-item">
                            <a class="nav-link" href="#home">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#services">Services</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#about">About</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#location">Location</a>
                        </li>
                    </ul>
                    <div class="login d-flex align-items-center ms-lg-2 mt-2 mt-lg-0">
                        <a href="#" class="btn-login nav-link" onclick="openModal('loginModal'); return false;">Log In</a>
                        <a href="#" class="btn-register" onclick="openModal('registerModal');return false;">Register</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!--LOGIN MODAL-->
    <div class="modal fade" id="loginModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="row g-0">
                    <div class="col-md-5 modal-left">
                        <div>
                            <div class="modal-logo">
                                <img src="assets\img\logo-full.svg" alt="put clinic logo img here" onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'bi bi-hospital-fill\' style=\'color:#fff;font-size:22px;\'></i>'">
                            </div>
                            <h3>Welcome Back!</h3>
                            <p>Log in to manage your appointments, view your records, and more.</p>
                        </div>
                        <div>
                            <div class="modal-left-feat">
                                <i class="bi bi-check-circle-fill"></i>
                                <span>View upcoming appointments</span>
                            </div>
                            <div class="modal-left-feat">
                                <i class="bi bi-check-circle-fill"></i>
                                <span>Download medical certificates</span>
                            </div>
                            <div class="modal-left-feat">
                                <i class="bi bi-check-circle-fill"></i>
                                <span>Track payment history</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-7 modal-right">
                        <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
                        <h4>Log In</h4>
                        <div class="subtitle">Don't have an account?
                            <a href="#" onclick="switchModal('loginModal','registerModal');return false;">Register here</a>
                        </div>

                        <div id="loginAlert" class="alert-modal"></div>

                        <button class="btn-google mb-2" onclick="googleLogin()">
                            <svg width="16" height="16" viewBox="0 0 24 24">
                                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/>
                                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                            </svg>Continue with Google
                        </button>

                        <div class="or-div">or</div>

                        <form id="loginForm" onsubmit="submitLogin(event)">
                            <?= csrf_input() ?>
                            <div class="f-group">
                                <label class="f-label">Email Address</label>
                                <input type="email" name="email" class="f-input" id="loginEmail" placeholder="you@email.com" required autocomplete="email">
                            </div>
                            <div class="f-group">
                                <label class="f-label">Password</label>
                                <div class="pass-wrap">
                                    <input type="password" name="user_password" class="f-input" id="loginPass" placeholder="••••••••" required autocomplete="current-password">
                                    <button type="button" class="pass-toggle" onclick="togglePass('loginPass',this)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="d-flex justify-content-end mb-3">
                                <a href="<?= BASE_URL ?>/auth/forgot-password.php" style="font-size:12px;color:var(--n600);text-decoration:none;">Forgot password?</a>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" value="1" id="rememberMe" name="remember_me" checked>
                                <label class="form-check-label" for="rememberMe" style="font-size:13px;color:var(--n600);">Keep me logged in</label>
                            </div>
                            <button type="submit" class="btn-submit" id="loginBtn">
                                <i class="bi bi-box-arrow-in-right"></i> Log In
                            </button>
                        </form>

                        <div class="switch-modal">New patient?
                            <a href="#" onclick="switchModal('loginModal','registerModal');return false;">Create an account</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!--REGISTER MODAL-->
    <div class="modal fade" id="registerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="row g-0">
                    <div class="col-md-5 modal-left">
                        <div>
                            <div class="modal-logo">
                                <img src="assets\img\logo-full.svg" alt="put clinic logo img here" onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'bi bi-hospital-fill\' style=\'color:#fff;font-size:22px;\'></i>'">
                            </div>
                            <h3>Join AGL Dental</h3>
                            <p>Create your patient account and start booking appointments online today.</p>
                        </div>
                        <div>
                            <div class="modal-left-feat">
                                <i class="bi bi-check-circle-fill"></i>
                                <span>Book appointments 24/7</span>
                            </div>
                            <div class="modal-left-feat">
                                <i class="bi bi-check-circle-fill"></i>
                                <span>Pay online via GCash or BDO</span>
                            </div>
                            <div class="modal-left-feat">
                                <i class="bi bi-check-circle-fill"></i>
                                <span>Get appointment reminders</span>
                            </div>
                            <div class="modal-left-feat">
                                <i class="bi bi-check-circle-fill"></i>
                                <span>Access your dental records</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-7 modal-right">
                        <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
                        <h4>Create Account</h4>
                        <div class="subtitle">Already have one?
                            <a href="#" onclick="switchModal('registerModal','loginModal');return false;">Log in here</a>
                        </div>

                        <div id="registerAlert" class="alert-modal"></div>

                        <button class="btn-google mb-2" onclick="googleLogin()">
                            <svg width="16" height="16" viewBox="0 0 24 24">
                                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/>
                                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                            </svg>Sign up with Google
                        </button>

                        <div class="or-div">or</div>

                        <form id="registerForm" onsubmit="submitRegister(event)">
                            <?= csrf_input() ?>
                            <div class="f-row">
                                <div class="f-group">
                                    <label class="f-label">First Name</label>
                                    <input type="text" name="first_name" class="f-input" id="regFirst" placeholder="Juan" required autocomplete="given-name">
                                </div>
                                <div class="f-group">
                                    <label class="f-label">Last Name</label>
                                    <input type="text" name="last_name" class="f-input" id="regLast" placeholder="Dela Cruz" required autocomplete="family-name">
                                </div>
                            </div>
                            <div class="f-group">
                                <label class="f-label">Email Address</label>
                                <input type="email" name="email" class="f-input" id="regEmail" placeholder="you@email.com" required autocomplete="email">
                            </div>
                            <div class="f-group">
                                <label class="f-label">Password</label>
                                <div class="pass-wrap">
                                    <input type="password" name="user_password" class="f-input" id="regPass" placeholder="Min. 8 characters" required autocomplete="new-password" minlength="8">
                                    <button type="button" class="pass-toggle" onclick="togglePass('regPass',this)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="f-group">
                                <label class="f-label">Confirm Password</label>
                                <div class="pass-wrap">
                                    <input type="password" name="confirm_password" class="f-input" id="regPassConf" placeholder="Repeat password" required autocomplete="new-password">
                                    <button type="button" class="pass-toggle" onclick="togglePass('regPassConf',this)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <button type="submit" class="btn-submit" id="registerBtn">
                                <i class="bi bi-person-plus-fill"></i> Create Account
                            </button>
                        </form>

                        <div class="switch-modal">Already registered?
                            <a href="#" onclick="switchModal('registerModal','loginModal');return false;">Log in</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!--HERO SECTION-->
    <section class="hero" id="home">
        <div class="hero-overlay"></div>

        <?php if ($announcement_active === '1' && $announcement): ?>
        <div class="announce-strip">
            <div class="container">
                <i class="bi bi-megaphone-fill me-2"></i>
                <?= e($announcement) ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="container hero-inner">
            <div class="row align-items-center">
                <div class="col-lg-7 col-xl-6">
                    <h1>Healthy Smiles
                        <br>Start With 
                        <span>AGL Dental</span>
                    </h1>
                    <p class="hero-sub">Book your appointment online in minutes. From routine cleanings to complete smile makeovers — all in one clinic.</p>
                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <a href="#" class="btn-hero-gold" onclick="openModal('registerModal');return false;">
                            <i class="bi bi-calendar-check-fill"></i> Book Appointment
                        </a>
                        <a href="#services" class="btn-hero-ghost">
                            <i class="bi bi-grid-3x3-gap"></i> View Services
                        </a>
                    </div>
                    <div class="hero-stats">
                        <div>
                            <div class="hstat-val">50+</div>
                            <div class="hstat-lbl">Services offered</div>
                        </div>
                        <div>
                            <div class="hstat-val">
                                <?= $total_reviews ?>+
                            </div>
                            <div class="hstat-lbl">Happy patients</div>
                        </div>
                        <div>
                            <div class="hstat-val">
                                <?= $avg_rating > 0 ? $avg_rating : '5.0' ?>
                            </div>
                            <div class="hstat-lbl">Average rating</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5 col-xl-6 d-flex justify-content-center mt-5 mt-lg-0">
                    <div class="hero-card-cluster">
                        <div class="hero-main-card">
                            <div class="hmc-icon">🦷</div>
                            <div class="hmc-text">
                                <strong>AGL Dental Point</strong>
                                <span>Professional Dental Care</span>
                            </div>
                        </div>

                        <?php
                        $defaults = [
                            ['emoji' => '✅', 'text' => 'Appointment Confirmed'],
                            ['emoji' => '⏰', 'text' => 'Today 9:00 AM'],
                            ['emoji' => '💊', 'text' => 'Prescription Ready'],
                        ];

                        $ann_lines = [];
                        if ($announcement_active === '1' && $announcement) {
                            $ann_lines = array_slice(
                                array_filter(array_map('trim', explode("\n", $announcement))),
                                0, 3
                            );
                        }

                        $float_cards = [];
                        foreach ($ann_lines as $line) {
                            $float_cards[] = ['emoji' => '📢', 'text' => $line, 'type' => 'announcement'];
                        }

                        $needed = 3 - count($float_cards);
                        $offset = count($float_cards);
                        for ($i = 0; $i < $needed; $i++) {
                            $float_cards[] = ['emoji' => $defaults[$offset + $i]['emoji'], 'text' => $defaults[$offset + $i]['text'], 'type' => 'default'];
                        }
                        ?>

                        <?php foreach ($float_cards as $idx => $card): ?>
                        <div class="hero-float-card fc-<?= $idx + 1 ?> <?= $card['type'] === 'announcement' ? 'fc-announcement' : '' ?>">
                            <span><?= $card['emoji'] ?></span> 
                            <?= e($card['text']) ?>
                        </div>
                        <?php endforeach; ?>

                        <div class="hero-circle-deco"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!--SERVICES-->
    <section id="services">
        <div class="container">
            <div class="text-center mb-5 reveal">
                <span class="sec-tag">What We Offer</span>
                <h2 class="sec-title">Complete Dental Services</h2>
                <p class="sec-sub mx-auto">We do all standard Philippine dental services — scroll to explore.</p>
            </div>

            <?php
            $cat_icons = [
                'Preventive'=>'🦷','Restorative'=>'🔧','Cosmetic'=>'✨',
                'Diagnostic'=>'📋','Pediatric'=>'👶','Endodontics'=>'💉',
                'Oral Surgery'=>'🩺','Periodontics'=>'🔬',
                'Prosthodontics'=>'😁','Orthodontics'=>'📐','Implants'=>'🔩',
            ];
            ?>

            <div class="mb-4 reveal">
                <div class="svc-row-label">Popular &amp; Common Services</div>
                <div class="svc-scroll">
                    <?php foreach ($row1 as $svc): ?>
                    <div class="svc-card" style="<?= service_card_style($svc['name'], $service_backgrounds) ?>">
                        <div class="svc-icon">
                            <?= $cat_icons[$svc['category']] ?? '🦷' ?>
                        </div>
                        <div class="svc-name">
                            <?= e($svc['name']) ?>
                        </div>
                        <?php if ($svc['description']): ?>
                        <div class="svc-desc">
                            <?= e($svc['description']) ?>
                        </div>
                        <?php endif; ?>
                        <div class="svc-foot">
                            <div class="svc-price">
                                <?= $svc['price'] > 0 ? format_peso($svc['price']) : 'Ask us' ?>
                            </div>
                            <div class="svc-dur">
                                <i class="bi bi-clock me-1"></i>
                                <?= $svc['duration_minutes'] ?>min
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="reveal rd1">
                <div class="svc-row-label">Specialized Services</div>
                <div class="svc-scroll">
                    <?php foreach ($row2 as $svc): ?>
                    <div class="svc-card" style="<?= service_card_style($svc['name'], $service_backgrounds) ?>">
                        <div class="svc-icon">
                            <?= $cat_icons[$svc['category']] ?? '🦷' ?>
                        </div>
                        <div class="svc-name">
                            <?= e($svc['name']) ?>
                        </div>
                        <?php if ($svc['description']): ?>
                        <div class="svc-desc">
                            <?= e($svc['description']) ?>
                        </div>
                        <?php endif; ?>
                        <div class="svc-foot">
                            <div class="svc-price">
                                <?= $svc['price'] > 0 ? format_peso($svc['price']) : 'Ask us' ?>
                            </div>
                            <div class="svc-dur">
                                <i class="bi bi-clock me-1"></i>
                                <?= $svc['duration_minutes'] ?>min
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!--ABOUT & REVIEWS-->
    <section id="about" style="background:var(--off);">
        <div class="container">
            <div class="row g-5 align-items-start">
            <!--About-->
            <div class="col-lg-7">
                <div class="reveal">
                    <div class="dp-tag">Meet Your Dentist</div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px;margin-bottom:20px;">
                        <span class="dp-badge">
                            <span></span>Licensed Dentist
                        </span>
                    </div>
                </div>
                <div class="dp-profile-row reveal rd1">
                    <div class="dp-photo-card">
                        <div class="dp-photo-bg">
                            <?php if ($dentist && $dentist['profile_photo'] && file_exists(UPLOAD_PATH . $dentist['profile_photo'])): ?>
                            <img src="<?= profile_photo_url($dentist['profile_photo']) ?>" style="width:100%;height:100%;object-fit:cover;" alt="">
                            <?php elseif ($dentist): ?>
                            <div class="dp-initials">
                                <?= get_initials($dentist['first_name'], $dentist['last_name']) ?>
                            </div>
                            <?php else: ?>
                            <div class="dp-initials">AGL</div>
                            <?php endif; ?>
                        </div>
                        <div class="dp-photo-footer">
                            <div class="dp-status">Accepting Patients</div>
                        </div>
                    </div>
                    <div class="dentist-bio">
                        <h2 class="dp-headline">
                            <?php if ($dentist): ?> Dr. 
                                <?= e($dentist['first_name']) ?>
                                <em>
                                    <?= e($dentist['last_name']) ?>
                                </em>
                            <?php else: ?> Dr. [Name]<br><em>[Last Name]</em>
                            <?php endif; ?>
                        </h2>
                        <p class="dp-bio">
                            <?php if ($dentist && $dentist['bio']): ?>
                                <?= e($dentist['bio']) ?>
                            <?php else: ?>
                                <strong>Dr. Araceli G. Lao </strong> is the dentist at AGL Dental Point. Update your bio in the dentist profile section.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <?php
                $specs = [];
                if ($dentist && $dentist['specializations']) {
                    $specs = array_map('trim', explode(',', $dentist['specializations']));
                }
                $spec_icons = [
                    'General Dentistry'=>'🦷','Orthodontics'=>'😁','Oral Surgery'=>'⚕️',
                    'Preventive'=>'🛡️','Restorative'=>'🔧','Cosmetic'=>'✨',
                    'Pediatric'=>'👶','Endodontics'=>'💉','Periodontics'=>'🔬',
                    'Prosthodontics'=>'😁','Implants'=>'🔩','Diagnostic'=>'📋',
                ];
                ?>
                <?php if (!empty($specs)): ?>
                <div class="reveal rd2">
                    <div class="dp-label">Areas of Expertise</div>
                    <div class="dp-spec-grid">
                        <?php foreach (array_slice($specs, 0, 3) as $spec): ?>
                        <div class="dp-spec-card">
                            <div class="dp-spec-icon">
                                <?= $spec_icons[trim($spec)] ?? '🦷' ?>
                            </div>
                            <div class="dp-spec-name">
                                <?= e(trim($spec)) ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <div class="reveal rd3">
                    <div class="dp-label">At a Glance</div>
                    <div class="dp-stats">
                        <div class="dp-stat">
                            <div class="dp-stat-val">
                                <?= $dentist && $dentist['years_practice'] ? $dentist['years_practice'].'+' : '—' ?>
                            </div>
                            <div class="dp-stat-lbl">Years Practice</div>
                        </div>
                        <div class="dp-stat">
                            <div class="dp-stat-val">
                                <?= $patients_served > 0 ? $patients_served.'+' : '—' ?>
                            </div>
                            <div class="dp-stat-lbl">Patients Served</div>
                        </div>
                        <div class="dp-stat">
                            <div class="dp-stat-val">
                                <?= count($specs) ?: '—' ?>
                            </div>
                            <div class="dp-stat-lbl">Specializations</div>
                        </div>
                    </div>
                </div>
                <div class="dp-sig-strip reveal">
                    <p class="dp-sig-text">"My goal is to make every patient feel safe, informed, and genuinely cared for."</p>
                    <a href="#book" class="dp-book-btn" onclick="openModal('registerModal');return false;">
                        <i class="bi bi-calendar2-check"></i> Book with <?= $dentist ? 'Dr. '.e($dentist['first_name']) : 'Us' ?>
                    </a>
                </div>
            </div>

            <!--Reviews-->
            <div class="col-lg-5">
                <div class="reveal">
                    <span class="sec-tag">Patient Reviews</span>
                    <h2 class="sec-title">What Our Patients Say</h2>
                </div>
                <div class="rating-pill reveal rd1">
                    <div>
                        <div class="rating-big">
                            <?= $avg_rating > 0 ? $avg_rating : '—' ?>
                        </div>
                    </div>
                    <div>
                        <div class="rating-stars">★★★★★</div>
                        <div style="font-size:14px;color:#fff;font-weight:500;margin-top:4px;">
                            <?= $total_reviews ?> patient review<?= $total_reviews !== 1 ? 's' : '' ?>
                        </div>
                        <div class="rating-count">Verified reviews from completed appointments</div>
                    </div>
                </div>
                <?php if (!empty($reviews)): ?>
                <div class="rev-desktop">
                    <?php foreach ($reviews_grouped as $group): ?>
                    <div class="rev-scroll reveal rd2">
                        <?php foreach ($group as $rev): ?>
                        <div class="rev-card">
                            <div class="rev-stars">
                                <?= str_repeat('★',(int)$rev['rating']) . str_repeat('☆',5-(int)$rev['rating']) ?>
                            </div>
                            <?php if ($rev['r_comment']): ?>
                            <div class="rev-text">"<?= e($rev['r_comment']) ?>"</div>
                            <?php endif; ?>
                            <div class="rev-author">
                                <div class="rev-avatar">
                                    <?php if ($rev['profile_photo']): ?>
                                    <img src="<?= profile_photo_url($rev['profile_photo']) ?>" alt="">
                                    <?php else: ?>
                                    <?= get_initials($rev['first_name'], $rev['last_name']) ?>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="rev-name">
                                        <?= e($rev['first_name']) ?> 
                                        <?= e(substr($rev['last_name'],0,1)) ?>.
                                    </div>
                                    <div class="rev-svc">
                                        <?= e($rev['service_name']) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="rev-mobile">
                    <div class="rev-scroll reveal rd2">
                        <?php foreach ($reviews as $rev): ?>
                        <div class="rev-card">
                            <div class="rev-stars">
                                <?= str_repeat('★',(int)$rev['rating']) . str_repeat('☆',5-(int)$rev['rating']) ?>
                            </div>
                            <?php if ($rev['r_comment']): ?>
                            <div class="rev-text">"<?= e($rev['r_comment']) ?>"</div>
                            <?php endif; ?>
                            <div class="rev-author">
                                <div class="rev-avatar">
                                    <?php if ($rev['profile_photo']): ?>
                                    <img src="<?= profile_photo_url($rev['profile_photo']) ?>" alt="">
                                    <?php else: ?>
                                    <?= get_initials($rev['first_name'], $rev['last_name']) ?>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="rev-name">
                                        <?= e($rev['first_name']) ?> 
                                        <?= e(substr($rev['last_name'],0,1)) ?>.
                                    </div>
                                    <div class="rev-svc">
                                        <?= e($rev['service_name']) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="text-center py-4 reveal rd2" style="color:var(--muted);">
                    <i class="bi bi-chat-heart" style="font-size:40px;display:block;margin-bottom:10px;color:var(--n200);"></i>
                    <p style="font-size:14px;">No reviews yet — be the first!</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!--LOCATION-->
    <section id="location">
        <div class="container">
            <div class="text-center mb-5 reveal">
                <span class="sec-tag">Find Us</span>
                <h2 class="sec-title">Visit Our Clinic</h2>
                <p class="sec-sub mx-auto">Conveniently located and easy to find.</p>
            </div>
            <div class="row g-4 align-items-start">
                <div class="col-lg-8 reveal">
                    <div class="map-wrap">
                        <?php if ($maps_embed): ?>
                            <iframe src="<?= e($maps_embed) ?>" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                        <?php else: ?>
                        <div class="text-center" style="color:var(--muted);">
                            <i class="bi bi-geo-alt-fill" style="font-size:44px;display:block;margin-bottom:10px;color:var(--n200);"></i>
                            <div style="font-size:13px;">Admin can set the Google Maps embed in Settings</div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-4 reveal rd1">
                    <div class="info-card">
                        <div class="info-row">
                            <div class="info-ico">
                                <i class="bi bi-geo-alt-fill"></i>
                            </div>
                            <div>
                                <div class="info-lbl">Address</div>
                                <div class="info-val">
                                    <?= e(get_setting('clinic_address','AGL Dental Point Clinic, Philippines')) ?>
                                </div>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-ico">
                                <i class="bi bi-telephone-fill"></i>
                            </div>
                            <div>
                                <div class="info-lbl">Phone</div>
                                <div class="info-val">
                                    <?= e(get_setting('clinic_phone','—')) ?>
                                </div>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-ico">
                                <i class="bi bi-envelope-fill"></i>
                            </div>
                            <div>
                                <div class="info-lbl">Email</div>
                                <div class="info-val">
                                    <?= e(get_setting('clinic_email','admin@agldentalpoint.com')) ?>
                                </div>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-ico">
                                <i class="bi bi-clock-fill"></i>
                            </div>
                            <div>
                                <div class="info-lbl">Hours</div>
                                <div class="info-val">
                                    Mon–Sat: <?= e(get_setting('clinic_open_time','09:30')) ?>–<?= e(get_setting('clinic_close_time','12:00')) ?><br>
                                    Sunday: Closed
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!--FOOTER-->
    <footer>
        <div class="container">
            <?php if (!empty($faqs)): ?>
            <div class="footer-faq reveal">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="text-center mb-4">
                            <h3 class="fh3">Frequently Asked Questions</h3>
                        </div>
                        <?php foreach ($faqs as $faq): ?>
                        <div class="ffaq-item">
                            <div class="ffaq-q" onclick="toggleHFaq(this)">
                                <?= e($faq['question']) ?>
                                <i class="bi bi-plus-circle"></i>
                            </div>
                            <div class="ffaq-a">
                                <?= e($faq['answer']) ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="row g-4 mb-4">
                <div class="col-lg-4">
                    <div class="footer-name">AGL Dental Point Clinic</div>
                    <div class="footer-tag">Your smile, our priority</div>
                    <p style="font-size:12px;line-height:1.7;margin-top:12px;">Professional dental care with easy online booking. Serving patients with quality and compassion.</p>
                </div>
                <div class="col-6 col-lg-2 offset-lg-2">
                    <div class="f-head">Navigate</div>
                    <a href="#services" class="f-link">Services</a>
                    <a href="#about" class="f-link">About</a>
                    <a href="#location" class="f-link">Location</a>
                </div>
                <div class="col-6 col-lg-2">
                    <div class="f-head">Account</div>
                    <a href="#" class="f-link" onclick="openModal('registerModal');return false;">Register</a>
                    <a href="#" class="f-link" onclick="openModal('loginModal');return false;">Log In</a>
                </div>
                <div class="col-lg-2">
                    <div class="f-head">Contact</div>
                    <span class="f-link" style="cursor:default;"><?= e(get_setting('clinic_phone','—')) ?></span>
                    <span class="f-link" style="cursor:default;"><?= e(get_setting('clinic_email','—')) ?></span>
                </div>
            </div>
            <hr style="border-color:rgba(255,255,255,.08);margin:24px 0;">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2" style="font-size:11px;color:rgba(255,255,255,.25);">
                <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</span>
                <span>Built with <i class="bi bi-heart-fill" style="color:#c0392b;font-size:9px;"></i> for healthier smiles.</span>
            </div>
        </div>
    </footer>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const AppConfig = {
    baseUrl: '<?= BASE_URL ?>',
    openModal: <?= $open_modal ? "'".e($open_modal)."'" : 'null' ?>,
    csrfToken: '<?= csrf_token() ?>'
};
</script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
