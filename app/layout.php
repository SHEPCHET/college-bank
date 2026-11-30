<?php
declare(strict_types=1);

function error_text(array $errors, string $name): void
{
    if (isset($errors[$name])) {
        echo '<span class="error">' . h($errors[$name]) . '</span>';
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?> | Колледж.Банк</title>
  <link rel="stylesheet" href="/styles.css">
</head>
<body>
<header class="site-header">
  <div class="wrap header-inner">
    <a class="brand" href="/">Колледж<span>.</span>Банк</a>
    <nav aria-label="Основная навигация">
      <a href="/">Каталог</a>
      <?php if ($currentUser): ?>
        <a href="<?= h(url('account')) ?>">Личный кабинет</a>
        <form class="inline" method="post" action="<?= h(url('logout')) ?>">
          <?= csrf_field() ?>
          <button type="submit" class="text-button">Выйти</button>
        </form>
      <?php else: ?>
        <a href="<?= h(url('login')) ?>">Войти</a>
        <a class="button secondary" href="<?= h(url('register')) ?>">Регистрация</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="wrap">
  <?php if ($notice !== ''): ?><p class="notice" role="status"><?= h($notice) ?></p><?php endif; ?>
  <?php if ($page === 'catalog'): ?>
    <div class="intro">
      <h1><?= h($title) ?></h1>
      <p>Найдите студента, который поможет с предметом, или поделитесь тем, что знаете сами.</p>
      <?php if ($currentUser): ?><a class="button" href="<?= h(url('edit')) ?>">Создать предложение</a><?php endif; ?>
    </div>
    <form class="filters" method="get" action="/">
      <input type="hidden" name="page" value="catalog">
      <label class="filter-search">Поиск
        <input type="search" name="q" value="<?= h($keyword) ?>" maxlength="100" placeholder="Например, математика">
      </label>
      <label>Категория
        <select name="category">
          <option value="0">Все категории</option>
          <?php for ($i = 0; $i < count($categories); $i++): $item = $categories[$i]; ?>
            <option value="<?= h($item['id']) ?>" <?php if ($category === (int) $item['id']) { echo 'selected'; } ?>><?= h($item['name']) ?></option>
          <?php endfor; ?>
        </select>
      </label>
      <label>Тип
        <select name="type">
          <option value="">Все типы</option>
          <?php $typeKeys = array_keys($types); ?>
          <?php for ($i = 0; $i < count($typeKeys); $i++): $key = $typeKeys[$i]; ?>
            <option value="<?= h($key) ?>" <?php if ($type === $key) { echo 'selected'; } ?>><?= h($types[$key]) ?></option>
          <?php endfor; ?>
        </select>
      </label>
      <label>Сортировка
        <select name="sort">
          <option value="created_at" <?php if ($sort === 'created_at') { echo 'selected'; } ?>>По дате</option>
          <option value="title" <?php if ($sort === 'title') { echo 'selected'; } ?>>По названию</option>
        </select>
      </label>
      <label>Порядок
        <select name="dir">
          <option value="asc" <?php if ($direction === 'ASC') { echo 'selected'; } ?>>По возрастанию</option>
          <option value="desc" <?php if ($direction === 'DESC') { echo 'selected'; } ?>>По убыванию</option>
        </select>
      </label>
      <div class="actions filter-actions">
        <button type="submit">Найти</button>
        <a class="button secondary" href="/">Сбросить</a>
      </div>
    </form>
    <h2>Предложения (<?= count($cards) ?>)</h2>
    <div class="grid">
      <?php for ($i = 0; $i < count($cards); $i++): $card = $cards[$i]; ?>
        <article class="card">
          <p class="category"><?= h($card['category']) ?> · <?= h($types[$card['type']]) ?></p>
          <h3><a href="<?= h(url('offer', ['id' => $card['id']])) ?>"><?= h($card['title']) ?></a></h3>
          <p><?= h(mb_strimwidth($card['description'], 0, 170, '…')) ?></p>
          <p class="muted">Автор · <?= h($card['author']) ?> · <time><?= h(substr($card['created_at'], 0, 10)) ?></time></p>
        </article>
      <?php endfor; ?>
    </div>
    <?php if (!$cards): ?><p class="empty"><?php if ($keyword !== '' or $category > 0 or $type !== '') { echo 'По этому запросу ничего не найдено.'; } else { echo 'Предложений пока нет.'; } ?></p><?php endif; ?>

  <?php elseif ($page === 'login' or $page === 'register'): ?>
    <?php
    $autocomplete = 'current-password';
    $submit = 'Войти';
    if ($page === 'register') {
        $autocomplete = 'new-password';
        $submit = 'Зарегистрироваться';
    }
    ?>
    <div class="narrow">
      <h1><?= h($title) ?></h1>
      <form class="card fields" method="post" action="<?= h(url($page)) ?>">
        <?= csrf_field() ?>
        <?php if ($page === 'register'): ?>
          <label>Имя
            <input name="name" value="<?= h(field($form, 'name')) ?>" autocomplete="name" maxlength="80" required>
            <?php error_text($errors, 'name'); ?>
          </label>
        <?php endif; ?>
        <label>Электронная почта
          <input type="email" name="email" value="<?= h(field($form, 'email')) ?>" autocomplete="email" maxlength="254" required>
          <?php error_text($errors, 'email'); ?>
        </label>
        <label>Пароль
          <input type="password" name="password" autocomplete="<?= h($autocomplete) ?>" required>
          <?php error_text($errors, 'password'); ?>
        </label>
        <button type="submit"><?= h($submit) ?></button>
      </form>
    </div>

  <?php elseif ($page === 'account'): ?>
    <h1>Личный кабинет</h1>
    <section class="card profile">
      <h2><?= h($user['name']) ?></h2>
      <p><?= h($user['email']) ?></p>
      <p class="muted">Дата регистрации · <?= h(substr($user['created_at'], 0, 10)) ?></p>
      <h3>О себе</h3>
      <?php if ($user['bio'] !== ''): ?>
        <p class="preserve-lines"><?= h($user['bio']) ?></p>
      <?php else: ?>
        <p class="muted">Пока не заполнено.</p>
      <?php endif; ?>
      <h3>Навыки</h3>
      <?php if ($user['skills'] !== ''): ?>
        <p class="preserve-lines"><?= h($user['skills']) ?></p>
      <?php else: ?>
        <p class="muted">Пока не заполнено.</p>
      <?php endif; ?>
      <a class="button secondary" href="<?= h(url('profile')) ?>">Редактировать профиль</a>
    </section>
    <div class="section-title">
      <h2>Мои предложения</h2>
      <a class="button" href="<?= h(url('edit')) ?>">Создать предложение</a>
    </div>
    <?php if (!$ownOffers): ?><p class="empty">Вы пока ничего не опубликовали.</p><?php endif; ?>
    <div class="grid">
      <?php for ($i = 0; $i < count($ownOffers); $i++): $card = $ownOffers[$i]; ?>
        <article class="card">
          <p class="category"><?= h($card['category']) ?> · <?= h(status_label($card['status'])) ?></p>
          <h3><a href="<?= h(url('offer', ['id' => $card['id']])) ?>"><?= h($card['title']) ?></a></h3>
          <div class="actions">
            <a href="<?= h(url('edit', ['id' => $card['id']])) ?>">Редактировать</a>
            <a href="<?= h(url('delete', ['id' => $card['id']])) ?>">Удалить</a>
          </div>
        </article>
      <?php endfor; ?>
    </div>
    <div class="account-grid">
      <section>
        <h2>Входящие заявки</h2>
        <?php if (!$incoming): ?><p class="empty">Входящих заявок пока нет.</p><?php endif; ?>
        <?php for ($i = 0; $i < count($incoming); $i++): $item = $incoming[$i]; ?>
          <article class="card request">
            <p class="category"><?= h(status_label($item['status'])) ?></p>
            <h3><?= h($item['title']) ?></h3>
            <p class="muted">Отправитель · <?= h($item['sender']) ?></p>
            <p class="preserve-lines"><?= h($item['message']) ?></p>
            <?php if ($item['status'] === 'pending'): ?>
              <form class="actions" method="post" action="<?= h(url('response', ['id' => $item['id']])) ?>">
                <?= csrf_field() ?>
                <button type="submit" name="status" value="accepted">Принять</button>
                <button type="submit" class="secondary" name="status" value="declined">Отклонить</button>
              </form>
            <?php endif; ?>
          </article>
        <?php endfor; ?>
      </section>
      <section>
        <h2>Мои заявки</h2>
        <?php if (!$outgoing): ?><p class="empty">Вы пока не отправляли заявок.</p><?php endif; ?>
        <?php for ($i = 0; $i < count($outgoing); $i++): $item = $outgoing[$i]; ?>
          <article class="card request">
            <p class="category"><?= h(status_label($item['status'])) ?></p>
            <h3><?= h($item['title']) ?></h3>
            <p class="preserve-lines"><?= h($item['message']) ?></p>
          </article>
        <?php endfor; ?>
      </section>
    </div>

  <?php elseif ($page === 'profile'): ?>
    <div class="narrow">
      <a href="<?= h(url('account')) ?>">← Личный кабинет</a>
      <h1><?= h($title) ?></h1>
      <form class="card fields" method="post" action="<?= h(url('profile')) ?>">
        <?= csrf_field() ?>
        <label>Имя
          <input name="name" value="<?= h($form['name']) ?>" maxlength="80" required>
          <?php error_text($errors, 'name'); ?>
        </label>
        <label>О себе
          <textarea name="bio" rows="4" maxlength="500"><?= h($form['bio']) ?></textarea>
          <?php error_text($errors, 'bio'); ?>
        </label>
        <label>Навыки
          <textarea name="skills" rows="2" maxlength="250"><?= h($form['skills']) ?></textarea>
          <?php error_text($errors, 'skills'); ?>
        </label>
        <button type="submit">Сохранить профиль</button>
      </form>
    </div>

  <?php elseif ($page === 'edit'): ?>
    <?php
    $editUrl = url('edit');
    $submit = 'Опубликовать';
    if ($foundOffer !== null) {
        $editUrl = url('edit', ['id' => $id]);
        $submit = 'Сохранить';
    }
    ?>
    <div class="narrow">
      <a href="<?= h(url('account')) ?>">← Личный кабинет</a>
      <h1><?= h($title) ?></h1>
      <form class="card fields" method="post" action="<?= h($editUrl) ?>">
        <?= csrf_field() ?>
        <label>Название
          <input name="title" value="<?= h(field($form, 'title')) ?>" maxlength="100" required>
          <?php error_text($errors, 'title'); ?>
        </label>
        <label>Категория
          <select name="category_id" required>
            <option value="">Выберите категорию</option>
            <?php for ($i = 0; $i < count($categories); $i++): $item = $categories[$i]; ?>
              <option value="<?= h($item['id']) ?>" <?php if (isset($form['category_id']) and (int) $form['category_id'] === (int) $item['id']) { echo 'selected'; } ?>><?= h($item['name']) ?></option>
            <?php endfor; ?>
          </select>
          <?php error_text($errors, 'category_id'); ?>
        </label>
        <label>Тип
          <select name="type" required>
            <?php $typeKeys = array_keys($types); ?>
            <?php for ($i = 0; $i < count($typeKeys); $i++): $key = $typeKeys[$i]; ?>
              <option value="<?= h($key) ?>" <?php if ($form['type'] === $key) { echo 'selected'; } ?>><?= h($types[$key]) ?></option>
            <?php endfor; ?>
          </select>
          <?php error_text($errors, 'type'); ?>
        </label>
        <label>Описание
          <textarea name="description" rows="5" maxlength="1500" required><?= h(field($form, 'description')) ?></textarea>
          <?php error_text($errors, 'description'); ?>
        </label>
        <?php if ($foundOffer): ?>
          <label>Статус
            <select name="status">
              <option value="active" <?php if ($form['status'] === 'active') { echo 'selected'; } ?>>Активно</option>
              <option value="closed" <?php if ($form['status'] === 'closed') { echo 'selected'; } ?>>Закрыто</option>
            </select>
            <?php error_text($errors, 'status'); ?>
          </label>
        <?php endif; ?>
        <button type="submit"><?= h($submit) ?></button>
      </form>
    </div>

  <?php elseif ($page === 'delete'): ?>
    <div class="narrow">
      <h1><?= h($title) ?></h1>
      <form class="card fields" method="post" action="<?= h(url('delete', ['id' => $id])) ?>">
        <?= csrf_field() ?>
        <p>Удалить предложение «<?= h($foundOffer['title']) ?>»?</p>
        <div class="actions">
          <button type="submit">Удалить предложение</button>
          <a class="button secondary" href="<?= h(url('account')) ?>">Отмена</a>
        </div>
      </form>
    </div>

  <?php elseif ($page === 'offer'): ?>
    <div class="narrow">
      <a href="/">← Каталог</a>
      <article class="card detail">
        <p class="category"><?= h($foundOffer['category']) ?> · <?= h($types[$foundOffer['type']]) ?></p>
        <h1><?= h($foundOffer['title']) ?></h1>
        <p class="muted">Автор · <?= h($foundOffer['author']) ?></p>
        <p class="preserve-lines"><?= h($foundOffer['description']) ?></p>
        <?php if ($isOwner): ?>
          <div class="actions">
            <a class="button secondary" href="<?= h(url('edit', ['id' => $id])) ?>">Редактировать</a>
            <a class="button secondary" href="<?= h(url('delete', ['id' => $id])) ?>">Удалить</a>
          </div>
        <?php endif; ?>
      </article>
      <?php if ($currentUser === null): ?>
        <p class="empty"><a href="<?= h(url('login')) ?>">Войдите</a>, чтобы отправить заявку.</p>
      <?php elseif (!$isOwner and $myRequest): ?>
        <p class="notice">Статус вашей заявки · <?= h(status_label($myRequest['status'])) ?></p>
      <?php elseif (!$isOwner): ?>
        <form class="card fields" method="post" action="<?= h(url('offer', ['id' => $id])) ?>">
          <?= csrf_field() ?>
          <label>Сообщение автору
            <textarea name="message" rows="3" maxlength="500" required><?= h(field($form, 'message')) ?></textarea>
            <?php error_text($errors, 'message'); ?>
          </label>
          <button type="submit">Отправить заявку</button>
        </form>
      <?php endif; ?>
    </div>

  <?php else: ?>
    <h1><?= h($title) ?></h1>
    <p><?= h($message) ?></p>
    <a href="/">Вернуться в каталог</a>
  <?php endif; ?>
</main>
</body>
</html>
