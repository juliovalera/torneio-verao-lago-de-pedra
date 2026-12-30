<?php if ($error): ?><p role="alert"><?= escape($error) ?></p>
<?php elseif ($notice): ?><p role="status"><?= escape($notice) ?></p><?php endif ?>