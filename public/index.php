<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$page = field($_GET, 'page');
if ($page === '') {
    $page = 'catalog';
}
$id = (int) field($_GET, 'id');
$errors = [];
$form = [];
$foundOffer = null;
$types = ['help' => 'Помощь', 'skill' => 'Обмен навыками', 'request' => 'Запрос'];
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($isPost and !hash_equals($_SESSION['csrf'], field($_POST, 'csrf'))) {
    show_error(400, 'Форма устарела. Вернитесь на предыдущую страницу и повторите действие.');
}

if ($page === 'register') {
    if ($currentUser !== null) {
        redirect('account');
    }
    if ($isPost) {
        $form['name'] = field($_POST, 'name');
        $form['email'] = mb_strtolower(field($_POST, 'email'));
        $password = '';
        if (isset($_POST['password']) and is_string($_POST['password'])) {
            $password = $_POST['password'];
        }

        if (mb_strlen($form['name']) < 2 or mb_strlen($form['name']) > 80) {
            $errors['name'] = 'Введите имя длиной от 2 до 80 символов.';
        }
        if (strlen($form['email']) > 254 or !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Введите корректный адрес электронной почты.';
        }
        if (mb_strlen($password) < 8 or strlen($password) > 72) {
            $errors['password'] = 'Пароль должен содержать от 8 символов и занимать не более 72 байт.';
        }

        if (!$errors) {
            $insert = query(
                'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)
                 ON CONFLICT(email) DO NOTHING',
                [$form['name'], $form['email'], password_hash($password, PASSWORD_DEFAULT)]
            );
            if ($insert->rowCount() === 0) {
                $errors['email'] = 'Этот адрес уже зарегистрирован.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $db->lastInsertId();
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                flash('Аккаунт создан.');
                redirect('account');
            }
        }
    }
    $title = 'Регистрация';
} else if ($page === 'login') {
    if ($currentUser !== null) {
        redirect('account');
    }
    if ($isPost) {
        $form['email'] = mb_strtolower(field($_POST, 'email'));
        $password = '';
        if (isset($_POST['password']) and is_string($_POST['password'])) {
            $password = $_POST['password'];
        }
        $user = query('SELECT id, password_hash FROM users WHERE email = ?', [$form['email']])->fetch();
        if (!$user or strlen($password) > 72 or !password_verify($password, $user['password_hash'])) {
            $errors['password'] = 'Проверьте почту и пароль.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            redirect('account');
        }
    }
    $title = 'Вход';
} else if ($page === 'logout') {
    if ($isPost) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Вы вышли из аккаунта.');
    }
    redirect('catalog');
} else if ($page === 'account') {
    $user = require_user($currentUser);
    $ownOffers = query(
        'SELECT o.*, c.name AS category FROM offers o JOIN categories c ON c.id = o.category_id
         WHERE o.user_id = ? AND o.deleted_at IS NULL ORDER BY o.id DESC', [$user['id']]
    )->fetchAll();
    $outgoing = query(
        'SELECT r.*, o.title FROM requests r JOIN offers o ON o.id = r.offer_id
         WHERE r.user_id = ? ORDER BY r.id DESC', [$user['id']]
    )->fetchAll();
    $incoming = query(
        'SELECT r.*, o.title, u.name AS sender FROM requests r
         JOIN offers o ON o.id = r.offer_id JOIN users u ON u.id = r.user_id
         WHERE o.user_id = ? ORDER BY r.id DESC', [$user['id']]
    )->fetchAll();
    $title = 'Личный кабинет';
} else if ($page === 'profile') {
    $user = require_user($currentUser);
    $title = 'Редактирование профиля';
    $form = $user;

    if ($isPost) {
        $form['name'] = field($_POST, 'name');
        $form['bio'] = field($_POST, 'bio');
        $form['skills'] = field($_POST, 'skills');

        if (mb_strlen($form['name']) < 2 or mb_strlen($form['name']) > 80) {
            $errors['name'] = 'Введите имя длиной от 2 до 80 символов.';
        }
        if (mb_strlen($form['bio']) > 500) {
            $errors['bio'] = 'Текст о себе должен быть не длиннее 500 символов.';
        }
        if (mb_strlen($form['skills']) > 250) {
            $errors['skills'] = 'Список навыков должен быть не длиннее 250 символов.';
        }

        if (!$errors) {
            query(
                'UPDATE users SET name = ?, bio = ?, skills = ? WHERE id = ?',
                [$form['name'], $form['bio'], $form['skills'], $user['id']]
            );
            flash('Профиль сохранён.');
            redirect('account');
        }
    }
} else if ($page === 'edit') {
    $user = require_user($currentUser);
    if ($id > 0) {
        $foundOffer = offer($id);
        if ($foundOffer === null) {
            show_error(404, 'Предложение не найдено.');
        }
        if ((int) $foundOffer['user_id'] !== (int) $user['id']) {
            show_error(403, 'Редактировать предложение может только автор.');
        }
    }
    $categories = query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
    $form = ['status' => 'active', 'type' => 'help'];
    if ($foundOffer !== null) {
        $form = $foundOffer;
    }
    if ($isPost) {
        $form = [
            'title' => field($_POST, 'title'),
            'description' => field($_POST, 'description'),
            'category_id' => (int) field($_POST, 'category_id'),
            'status' => 'active',
            'type' => field($_POST, 'type'),
        ];
        if ($foundOffer !== null) {
            $form['status'] = field($_POST, 'status');
        }
        if (mb_strlen($form['title']) < 4 or mb_strlen($form['title']) > 100) {
            $errors['title'] = 'Введите название длиной от 4 до 100 символов.';
        }
        if (mb_strlen($form['description']) < 10 or mb_strlen($form['description']) > 1500) {
            $errors['description'] = 'Напишите от 10 до 1500 символов.';
        }
        if (!in_array($form['category_id'], array_column($categories, 'id'), true)) {
            $errors['category_id'] = 'Выберите категорию.';
        }
        if (!isset($types[$form['type']])) {
            $errors['type'] = 'Выберите тип предложения.';
        }
        if (!in_array($form['status'], ['active', 'closed'], true)) {
            $errors['status'] = 'Выберите статус предложения.';
        }

        if (!$errors) {
            if ($foundOffer === null) {
                query('INSERT INTO offers (category_id, title, description, status, type, user_id)
                       VALUES (?, ?, ?, ?, ?, ?)',
                    [$form['category_id'], $form['title'], $form['description'], $form['status'],
                     $form['type'], $user['id']]);
                $id = (int) $db->lastInsertId();
                flash('Предложение опубликовано.');
            } else {
                $change = query('UPDATE offers SET category_id = ?, title = ?, description = ?, status = ?,
                    type = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND user_id = ? AND deleted_at IS NULL',
                    [$form['category_id'], $form['title'], $form['description'], $form['status'],
                     $form['type'], $id, $user['id']]);
                if ($change->rowCount() === 0) {
                    show_error(404, 'Предложение не найдено.');
                }
                flash('Предложение обновлено.');
            }
            redirect('offer', ['id' => $id]);
        }
    }
    $title = 'Новое предложение';
    if ($foundOffer !== null) {
        $title = 'Редактирование предложения';
    }
} else if ($page === 'delete') {
    $user = require_user($currentUser);
    $foundOffer = offer($id);
    if ($foundOffer === null) {
        show_error(404, 'Предложение не найдено.');
    }
    if ((int) $foundOffer['user_id'] !== (int) $user['id']) {
        show_error(403, 'Удалить предложение может только автор.');
    }

    $title = 'Удаление предложения';
    if ($isPost) {
        $change = query(
            'UPDATE offers SET deleted_at = CURRENT_TIMESTAMP
             WHERE id = ? AND user_id = ? AND deleted_at IS NULL',
            [$id, $user['id']]
        );
        if ($change->rowCount() === 0) {
            show_error(404, 'Предложение не найдено.');
        }
        flash('Предложение удалено.');
        redirect('account');
    }
} else if ($page === 'offer') {
    $foundOffer = offer($id);
    $isOwner = false;
    if ($foundOffer !== null and $currentUser !== null
        and (int) $foundOffer['user_id'] === (int) $currentUser['id']) {
        $isOwner = true;
    }
    if ($foundOffer === null or ($foundOffer['status'] !== 'active' and !$isOwner)) {
        show_error(404, 'Предложение не найдено.');
    }
    if ($isPost) {
        $user = require_user($currentUser);
        if ($isOwner) {
            flash('Вы можете подать заявку на предложение другого студента.');
            redirect('offer', ['id' => $id]);
        }
        $form['message'] = field($_POST, 'message');
        if (mb_strlen($form['message']) < 5 or mb_strlen($form['message']) > 500) {
            $errors['message'] = 'Введите сообщение длиной от 5 до 500 символов.';
        } else {
            $created = query(
                "INSERT INTO requests (offer_id, user_id, message)
                 SELECT id, ?, ? FROM offers
                 WHERE id = ? AND status = 'active' AND user_id <> ? AND deleted_at IS NULL
                 ON CONFLICT(offer_id, user_id) DO NOTHING",
                [$user['id'], $form['message'], $id, $user['id']]
            );
            if ($created->rowCount()) {
                flash('Заявка отправлена.');
            } else {
                flash('Заявка уже существует или предложение закрыто.');
            }
            redirect('account');
        }
    }
    $myRequest = null;
    if ($currentUser !== null) {
        $myRequest = query(
            'SELECT status FROM requests WHERE offer_id = ? AND user_id = ?', [$id, $currentUser['id']]
        )->fetch();
    }
    $title = $foundOffer['title'];
} else if ($page === 'response') {
    $user = require_user($currentUser);
    $status = field($_POST, 'status');
    if ($isPost and in_array($status, ['accepted', 'declined'], true)) {
        $change = query(
            "UPDATE requests SET status = ? WHERE id = ? AND status = 'pending'
             AND EXISTS (SELECT 1 FROM offers WHERE offers.id = requests.offer_id AND offers.user_id = ?)",
            [$status, $id, $user['id']]
        );
        if ($change->rowCount()) {
            flash('Статус заявки обновлён.');
        } else {
            flash('Эта заявка уже обработана или недоступна.');
        }
    }
    redirect('account');
} else if ($page === 'catalog') {
    $categories = query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
    $category = (int) field($_GET, 'category');
    if (!in_array($category, array_column($categories, 'id'), true)) {
        $category = 0;
    }
    $type = field($_GET, 'type');
    if (!isset($types[$type])) {
        $type = '';
    }

    $keyword = mb_substr(field($_GET, 'q'), 0, 100);
    $sort = field($_GET, 'sort');
    $allowedSort = ['created_at' => 'o.created_at', 'title' => 'lower_ru(o.title)'];
    if (!isset($allowedSort[$sort])) {
        $sort = 'created_at';
    }
    $column = $allowedSort[$sort];
    $direction = 'DESC';
    if (field($_GET, 'dir') === 'asc') {
        $direction = 'ASC';
    }

    $conditions = ["o.status = 'active'", 'o.deleted_at IS NULL'];
    $values = [];
    if ($category > 0) {
        $conditions[] = 'o.category_id = ?';
        $values[] = $category;
    }
    if ($type !== '') {
        $conditions[] = 'o.type = ?';
        $values[] = $type;
    }
    if ($keyword !== '') {
        $pattern = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], lower_text($keyword));
        $pattern = '%' . $pattern . '%';
        $conditions[] = "(lower_ru(o.title) LIKE ? ESCAPE '!' OR lower_ru(o.description) LIKE ? ESCAPE '!')";
        $values[] = $pattern;
        $values[] = $pattern;
    }
    $where = implode(' AND ', $conditions);
    $cards = query(
        "SELECT o.*, c.name AS category, u.name AS author FROM offers o
         JOIN categories c ON c.id = o.category_id JOIN users u ON u.id = o.user_id
         WHERE $where ORDER BY $column $direction, o.id $direction", $values
    )->fetchAll();
    $title = 'Каталог предложений';
} else {
    show_error(404, 'Страница не найдена.');
}

require dirname(__DIR__) . '/app/layout.php';
