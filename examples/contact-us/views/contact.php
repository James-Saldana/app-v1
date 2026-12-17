<?php $status = flash('status'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(isset($title) ? $title : 'Contact Us') ?></title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: #f4f5f7;
            color: #1c2024;
        }
        main { width: 100%; max-width: 34rem; background: #fff; border-radius: 12px; padding: 2rem; box-shadow: 0 12px 32px rgba(15, 23, 42, .08); }
        h1 { margin: 0 0 .35rem; font-size: 1.6rem; }
        .lede { margin: 0 0 1.5rem; color: #5b6470; }
        .field { margin-bottom: 1.1rem; }
        label { display: block; font-weight: 600; margin-bottom: .35rem; font-size: .9rem; }
        input, textarea {
            width: 100%;
            padding: .6rem .7rem;
            border: 1px solid #cbd2da;
            border-radius: 8px;
            font: inherit;
            background: #fff;
        }
        textarea { min-height: 8rem; resize: vertical; }
        input:focus, textarea:focus { outline: 2px solid #2563eb; outline-offset: 1px; border-color: #2563eb; }
        .invalid { border-color: #b42318; }
        .alert { border-radius: 8px; padding: .75rem .9rem; margin-bottom: 1.25rem; font-size: .92rem; }
        .alert-success { background: #ecfdf3; border: 1px solid #abefc6; color: #05603a; }
        .alert-error { background: #fef3f2; border: 1px solid #fecdca; color: #912018; }
        .alert-error ul { margin: .35rem 0 0; padding-left: 1.1rem; }
        .error { margin: .35rem 0 0; color: #b42318; font-size: .85rem; }
        button {
            width: 100%;
            padding: .75rem 1rem;
            border: 0;
            border-radius: 8px;
            background: #1d4ed8;
            color: #fff;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }
        button:hover { background: #1e40af; }
    </style>
</head>
<body>
<main>
    <h1>Contact Us</h1>
    <p class="lede">Tell us what you need and we will reply by email.</p>

    <?php if ($status !== null && $status !== ''): ?>
        <div class="alert alert-success" role="status"><?= e($status) ?></div>
    <?php endif; ?>

    <?php if ($errors->any()): ?>
        <div class="alert alert-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
                <?php foreach ($errors->all() as $message): ?>
                    <li><?= e($message) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(route('contact.store')) ?>" novalidate>
        <?= csrf_field() ?>

        <div class="field">
            <label for="name">Name</label>
            <input
                id="name"
                name="name"
                type="text"
                value="<?= e(old('name')) ?>"
                class="<?= $errors->has('name') ? 'invalid' : '' ?>"
                autocomplete="name"
                required
            >
            <?php if ($errors->has('name')): ?>
                <p class="error"><?= e($errors->first('name')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="<?= e(old('email')) ?>"
                class="<?= $errors->has('email') ? 'invalid' : '' ?>"
                autocomplete="email"
                required
            >
            <?php if ($errors->has('email')): ?>
                <p class="error"><?= e($errors->first('email')) ?></p>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="message">Message</label>
            <textarea
                id="message"
                name="message"
                class="<?= $errors->has('message') ? 'invalid' : '' ?>"
                required
            ><?= e(old('message')) ?></textarea>
            <?php if ($errors->has('message')): ?>
                <p class="error"><?= e($errors->first('message')) ?></p>
            <?php endif; ?>
        </div>

        <button type="submit">Send message</button>
    </form>
</main>
</body>
</html>
