<?php
// guestbook.php
session_start();

/* ---- Reset guestbook ---- */
if (isset($_GET['reset'])) {
    unset($_SESSION['messages']);
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

/* ---- Initialize session ---- */
if (!isset($_SESSION['messages'])) {
    $_SESSION['messages'] = [];
}

/* ---- Handle POST ---- */
$errors = ['name' => '', 'message' => ''];
$old    = ['name' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // PHP 5.6-safe: use isset(...) ? ... : ...
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $msg  = isset($_POST['message']) ? trim($_POST['message']) : '';

    // validation
    if ($name === '' || !preg_match('/^[\pL ]+$/u', $name)) {
        $errors['name'] = 'Name is required and must contain only letters/spaces.';
    }
    if ($msg === '') {
        $errors['message'] = 'Message is required.';
    } elseif (mb_strlen($msg, 'UTF-8') > 280) {
        $errors['message'] = 'Message must be 280 characters or less.';
    }

    if ($errors['name'] === '' && $errors['message'] === '') {
        $_SESSION['messages'][] = [
            'name'    => $name,
            'message' => $msg,
            'time'    => date('Y-m-d H:i')
        ];
        // redirect (PRG) and show filtered view
        header('Location: ' . $_SERVER['PHP_SELF'] . '?user=' . urlencode($name) . '&added=1');
        exit;
    } else {
        $old['name']    = $name;
        $old['message'] = $msg;
    }
}

/* ---- Filter via GET ---- */
$filterUser = isset($_GET['user']) ? trim($_GET['user']) : '';
$added      = isset($_GET['added']);

/* ---- Build user list for filter chips ---- */
$users = [];
foreach ($_SESSION['messages'] as $m) {
    $users[$m['name']] = true;
}
$users = array_keys($users);

/* Helper to get initial (fallback if mbstring is missing) */
function initial_of($name) {
    if (function_exists('mb_substr') && function_exists('mb_strtoupper')) {
        $c = mb_substr($name, 0, 1, 'UTF-8');
        return mb_strtoupper($c, 'UTF-8');
    }
    return strtoupper(substr($name, 0, 1));
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Simple Guestbook</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root{
      --bg1:#f8fbff; --bg2:#eef2ff;
      --card:rgba(14,27,62,.95); --card-border:rgba(255,255,255,.08);
      --text:#0b1222; --muted:#6b7280;
      --accent1:#6C63FF; --accent2:#22D3EE;
      --chip-outline:rgba(108,99,255,.35);
    }
    body{min-height:100vh;background:linear-gradient(180deg,var(--bg1),var(--bg2));color:var(--text);font-family:system-ui,-apple-system,'Segoe UI',Roboto,Inter,Arial,sans-serif}
    .page-title{font-weight:800;letter-spacing:.2px}
    .card{background:var(--card);color:#fff;border-radius:16px;border:1px solid var(--card-border);box-shadow:0 10px 24px rgba(14,27,62,.2);backdrop-filter:blur(6px)}
    .form-control,textarea{background:rgba(255,255,255,.95);border:1px solid #e5e7eb;color:#0f172a}
    .form-control::placeholder{color:#9ca3af}
    .form-control:focus,textarea:focus{border-color:#6C63FF;box-shadow:0 0 0 .2rem rgba(108,99,255,.15)}
    .card .form-text{color:#fff !important;opacity:.8}
    .invalid-feedback{color:#ff7b7b}
    .btn-gradient{background-image:linear-gradient(90deg,#6C63FF,#22D3EE);border:none;color:#fff;font-weight:700;transition:transform .08s ease,filter .18s ease}
    .btn-gradient:hover{filter:brightness(1.05);transform:translateY(-1px)}
    .btn-outline-acc{border:1px solid var(--chip-outline);color:#6C63FF;background:transparent}
    .btn-outline-acc:hover{border-color:#6C63FF;color:#fff;background-image:linear-gradient(90deg,#6C63FF,#22D3EE)}
    .chip{display:inline-block;padding:.35rem .7rem;border-radius:999px;font-size:.8rem;border:1px solid var(--chip-outline);color:#6C63FF;background:#fff;text-decoration:none}
    .chip+.chip{margin-left:.35rem}
    .chip:hover{border-color:#6C63FF}
    .chip.active{color:#fff;border-color:transparent;background-image:linear-gradient(90deg,#6C63FF,#22D3EE)}
    .card .chip{color:#fff;background:transparent;border-color:rgba(255,255,255,.35)}
    .card .chip:hover{border-color:#fff}
    .card .chip.active{border-color:transparent;background-image:linear-gradient(90deg,#6C63FF,#22D3EE)}
    .msg-avatar{width:38px;height:38px;border-radius:50%;background-image:linear-gradient(135deg,#22D3EE,#6C63FF);color:#081230;display:flex;align-items:center;justify-content:center;font-weight:800;letter-spacing:.5px;margin-right:.6rem;flex:none;box-shadow:0 2px 10px rgba(34,211,238,.35)}
    .msg-text{white-space:pre-wrap}
    .section-title{position:relative;display:inline-block;padding-bottom:.25rem}
    .section-title::after{content:"";position:absolute;left:0;right:0;bottom:0;height:3px;border-radius:2px;background-image:linear-gradient(90deg,#6C63FF,#22D3EE);opacity:.6}
    .alert{background:#fff;border:1px solid rgba(108,99,255,.25);color:var(--text)}
    .card a{color:#fff}
  </style>
</head>
<body>
<div class="container py-5">
  <div class="row justify-content-center g-4">
    <div class="col-12 col-lg-8">
      <div class="d-flex align-items-center justify-content-between">
        <h1 class="page-title mb-3">Guestbook</h1>
        <a class="btn btn-sm btn-outline-acc" href="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>?reset=1">Reset</a>
      </div>

      <?php if ($added): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          ✅ Message added successfully.
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="card shadow-sm mb-4">
        <div class="card-body p-4">
          <form method="post" novalidate>
            <div class="mb-3">
              <input type="text" name="name" placeholder="Your Name"
                     value="<?= htmlspecialchars($old['name'] ?: ($filterUser ?: '')) ?>"
                     class="form-control <?= $errors['name'] ? 'is-invalid' : '' ?>" required>
              <?php if ($errors['name']): ?>
                <div class="invalid-feedback"><?= htmlspecialchars($errors['name']) ?></div>
              <?php endif; ?>
            </div>

            <div class="mb-2">
              <textarea name="message" rows="3" placeholder="Your Message"
                        class="form-control <?= $errors['message'] ? 'is-invalid' : '' ?>" required><?= htmlspecialchars($old['message']) ?></textarea>
              <?php if ($errors['message']): ?>
                <div class="invalid-feedback"><?= htmlspecialchars($errors['message']) ?></div>
              <?php endif; ?>
              <div class="form-text">Max 280 characters.</div>
            </div>

            <button class="btn btn-gradient w-100">Submit</button>
          </form>
        </div>
      </div>

      <h3 class="section-title mb-3">Messages</h3>

      <div class="mb-3">
        <a class="chip <?= $filterUser === '' ? 'active' : '' ?>"
           href="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">All</a>
        <?php foreach ($users as $u): ?>
          <a class="chip <?= $filterUser === $u ? 'active' : '' ?>"
             href="<?= htmlspecialchars($_SERVER['PHP_SELF'].'?user='.urlencode($u)) ?>">
            <?= htmlspecialchars($u) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <?php
        $shown = 0;
        foreach (array_reverse($_SESSION['messages']) as $m):
          if ($filterUser && strcasecmp($m['name'], $filterUser) !== 0) continue;
          $shown++;
          $initial = initial_of($m['name']);
      ?>
        <div class="card shadow-sm mb-3">
          <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
              <div class="d-flex align-items-center">
                <div class="msg-avatar"><?= htmlspecialchars($initial) ?></div>
                <div>
                  <div class="fw-bold"><?= htmlspecialchars($m['name']) ?></div>
                  <span class="chip" style="padding:.2rem .5rem; font-size:.72rem;">via SESSION</span>
                </div>
              </div>
              <small class="text-white-50"><?= htmlspecialchars(isset($m['time']) ? $m['time'] : '') ?></small>
            </div>

            <div class="msg-text mt-3"><?= htmlspecialchars($m['message']) ?></div>

            <div class="mt-3">
              <a class="chip active" style="font-size:.78rem;"
                 href="<?= htmlspecialchars($_SERVER['PHP_SELF'].'?user='.urlencode($m['name'])) ?>">
                 View only <?= htmlspecialchars($m['name']) ?> (GET)
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if ($shown === 0): ?>
        <div class="alert">
          <?= $filterUser ? 'No messages for this user yet.' : 'No messages yet. Be the first to post!' ?>
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
