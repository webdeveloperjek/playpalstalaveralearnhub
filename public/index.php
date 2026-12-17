<?php
require dirname(__DIR__) . '/app.php';

$pages = PHP_SAPI === 'cli';
$assets = $pages ? 'public/assets/' : 'assets/';
$reservationLink = $pages ? '#reserve' : '?type=reservation#enquire';
$reservationEmail = 'jericyambot134@gmail.com';
$requestMethod = $pages ? 'GET' : $_SERVER['REQUEST_METHOD'];
if (!$pages) {
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(0, '/', '', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', true);
    session_start();
    if (!isset($_SESSION['token'])) {
        $_SESSION['token'] = bin2hex(function_exists('random_bytes') ? random_bytes(32) : openssl_random_pseudo_bytes(32));
    }
}

$programs = [
    'Parent–Infant' => ['13–23 months', 'First discoveries with a parent by their side, through music, movement and sensory play.', 'pink', 'heart'],
    'Toddler Pals' => ['23–34 months', 'Hands-on play, new words and little friendships for busy, curious toddlers.', 'yellow', 'shapes'],
    'Pre-Kindy Pals' => ['35–45 months', 'Stories, art and group play that help little learners find their confidence.', 'green', 'sun'],
    'Kinder Champ' => ['3–4½ years', 'Playful activities that build independence and help children get ready for school.', 'blue', 'book'],
];
$programOptions = array_merge(array_keys($programs), ['1-on-1 Tutorials']);
$form = ['kind' => 'enquiry', 'parent' => '', 'contact' => '', 'program' => '', 'message' => ''];
$errors = [];
$received = '';
if (!$pages && isset($_SESSION['received'])) {
    $received = $_SESSION['received'];
    unset($_SESSION['received']);
}

if ($requestMethod === 'POST') {
    foreach ($form as $field => $default) {
        $form[$field] = isset($_POST[$field]) && is_string($_POST[$field]) ? trim($_POST[$field]) : $default;
    }
    $token = isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
    $validToken = hash_equals($_SESSION['token'], $token);
    $validContact = filter_var($form['contact'], FILTER_VALIDATE_EMAIL)
        || (preg_match('/^\+?[0-9][0-9 ().-]+$/D', $form['contact'])
            && preg_match('/^[0-9]{7,15}$/D', preg_replace('/\D/', '', $form['contact'])));

    if (!$validToken || !empty($_POST['website'])) {
        $errors[] = 'Please reload this page and try again.';
    }
    if (!preg_match('//u', implode('', $form))) {
        $errors[] = 'Please use valid text in the form.';
    }
    if (!in_array($form['kind'], ['enquiry', 'reservation'], true)) {
        $errors[] = 'Choose an enquiry or reservation request.';
    }
    if ($form['parent'] === '' || strlen($form['parent']) > 120) {
        $errors[] = 'Enter your name using 120 characters or fewer.';
    }
    if (!$validContact || strlen($form['contact']) > 150) {
        $errors[] = 'Enter a valid email address or mobile number.';
    }
    if (($form['program'] !== '' || $form['kind'] === 'reservation') && !in_array($form['program'], $programOptions, true)) {
        $errors[] = 'Choose a program for your request.';
    }
    if (strlen($form['message']) > 1000) {
        $errors[] = 'Keep your message to 1,000 characters or fewer.';
    }
    if (!$errors) {
        try {
            $statement = requestStore()->prepare('INSERT INTO requests (token, kind, parent, contact, program, message)
                VALUES (:token, :kind, :parent, :contact, :program, :message)');
            $statement->execute($form + ['token' => $token]);
            unset($_SESSION['token']);
            $_SESSION['received'] = $form['kind'];
            header('Location: ./#enquire', true, 303);
            exit;
        } catch (Exception $exception) {
            error_log('Playpals request storage failed: ' . $exception->getCode());
            $errors[] = 'We couldn’t save your request. Please try again or contact us on Facebook.';
            http_response_code(503);
        }
    } else {
        http_response_code(422);
    }
}

$facebook = 'https://www.facebook.com/playtalaveralearnhub/';
$facebookVideos = $facebook . 'videos/';
$heroVideoFile = 'playpals-hero.mp4';
$hasHeroVideo = is_file(__DIR__ . '/assets/' . $heroVideoFile);
$directions = 'https://maps.app.goo.gl/C2c638EFMtYZgMuX7';
$manilaToday = new DateTimeImmutable('today', new DateTimeZone('Asia/Manila'));
$enrollmentCopy = !$pages && $manilaToday < new DateTimeImmutable('2027-04-01', new DateTimeZone('Asia/Manila'))
    ? 'Ask about January–March 2027 classes, Saturday Parent–Infant sessions and any current enrollment offers.'
    : 'Ask about upcoming classes, available schedules and current enrollment offers.';
$gallery = [
    ['painting', 'Little artists', 'Hands painting with bright colors'],
    ['storytime', 'Story time', 'A teacher reading a picture book with preschoolers'],
    ['building', 'Hands-on discovery', 'A child sorting colorful wooden shapes'],
];
$activities = [
    ['shapes', 'Explore with their hands', 'Sorting shapes, stacking blocks and experimenting with color give little hands plenty to try.', 'yellow'],
    ['book', 'Share a story', 'Picture books and simple conversations give children a chance to point, name things and share what they notice.', 'pink'],
    ['sun', 'Move and play together', 'Songs, movement and group play give little learners opportunities to join in and take turns.', 'green'],
];
$icons = [
    'heart' => '<path d="M20.8 5.8a5.1 5.1 0 0 0-7.2 0L12 7.4l-1.6-1.6a5.1 5.1 0 0 0-7.2 7.2L12 22l8.8-9a5.1 5.1 0 0 0 0-7.2Z"/>',
    'shapes' => '<rect x="3" y="12" width="8" height="8" rx="2"/><circle cx="17" cy="16" r="4"/><path d="m12 3 4 6H8z"/>',
    'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/>',
    'book' => '<path d="M12 6c-3-2-6-2.5-9-2v15c3-.5 6 0 9 2 3-2 6-2.5 9-2V4c-3-.5-6 0-9 2Zm0 0v15"/>',
    'pin' => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
    'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v5m10-5v5M3 10h18m-12 5 2 2 4-4"/>',
    'spark' => '<path d="M12 2l2.5 7.5L22 12l-7.5 2.5L12 22l-2.5-7.5L2 12l7.5-2.5L12 2Z"/>',
    'play' => '<path d="M8 5v14l11-7L8 5Z" fill="currentColor" stroke="none"/>',
];
function icon($name)
{
    global $icons;
    return '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $icons[$name] . '</svg>';
}
?>
<!doctype html>
<html lang="en-PH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Explore Playpals Talavera’s toddler and preschool programs, class activities, family updates and first-visit guide. Request a slot in La Torre, Talavera, Nueva Ecija.">
    <meta name="theme-color" content="#fff8ee">
    <title>Playpals Talavera Learning Hub</title>
    <link rel="icon" href="<?= $assets ?>playpals.webp" type="image/webp">
    <link rel="stylesheet" href="<?= $assets ?>site.css">
    <script src="<?= $assets ?>site.js" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
    <div class="wrap header-inner">
        <a href="./" class="brand" aria-label="Playpals Talavera Learning Hub home"><img src="<?= $assets ?>playpals.webp" width="421" height="216" alt="Playpals Talavera Learning Hub"></a>
        <button class="menu" type="button" aria-expanded="false" aria-controls="navigation" hidden>Menu <span aria-hidden="true">☰</span></button>
        <nav id="navigation" aria-label="Main navigation">
            <a href="#programs">Programs</a><a href="#activities">Activities</a><a href="#gallery">Gallery</a><a href="#offers">Offers</a><a href="#visit">Visit us</a>
            <a class="button primary nav-cta" href="#enquire" data-kind="enquiry">Enquire now <span aria-hidden="true">↗</span></a>
        </nav>
    </div>
</header>
<main id="main">
    <section class="hero" aria-labelledby="hero-title">
        <div class="wrap hero-inner">
            <div class="hero-copy">
                <p class="eyebrow location"><?= icon('pin') ?> La Torre, Talavera · Nueva Ecija</p>
                <h1 id="hero-title">Little steps.<br><span>Big discoveries<span class="period">.</span></span></h1>
                <p class="hero-description">A joyful first learning space for toddlers and preschoolers. Come play, make friends and grow with us at Playpals Talavera.</p>
                <div class="actions">
                    <a class="button primary" href="#programs">Explore programs <span aria-hidden="true">→</span></a>
                    <a class="button outline" href="<?= $reservationLink ?>" data-kind="reservation">Request a slot</a>
                </div>
            </div>
            <div class="hero-visual">
                <span class="hero-spark" aria-hidden="true">✦</span>
                <div class="hero-photo"><img src="<?= $assets ?>hero.webp" width="768" height="512" fetchpriority="high" alt="Illustrative scene of two young children playing with wooden rainbow blocks"></div>
                <?php if ($hasHeroVideo): ?>
                <a class="video-trigger" href="<?= $assets . $heroVideoFile ?>" data-video>
                    <span class="video-icon"><?= icon('play') ?></span>
                    <strong>Watch Playpals in action</strong>
                </a>
                <?php else: ?>
                <a class="video-trigger" href="<?= escape($facebookVideos) ?>">
                    <span class="video-icon"><?= icon('play') ?></span>
                    <strong>Playpals on Facebook ↗</strong>
                </a>
                <?php endif; ?>
                <span class="hero-dots" aria-hidden="true">•••</span>
            </div>
        </div>
    </section>
    <?php if ($hasHeroVideo): ?>
    <dialog class="lightbox video-dialog" id="play-preview" aria-labelledby="video-title">
        <div class="video-dialog-header">
            <h2 id="video-title">Playpals in action</h2>
            <form method="dialog"><button aria-label="Close video">×</button></form>
        </div>
        <video controls playsinline muted preload="none" width="768" height="432" poster="<?= $assets ?>hero.webp" aria-label="Video from Playpals Talavera Learning Hub"></video>
    </dialog>
    <?php endif; ?>
    <div class="features">
        <ul class="wrap">
            <li><span><?= icon('shapes') ?></span> Play-based learning</li>
            <li><span><?= icon('heart') ?></span> Parent–infant classes</li>
            <li><span><?= icon('book') ?></span> One-on-one tutorials</li>
        </ul>
    </div>
    <section class="section wrap" id="programs" aria-labelledby="programs-title">
        <div class="section-heading">
            <p class="eyebrow">Our programs</p>
            <h2 id="programs-title">Find your little one’s fit.</h2>
            <p>From first discoveries with a parent to getting ready for school.</p>
        </div>
        <div class="programs">
            <?php foreach ($programs as $name => $program): ?>
            <article class="program <?= escape($program[2]) ?>">
                <span class="program-icon"><?= icon($program[3]) ?></span>
                <p class="age"><?= escape($program[0]) ?></p>
                <h3><?= escape($name) ?></h3>
                <p><?= escape($program[1]) ?></p>
                <a href="<?= $pages ? '' : '?program=' . rawurlencode($name) ?>#enquire" data-kind="enquiry" data-program="<?= escape($name) ?>">Ask about this class <span aria-hidden="true">→</span></a>
            </article>
            <?php endforeach; ?>
        </div>
        <div class="tutorial"><span class="program-icon"><?= icon('book') ?></span><div><h3>One-on-one tutorials</h3><p>Personalized support with reading, writing, maths and foundational skills.</p></div><a href="<?= $pages ? '' : '?program=1-on-1%20Tutorials' ?>#enquire" data-kind="enquiry" data-program="1-on-1 Tutorials">Ask about tutorials <span aria-hidden="true">→</span></a></div>
    </section>
    <section class="section activity-section" id="activities" aria-labelledby="activities-title">
        <div class="wrap">
            <div class="activity-panel">
                <div class="activity-intro">
                    <p class="eyebrow">Class activities</p>
                    <h2 id="activities-title">What play looks like.</h2>
                    <p>Activities vary by program and age. Here are a few ways little learners can explore at Playpals.</p>
                    <a href="#journal">Read the Playpals journal <span aria-hidden="true">↓</span></a>
                </div>
                <div class="activity-list">
                    <?php foreach ($activities as $activity): ?>
                    <article class="activity <?= escape($activity[3]) ?>">
                        <span class="program-icon"><?= icon($activity[0]) ?></span>
                        <div><h3><?= escape($activity[1]) ?></h3><p><?= escape($activity[2]) ?></p></div>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
    <section class="section gallery-section" id="gallery" aria-labelledby="gallery-title">
        <div class="wrap">
            <div class="section-heading"><p class="eyebrow">Gallery</p><h2 id="gallery-title">A little look at play.</h2><p>Illustrative images of the kinds of activities little learners can explore.</p></div>
            <div class="gallery-grid">
                <?php foreach ($gallery as $photo): ?>
                <a class="gallery-card" href="<?= $assets . escape($photo[0]) ?>.webp" data-photo="<?= escape($photo[1]) ?>"><img src="<?= $assets . escape($photo[0]) ?>.webp" alt="<?= escape($photo[2]) ?>" width="768" height="512" loading="lazy"><span><?= escape($photo[1]) ?> <span aria-hidden="true">↗</span></span></a>
                <?php endforeach; ?>
            </div>
            <p class="gallery-link"><a href="<?= escape($facebook) ?>">See real moments on Facebook <span aria-hidden="true">↗</span></a></p>
            <dialog class="lightbox" aria-labelledby="photo-caption"><form method="dialog"><button aria-label="Close photo">×</button></form><img alt=""><p id="photo-caption"></p></dialog>
        </div>
    </section>
    <section class="section wrap journal" id="journal" aria-labelledby="journal-title">
        <div class="editorial-heading">
            <div><p class="eyebrow">The Playpals journal</p><h2 id="journal-title">From our playroom to yours.</h2><p>Class updates, moments from the hub, and simple play ideas to try at home.</p></div>
            <a href="<?= escape($facebook) ?>">More on Facebook <span aria-hidden="true">↗</span></a>
        </div>
        <div class="journal-grid">
            <article class="journal-card">
                <figure class="journal-photo">
                    <img src="<?= $assets ?>storytime.webp" alt="" width="768" height="512" loading="lazy" decoding="async">
                    <figcaption>Illustration</figcaption>
                </figure>
                <div class="journal-body">
                    <p class="eyebrow">Classroom moments · November 2026</p>
                    <h3>Little storytellers at Book Week</h3>
                    <p>Playpals invited children to bring a favorite book, share a story moment and dress up as a character.</p>
                    <details class="read-more"><summary>Read about Book Week</summary>
                        <p>The November announcement set aside November 16 for Toddler Class and November 17 for Pre-Kindy and Kinder Champ. The activity gave each group its own day to share favorite stories.</p>
                        <p>Try the theme at home by letting your child choose the book. Pause on a favorite page and ask them to show you what they like about it.</p>
                    </details>
                </div>
            </article>
            <div class="journal-stack">
                <article class="journal-card journal-note pink">
                    <div class="journal-body">
                        <p class="eyebrow">Class update</p><h3>Saturday play with a parent</h3>
                        <p>Playpals announced Saturday Parent–Infant sessions starting January 2027.</p>
                        <details class="read-more"><summary>Read the class update</summary>
                            <p>The Saturday announcement lists ages 15–23 months and multiple time slots. A parent joins their child for activities such as music, movement and sensory play.</p>
                            <p>Ask the hub to confirm the current schedule and which session fits your little one’s age.</p>
                        </details>
                    </div>
                </article>
                <article class="journal-card journal-note green">
                    <div class="journal-body">
                        <p class="eyebrow">Play at home</p><h3>Sort, stack and start again</h3>
                        <p>Turn a handful of big blocks or stacking cups into a short game you can play together.</p>
                        <details class="read-more"><summary>Try the stacking game</summary>
                            <p>Use large, age-appropriate pieces and sit with your child. Start by making a two-piece stack, then take turns adding a piece. If the tower tips over, build it again or sort the pieces by color.</p>
                        </details>
                    </div>
                </article>
            </div>
        </div>
    </section>
    <section class="section wrap offers" id="offers" aria-labelledby="offers-title">
        <div class="offer-banner">
            <div><p class="eyebrow">Offers &amp; enrollment</p><h2 id="offers-title">Make room for a new adventure.</h2><p><?= escape($enrollmentCopy) ?></p><a class="button dark" href="<?= $reservationLink ?>" data-kind="reservation">Request a slot <span aria-hidden="true">→</span></a></div>
            <div class="offer-art" aria-hidden="true"><span>✦</span><?= icon('calendar') ?><span>✦</span></div>
        </div>
    </section>
    <section class="section faq-section" id="faq" aria-labelledby="faq-title">
        <div class="wrap faq-grid">
            <div>
                <p class="eyebrow">For parents</p><h2 id="faq-title">Planning your first visit?</h2>
                <p>Here’s what to know when choosing a class or asking about a slot.</p>
                <a class="button outline" href="#visit">Find the hub <span aria-hidden="true">↓</span></a>
            </div>
            <div class="faq-list">
                <details><summary>Which program fits my child’s age?</summary><p>Start with the age ranges in <a href="#programs">our program guide</a>. If your child is between groups, ask the hub which class and schedule they recommend.</p></details>
                <details><summary>Can I join the class with my child?</summary><p>In Parent–Infant sessions, a parent joins their little one for activities. Ask Playpals how drop-off or parent participation works for the other programs.</p></details>
                <details><summary>What happens after I request a slot?</summary><p>The team replies to confirm availability and share the next steps. You can include a preferred day or time in your request.</p></details>
                <details><summary>Where is the hub and when can we visit?</summary><p>Playpals is in La Torre, Talavera, Nueva Ecija, near Mini Mart. The hub lists visiting hours of Monday–Friday, 8:00 am to 4:30 pm. <a href="<?= escape($directions) ?>">Get directions</a>.</p></details>
            </div>
        </div>
    </section>
    <?php
    if (!$pages && $requestMethod === 'GET') {
        if (isset($_GET['type']) && $_GET['type'] === 'reservation') {
            $form['kind'] = 'reservation';
        }
        if (isset($_GET['program']) && in_array($_GET['program'], $programOptions, true)) {
            $form['program'] = $_GET['program'];
        }
    }
    ?>
    <section class="section contact-section" id="enquire" aria-labelledby="enquiry-title">
        <div class="wrap contact-grid">
            <div class="contact-copy">
                <p class="eyebrow">Get in touch</p><h2 id="enquiry-title">Let’s meet your little pal.</h2><p>Tell us what you’re looking for and we’ll help you find the right class or check available slots.</p>
                <div class="visit" id="visit">
                    <h3>Visit the hub</h3><p>La Torre, Talavera, Nueva Ecija<br>Landmark: Mini Mart</p><p>Monday–Friday, 8:00 am–4:30 pm<br><a href="tel:+639462634108">0946 263 4108</a></p>
                    <div class="visit-links"><a href="<?= escape($directions) ?>">Get directions ↗</a><a href="<?= escape($facebook) ?>">Facebook ↗</a></div>
                </div>
            </div>
            <?php if ($pages): ?>
            <form class="enquiry-form" id="reserve" tabindex="-1" aria-labelledby="reservation-title" aria-describedby="reservation-note" action="https://formsubmit.co/<?= escape($reservationEmail) ?>" method="post">
                <h3 id="reservation-title">Request a slot</h3>
                <input type="hidden" name="_subject" value="New Playpals reservation request">
                <input type="hidden" name="_template" value="table">
                <input type="hidden" name="_url" value="https://webdeveloperjek.github.io/playpalstalaveralearnhub/">
                <div hidden><label>Leave blank <input name="_honey" autocomplete="off" tabindex="-1"></label></div>
                <div class="name-row">
                    <label>Parent or guardian name <input name="guardian" autocomplete="name" maxlength="120" required></label>
                    <label>Email address <input type="email" name="email" autocomplete="email" maxlength="150" required></label>
                </div>
                <label>Program
                    <select name="program" required>
                        <option value="">Choose a program</option>
                        <?php foreach ($programOptions as $option): ?><option><?= escape($option) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label><span>Preferred day or time <span class="optional">(optional)</span></span><input name="preferred_schedule" maxlength="120"></label>
                <p class="form-note" id="reservation-note">FormSubmit emails your request to Playpals. The hub will reply to confirm availability.</p>
                <button class="button primary" type="submit">Send reservation request <span aria-hidden="true">→</span></button>
            </form>
            <?php else: ?>
            <form class="enquiry-form" action="./#enquire" method="post">
                <?php if ($received): ?><p class="notice" role="status"><?= $received === 'reservation' ? 'Your reservation request was received. The team will be in touch to confirm availability.' : 'Your enquiry was received. The team will get back to you using the contact details you provided.' ?></p><?php endif; ?>
                <?php if ($errors): ?><div class="notice error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <input type="hidden" name="token" value="<?= escape($_SESSION['token']) ?>">
                <div hidden><label>Leave blank <input name="website" autocomplete="off" tabindex="-1"></label></div>
                <label>How can we help?
                    <select name="kind" id="request-kind">
                        <option value="enquiry" <?= $form['kind'] === 'enquiry' ? 'selected' : '' ?>>Make an enquiry</option>
                        <option value="reservation" <?= $form['kind'] === 'reservation' ? 'selected' : '' ?>>Request a reservation</option>
                    </select>
                </label>
                <div class="name-row">
                    <label>Parent or guardian name <input name="parent" autocomplete="name" maxlength="120" value="<?= escape($form['parent']) ?>" required></label>
                    <label>Email or mobile number <input name="contact" maxlength="150" value="<?= escape($form['contact']) ?>" required></label>
                </div>
                <label>Program
                    <select name="program" id="request-program">
                        <option value="">Help me choose</option>
                        <?php foreach ($programOptions as $option): ?><option <?= $form['program'] === $option ? 'selected' : '' ?>><?= escape($option) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label><span>Anything you’d like to ask? <span class="optional">(optional)</span></span><textarea name="message" rows="3" maxlength="1000"><?= escape($form['message']) ?></textarea></label>
                <p class="form-note">We’ll use your contact details to reply. The hub confirms all reservations directly.</p>
                <button class="button primary" type="submit">Send request <span aria-hidden="true">→</span></button>
            </form>
            <?php endif; ?>
        </div>
    </section>
</main>
<footer class="footer"><div class="wrap footer-inner"><img src="<?= $assets ?>playpals.webp" alt="" width="421" height="216" loading="lazy"><p>© <?= date('Y') ?> Playpals Talavera Learning Hub</p><div class="footer-links"><a href="#journal">Journal</a><a href="#faq">Parent FAQs</a><a href="<?= escape($facebook) ?>">Facebook ↗</a></div></div></footer>
</body>
</html>
