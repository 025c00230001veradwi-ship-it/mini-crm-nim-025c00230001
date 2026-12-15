<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?php echo e($code); ?> · <?php echo e($title); ?></title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f1f5f9; color: #0f172a; font-family: system-ui, sans-serif; }
        main { text-align: center; padding: 2rem; max-width: 28rem; }
        .code { font-size: 4rem; font-weight: 700; color: #2563eb; line-height: 1; }
        a { display: inline-block; margin-top: 1.5rem; padding: .6rem 1.2rem; border-radius: .5rem; background: #2563eb; color: #fff; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <div class="code"><?php echo e($code); ?></div>
        <h1><?php echo e($title); ?></h1>
        <p><?php echo e($message); ?></p>
        <a href="<?php echo e(url('/dashboard')); ?>">Kembali ke dashboard</a>
    </main>
</body>
</html>
<?php /**PATH D:\Downloads\mini-crm-login-ui-updated-v2\mini-crm-login-ui-updated\resources\views/errors/layout.blade.php ENDPATH**/ ?>