<?php
declare(strict_types=1);

$doctors = [];
$departments = [];
$directoryUnavailable = !is_file(__DIR__ . '/db.php');
if (!$directoryUnavailable) {
    require __DIR__ . '/db.php';
    try {
        $doctors = mysqli_fetch_all(mysqli_query($conn,
            'SELECT d.FirstName, d.LastName, d.Specialization, dep.DepartmentName
             FROM doctor AS d JOIN department AS dep ON dep.DepartmentID = d.DepartmentID
             ORDER BY d.FirstName, d.LastName, d.DoctorID'), MYSQLI_ASSOC);
        $departments = mysqli_fetch_all(mysqli_query($conn,
            'SELECT DepartmentName, Location, Phone FROM department ORDER BY DepartmentName'), MYSQLI_ASSOC);
    } catch (mysqli_sql_exception $error) {
        error_log($error->getMessage());
        $directoryUnavailable = true;
    }
}

function publicHomeEscape(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hospital Management System</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700&amp;family=Titillium+Web:wght@400;600;700&amp;display=swap">
    <?php if (is_file(__DIR__ . '/hospital-favicon.jpeg')): ?>
        <link rel="icon" href="hospital-favicon.jpeg" type="image/jpeg">
    <?php endif; ?>
    <style>
        :root {
            color-scheme: light;
            --ink: #183c40;
            --teal: #075e60;
            --mint: #e4f3ec;
            --peach: #ffbc93;
            --paper: #fffefb;
            --line: #cbdcd5;
            --muted: #496765;
            --page: #edf5ef;
        }
        [data-bs-theme="dark"] {
            color-scheme: dark;
            --ink: #e5f5ef;
            --teal: #a8e7d7;
            --mint: #254a46;
            --paper: #182f32;
            --line: #365854;
            --muted: #bed6ce;
            --page: #102629;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--page); color: var(--ink); font: 400 1.0625rem/1.5 "Titillium Web", system-ui, sans-serif; }
        h1, h2 { margin: 0; font-family: Oswald, "Arial Narrow", system-ui, sans-serif; font-weight: 600; }
        h3, p { margin: 0; }
        a { color: inherit; }
        button, input { font: inherit; }
        button { cursor: pointer; }
        :focus-visible { outline: 3px solid #cf8157; outline-offset: 4px; }
        [hidden] { display: none !important; }
        .wrap { width: min(91%, 85rem); margin-inline: auto; }
        .top { background: var(--paper); border-bottom: 1px solid var(--line); }
        .top .wrap, .top nav, .brand { display: flex; align-items: center; gap: 1.1rem; }
        .top .wrap { justify-content: space-between; min-height: 4.8rem; padding-block: .7rem; flex-wrap: wrap; }
        .top nav { flex-wrap: wrap; gap: .65rem 1.2rem; }
        .top nav a, .brand { text-decoration: none; font-weight: 700; }
        .top nav a:hover { text-decoration: underline; }
        .brand-name { display: block; font-size: 1.35rem; line-height: 1.05; }
        .brand small { color: var(--muted); font-size: .85rem; }
        .button { display: inline-flex; border: 1px solid transparent; align-items: center; padding: .58rem .95rem; border-radius: .65rem; font-weight: 700; text-decoration: none; }
        .login { background: #075e60; color: #fff; }
        [data-bs-theme="dark"] .login { background: var(--peach); color: #183c40; }
        .mode { background: transparent; color: var(--ink); border-color: var(--line); padding: .35rem .65rem; }
        .hero { background: radial-gradient(ellipse at 78% 30%, #24625a, transparent 66%), #103f43; color: #f6fff9; }
        .hero .wrap { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.12fr); gap: clamp(2rem, 6vw, 6rem); align-items: center; padding-block: clamp(3.5rem, 8vw, 7.25rem); }
        .hero h1 { font-size: clamp(3rem, 7vw, 6.1rem); line-height: 1.02; }
        .hero h1 span { display: block; color: var(--peach); }
        .hero p { max-width: 29rem; margin-block: 1.35rem; color: #e0f1ea; font-size: clamp(1.08rem, 1.5vw, 1.35rem); }
        .explore { background: #fffefb; color: #075e60; }
        .identity {
            display: grid;
            place-items: center;
            position: relative;
            isolation: isolate;
            min-height: clamp(15rem, 29vw, 22rem);
        }
        .logo-tile {
            display: grid;
            place-items: center;
            position: relative;
            isolation: isolate;
            width: 2.7rem;
            aspect-ratio: 1;
            overflow: hidden;
            flex: 0 0 auto;
            border-radius: .8rem;
            background: #fff;
        }
        .logo-tile img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: contain;
            transform: scale(1.95);
        }
        .identity-logo {
            width: clamp(7rem, 15vw, 11rem);
            border-radius: 27%;
            box-shadow: 0 1.25rem 3rem #03272c77;
            animation: identity-float 5s ease-in-out infinite;
        }
        .identity-ring {
            position: absolute;
            z-index: -1;
            width: clamp(11rem, 25vw, 19rem);
            max-width: 95%;
            aspect-ratio: 1;
            border: 1px solid #a5e6ce66;
            border-radius: 43%;
            transform: rotate(18deg);
        }
        .identity-ring--outer {
            width: clamp(14rem, 33vw, 25rem);
            border-color: #ffbc9366;
            transform: rotate(-15deg);
        }
        @keyframes identity-float {
            50% { transform: translateY(-.55rem); }
        }
        @media (prefers-reduced-motion: reduce) {
            .identity-logo { animation: none; }
        }
        .section { padding-block: 2.3rem; }
        .section:last-child { padding-bottom: 3.5rem; }
        .section-head { display: flex; flex-wrap: wrap; align-items: end; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem; }
        .section h2 { font-size: clamp(1.8rem, 3.3vw, 2.55rem); }
        .section p { color: var(--muted); }
        .search { display: grid; gap: .2rem; width: min(100%, 19rem); font-weight: 600; }
        .search input { width: 100%; background: var(--paper); color: var(--ink); border: 1px solid var(--line); border-radius: .75rem; padding: .65rem .8rem; }
        .grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .9rem; }
        .card { overflow-wrap: anywhere; background: var(--paper); border: 1px solid var(--line); border-radius: 1.1rem; padding: 1.15rem; transition: border-color .2s, transform .2s; }
        .card:hover { border-color: var(--teal); transform: translateY(-3px); }
        .card h3 { font-size: 1.17rem; line-height: 1.25; }
        .card p { margin-top: .3rem; }
        .initials, .tag { display: inline-block; background: var(--mint); color: var(--teal); font-weight: 700; }
        .initials { padding: .55rem .7rem; border-radius: .65rem; margin-bottom: .65rem; }
        .tag { margin-top: .55rem; border-radius: 1rem; padding: .12rem .55rem; font-size: .85rem; }
        .phone { display: inline-block; margin-top: .45rem; color: var(--teal); font-weight: 600; }
        .notice { margin-top: .65rem; }
        footer { background: #103f43; color: #f6fff9; text-align: center; padding: 1rem; }
        @media (max-width: 1050px) { .grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 700px) {
            .hero .wrap { grid-template-columns: 1fr; }
            .grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 420px) { .grid { grid-template-columns: 1fr; } }
        @media (prefers-reduced-motion: reduce) { .card { transition: none; } .card:hover { transform: none; } }
    </style>
</head>
<body>
<header class="top">
    <div class="wrap">
        <a class="brand" href="index.php">
            <span class="logo-tile"><img src="hospital-logo.jpg" alt="" width="490" height="490"></span>
            <span class="brand-name">Hospital Management System</span>
        </a>
        <nav aria-label="Main navigation">
            <a href="#doctors">Our Doctors</a>
            <a href="#departments">Departments</a>
            <button class="button mode" type="button" data-theme-toggle hidden><span data-theme-label>Dark mode</span></button>
            <a class="button login" href="login.php">Staff Login</a>
        </nav>
    </div>
</header>

<main>
    <section class="hero" aria-labelledby="hero-title">
        <div class="wrap">
            <div>
                <h1 id="hero-title">Find a doctor<span> or department</span></h1>
                <p>Find our doctors, explore specialties and contact hospital departments.</p>
                <a class="button explore" href="#doctors">Explore our doctors</a>
            </div>
            <div class="identity" aria-hidden="true">
                <span class="identity-ring"></span>
                <span class="identity-ring identity-ring--outer"></span>
                <span class="logo-tile identity-logo">
                    <img src="hospital-logo.jpg" alt="" width="490" height="490">
                </span>
            </div>
        </div>
    </section>

    <section class="section wrap" id="doctors" aria-labelledby="doctors-title">
        <div class="section-head">
            <div>
                <h2 id="doctors-title">Our Doctors</h2>
                <p>Meet our medical team.</p>
            </div>
            <?php if ($doctors): ?>
                <label class="search" id="doctor-search" hidden>Search doctors
                    <input id="doctor-query" type="search" placeholder="Name, specialty or department">
                </label>
            <?php endif; ?>
        </div>
        <div class="grid" id="doctor-grid">
            <?php foreach ($doctors as $doctor):
                $name = trim($doctor['FirstName'] . ' ' . $doctor['LastName']);
                $initials = strtoupper(
                    preg_match('/^./u', trim($doctor['FirstName']), $first) ? $first[0] : ''
                ) . strtoupper(
                    preg_match('/^./u', trim($doctor['LastName']), $last) ? $last[0] : ''
                );
            ?>
                <article class="card">
                    <span class="initials" aria-hidden="true"><?= publicHomeEscape($initials) ?></span>
                    <h3>Dr. <?= publicHomeEscape($name) ?></h3>
                    <p><?= publicHomeEscape($doctor['Specialization']) ?></p>
                    <span class="tag"><?= publicHomeEscape($doctor['DepartmentName']) ?></span>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="notice" id="doctor-results" role="status" <?= $doctors ? 'hidden' : '' ?>>
            <?= $directoryUnavailable ? 'The directory is currently unavailable.' : 'No doctors are listed yet.' ?>
        </p>
    </section>

    <section class="section wrap" id="departments" aria-labelledby="departments-title">
        <div class="section-head">
            <div>
                <h2 id="departments-title">Hospital Departments</h2>
                <p>Contact the department you need.</p>
            </div>
        </div>
        <div class="grid">
            <?php foreach ($departments as $department):
                $phone = $department['Phone'] ?? '';
                $phoneLink = preg_replace('/[^0-9+]/', '', $phone);
            ?>
                <article class="card">
                    <h3><?= publicHomeEscape($department['DepartmentName']) ?></h3>
                    <?php if (!empty($department['Location'])): ?>
                        <p><?= publicHomeEscape($department['Location']) ?></p>
                    <?php endif; ?>
                    <?php if (preg_match('/^\+?[0-9]+$/D', $phoneLink)): ?>
                        <a class="phone" href="tel:<?= publicHomeEscape($phoneLink) ?>"><?= publicHomeEscape($phone) ?></a>
                    <?php elseif ($phone !== ''): ?>
                        <p><?= publicHomeEscape($phone) ?></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if (!$departments): ?>
            <p><?= $directoryUnavailable ? 'Department details are currently unavailable.' : 'No departments are listed yet.' ?></p>
        <?php endif; ?>
    </section>
</main>

<footer>Hospital Management System</footer>
<script>
    const query = document.querySelector('#doctor-query');
    if (query) {
        const cards = [...document.querySelectorAll('#doctor-grid .card')];
        const notice = document.querySelector('#doctor-results');
        document.querySelector('#doctor-search').hidden = false;
        query.addEventListener('input', () => {
            const keyword = query.value.trim().toLowerCase();
            let matches = 0;
            for (const card of cards) {
                card.hidden = !card.textContent.toLowerCase().includes(keyword);
                if (!card.hidden) matches++;
            }
            notice.textContent = matches ? `${matches} doctors found.` : 'No doctors match your search.';
            notice.hidden = keyword === '';
        });
    }

</script>
</body>
</html>
