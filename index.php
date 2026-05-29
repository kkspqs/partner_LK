<?php
declare(strict_types=1);

session_start();

$loginError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim((string)($_POST['login'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));

    if ($login !== '' && $password !== '') {
        $_SESSION['partner_login'] = $login;
        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
        exit;
    }

    $loginError = 'Введите логин и пароль.';
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

$isAuthorized = isset($_SESSION['partner_login']);
$partnerLogin = (string)($_SESSION['partner_login'] ?? '');

$deals = [
    [
        'created_at' => '2026-05-29 09:20',
        'deal_id' => 'ATL-10245',
        'status' => 'Новая',
        'phone' => '+7 (495) 111-22-33',
        'name' => 'Иван Петров',
        'address' => 'Москва, Ленинградский проспект, 15',
        'comment' => 'Клиент интересуется комплексным обслуживанием.',
        'calls' => [
            '09:24 - Входящий звонок: уточнил условия подключения.',
            '10:05 - Исходящий звонок: отправлено коммерческое предложение.',
        ],
    ],
    [
        'created_at' => '2026-05-28 17:45',
        'deal_id' => 'ATL-10231',
        'status' => 'В работе',
        'phone' => '+7 (812) 222-44-55',
        'name' => 'Мария Соколова',
        'address' => 'Санкт-Петербург, Невский проспект, 72',
        'comment' => 'Ожидает расчет стоимости по двум объектам.',
        'calls' => [
            '18:02 - Исходящий звонок: согласованы параметры заявки.',
            '2026-05-29 11:10 - Исходящий звонок: клиент попросил перезвонить вечером.',
        ],
    ],
    [
        'created_at' => '2026-05-27 12:10',
        'deal_id' => 'ATL-10198',
        'status' => 'Согласование',
        'phone' => '+7 (343) 333-55-77',
        'name' => 'Алексей Кузнецов',
        'address' => 'Екатеринбург, ул. Малышева, 44',
        'comment' => 'Нужно согласовать дату выезда специалиста.',
        'calls' => [
            '12:35 - Входящий звонок: клиент подтвердил адрес.',
            '15:50 - Исходящий звонок: предложены свободные слоты.',
        ],
    ],
    [
        'created_at' => '2026-05-26 14:30',
        'deal_id' => 'ATL-10176',
        'status' => 'Завершена',
        'phone' => '+7 (383) 444-66-88',
        'name' => 'Ольга Морозова',
        'address' => 'Новосибирск, Красный проспект, 101',
        'comment' => 'Документы подписаны, сделка закрыта.',
        'calls' => [
            '14:45 - Исходящий звонок: подтверждены реквизиты.',
            '2026-05-27 09:15 - Входящий звонок: получено подтверждение оплаты.',
        ],
    ],
    [
        'created_at' => '2026-05-25 10:05',
        'deal_id' => 'ATL-10152',
        'status' => 'Отложена',
        'phone' => '+7 (861) 555-77-99',
        'name' => 'Дмитрий Волков',
        'address' => 'Краснодар, ул. Северная, 28',
        'comment' => 'Клиент вернется к обсуждению после внутреннего согласования.',
        'calls' => [
            '10:20 - Входящий звонок: первичная консультация.',
            '16:40 - Исходящий звонок: направлена памятка партнеру.',
        ],
    ],
];

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function normalizeForSearch(string $value): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Личный кабинет партнера АТЛОН</title>
    <style>
        :root {
            --bg: #f3f6fb;
            --card: #ffffff;
            --primary: #123c7c;
            --primary-dark: #0d2c5a;
            --accent: #2f80ed;
            --border: #dce4f0;
            --text: #1c2738;
            --muted: #65758b;
            --success: #1f9254;
            --warning: #b7791f;
            --danger: #c53030;
            --shadow: 0 18px 55px rgba(18, 60, 124, 0.12);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--bg);
            color: var(--text);
            font-family: Arial, Helvetica, sans-serif;
        }

        .login-page {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 24px;
            background:
                radial-gradient(circle at top left, rgba(47, 128, 237, 0.24), transparent 34%),
                linear-gradient(135deg, #eef4ff 0%, #f8fbff 100%);
        }

        .login-card {
            width: min(100%, 430px);
            padding: 36px;
            border: 1px solid var(--border);
            border-radius: 24px;
            background: var(--card);
            box-shadow: var(--shadow);
        }

        .login-card h1 {
            margin: 0 0 10px;
            color: var(--primary);
            font-size: 28px;
            line-height: 1.2;
        }

        .login-card p {
            margin: 0 0 28px;
            color: var(--muted);
        }

        .field {
            margin-bottom: 18px;
        }

        .field label,
        .filter-label {
            display: block;
            margin-bottom: 7px;
            color: var(--muted);
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }

        input[type="text"],
        input[type="password"],
        input[type="search"] {
            width: 100%;
            min-height: 44px;
            padding: 11px 13px;
            border: 1px solid var(--border);
            border-radius: 12px;
            color: var(--text);
            background: #fff;
            font: inherit;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        input:focus {
            border-color: var(--accent);
            outline: none;
            box-shadow: 0 0 0 4px rgba(47, 128, 237, 0.15);
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 18px;
            border: 0;
            border-radius: 12px;
            color: #fff;
            background: var(--primary);
            cursor: pointer;
            font: inherit;
            font-weight: 700;
            text-decoration: none;
            transition: background 0.2s ease, transform 0.2s ease;
        }

        .button:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
        }

        .button.full {
            width: 100%;
        }

        .error {
            margin-bottom: 18px;
            padding: 12px 14px;
            border-radius: 12px;
            color: #8a1f11;
            background: #fff0ed;
            border: 1px solid #ffd0c7;
        }

        .app-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 20px clamp(18px, 4vw, 48px);
            color: #fff;
            background: var(--primary);
            box-shadow: 0 8px 24px rgba(18, 60, 124, 0.18);
        }

        .app-header h1 {
            margin: 0;
            font-size: clamp(20px, 2.4vw, 30px);
        }

        .account {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 14px;
            text-align: right;
            font-size: 14px;
        }

        .account strong {
            display: block;
            font-size: 15px;
        }

        .logout {
            color: #fff;
            opacity: 0.85;
            text-decoration: none;
            border-bottom: 1px solid rgba(255, 255, 255, 0.45);
        }

        main {
            width: min(1480px, 100%);
            margin: 0 auto;
            padding: 32px clamp(18px, 4vw, 48px) 48px;
        }

        .toolbar,
        .table-card {
            border: 1px solid var(--border);
            border-radius: 22px;
            background: var(--card);
            box-shadow: var(--shadow);
        }

        .toolbar {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 18px;
            align-items: end;
            margin-bottom: 22px;
            padding: 22px;
        }

        .toolbar h2 {
            margin: 0 0 12px;
            color: var(--primary);
            font-size: 24px;
        }

        .result-count {
            color: var(--muted);
            font-weight: 700;
            white-space: nowrap;
        }

        .table-card {
            overflow: hidden;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1180px;
        }

        th,
        td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
            vertical-align: top;
            text-align: left;
        }

        th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: #f8fbff;
            color: var(--primary);
            font-size: 13px;
            text-transform: uppercase;
        }

        th span {
            display: block;
            margin-bottom: 8px;
        }

        th input {
            min-height: 36px;
            border-radius: 10px;
            font-size: 13px;
            text-transform: none;
        }

        tbody tr:hover {
            background: #f9fbff;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        .status {
            display: inline-flex;
            padding: 6px 10px;
            border-radius: 999px;
            background: #edf4ff;
            color: var(--primary);
            font-size: 13px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status.done {
            background: #e9f8ef;
            color: var(--success);
        }

        .status.paused {
            background: #fff7e6;
            color: var(--warning);
        }

        .status.new {
            background: #fff0ed;
            color: var(--danger);
        }

        details {
            min-width: 210px;
        }

        summary {
            color: var(--accent);
            cursor: pointer;
            font-weight: 700;
        }

        .calls {
            margin: 10px 0 0;
            padding-left: 18px;
            color: var(--muted);
            line-height: 1.5;
        }

        .empty-state {
            display: none;
            padding: 28px;
            color: var(--muted);
            text-align: center;
            font-weight: 700;
        }

        @media (max-width: 760px) {
            .app-header,
            .toolbar {
                grid-template-columns: 1fr;
                flex-direction: column;
                align-items: stretch;
            }

            .account {
                justify-content: space-between;
                text-align: left;
            }

            .toolbar {
                display: block;
            }

            .result-count {
                margin-top: 14px;
            }
        }
    </style>
</head>
<body>
<?php if (!$isAuthorized): ?>
    <section class="login-page" aria-label="Авторизация партнера">
        <form class="login-card" method="post" action="">
            <h1>Личный кабинет партнера АТЛОН</h1>
            <p>Введите логин и пароль для доступа к списку сделок.</p>

            <?php if ($loginError !== ''): ?>
                <div class="error" role="alert"><?= escapeHtml($loginError) ?></div>
            <?php endif; ?>

            <div class="field">
                <label for="login">Логин</label>
                <input id="login" name="login" type="text" autocomplete="username" required>
            </div>

            <div class="field">
                <label for="password">Пароль</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>

            <button class="button full" type="submit">Войти</button>
        </form>
    </section>
<?php else: ?>
    <header class="app-header">
        <h1>Личный кабинет партнера АТЛОН</h1>
        <div class="account" aria-label="Данные учетной записи">
            <div>
                <span>Учетная запись</span>
                <strong><?= escapeHtml($partnerLogin) ?></strong>
            </div>
            <a class="logout" href="?logout=1">Выйти</a>
        </div>
    </header>

    <main>
        <section class="toolbar" aria-label="Поиск по списку сделок">
            <div>
                <h2>Список сделок</h2>
                <label class="filter-label" for="globalSearch">Поиск по всем данным сделок</label>
                <input id="globalSearch" type="search" placeholder="Введите ID, статус, телефон, имя, адрес или комментарий">
            </div>
            <div class="result-count">
                Найдено: <span id="resultCount"><?= count($deals) ?></span>
            </div>
        </section>

        <section class="table-card" aria-label="Тестовые данные по сделкам">
            <div class="table-wrap">
                <table id="dealsTable">
                    <thead>
                    <tr>
                        <th>
                            <span>Дата создания</span>
                            <input type="search" data-filter="created_at" aria-label="Фильтр по дате создания">
                        </th>
                        <th>
                            <span>ID сделки</span>
                            <input type="search" data-filter="deal_id" aria-label="Фильтр по ID сделки">
                        </th>
                        <th>
                            <span>Статус</span>
                            <input type="search" data-filter="status" aria-label="Фильтр по статусу">
                        </th>
                        <th>
                            <span>Телефон контакта</span>
                            <input type="search" data-filter="phone" aria-label="Фильтр по телефону контакта">
                        </th>
                        <th>
                            <span>Имя</span>
                            <input type="search" data-filter="name" aria-label="Фильтр по имени">
                        </th>
                        <th>
                            <span>Адрес</span>
                            <input type="search" data-filter="address" aria-label="Фильтр по адресу">
                        </th>
                        <th>
                            <span>Комментарий</span>
                            <input type="search" data-filter="comment" aria-label="Фильтр по комментарию">
                        </th>
                        <th>
                            <span>Записи звонков</span>
                        </th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($deals as $deal): ?>
                        <?php
                        $statusClass = match ($deal['status']) {
                            'Новая' => 'new',
                            'Завершена' => 'done',
                            'Отложена' => 'paused',
                            default => '',
                        };
                        ?>
                        <tr
                            data-created_at="<?= escapeHtml(normalizeForSearch($deal['created_at'])) ?>"
                            data-deal_id="<?= escapeHtml(normalizeForSearch($deal['deal_id'])) ?>"
                            data-status="<?= escapeHtml(normalizeForSearch($deal['status'])) ?>"
                            data-phone="<?= escapeHtml(normalizeForSearch($deal['phone'])) ?>"
                            data-name="<?= escapeHtml(normalizeForSearch($deal['name'])) ?>"
                            data-address="<?= escapeHtml(normalizeForSearch($deal['address'])) ?>"
                            data-comment="<?= escapeHtml(normalizeForSearch($deal['comment'])) ?>"
                            data-search="<?= escapeHtml(normalizeForSearch(implode(' ', [
                                $deal['created_at'],
                                $deal['deal_id'],
                                $deal['status'],
                                $deal['phone'],
                                $deal['name'],
                                $deal['address'],
                                $deal['comment'],
                            ]))) ?>"
                        >
                            <td><?= escapeHtml($deal['created_at']) ?></td>
                            <td><strong><?= escapeHtml($deal['deal_id']) ?></strong></td>
                            <td><span class="status <?= escapeHtml($statusClass) ?>"><?= escapeHtml($deal['status']) ?></span></td>
                            <td><?= escapeHtml($deal['phone']) ?></td>
                            <td><?= escapeHtml($deal['name']) ?></td>
                            <td><?= escapeHtml($deal['address']) ?></td>
                            <td><?= escapeHtml($deal['comment']) ?></td>
                            <td>
                                <details>
                                    <summary>Показать записи (<?= count($deal['calls']) ?>)</summary>
                                    <ul class="calls">
                                        <?php foreach ($deal['calls'] as $call): ?>
                                            <li><?= escapeHtml($call) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div id="emptyState" class="empty-state">Сделки по заданным фильтрам не найдены.</div>
        </section>
    </main>

    <script>
        const globalSearch = document.querySelector('#globalSearch');
        const filterInputs = Array.from(document.querySelectorAll('[data-filter]'));
        const rows = Array.from(document.querySelectorAll('#dealsTable tbody tr'));
        const resultCount = document.querySelector('#resultCount');
        const emptyState = document.querySelector('#emptyState');

        function normalize(value) {
            return value.trim().toLocaleLowerCase('ru-RU');
        }

        function updateTable() {
            const globalValue = normalize(globalSearch.value);
            const filters = filterInputs.map((input) => ({
                field: input.dataset.filter,
                value: normalize(input.value),
            }));

            let visibleCount = 0;

            rows.forEach((row) => {
                const matchesGlobal = globalValue === '' || row.dataset.search.includes(globalValue);
                const matchesFilters = filters.every((filter) => {
                    return filter.value === '' || row.dataset[filter.field].includes(filter.value);
                });
                const isVisible = matchesGlobal && matchesFilters;

                row.hidden = !isVisible;
                if (isVisible) {
                    visibleCount += 1;
                }
            });

            resultCount.textContent = String(visibleCount);
            emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
        }

        globalSearch.addEventListener('input', updateTable);
        filterInputs.forEach((input) => input.addEventListener('input', updateTable));
    </script>
<?php endif; ?>
</body>
</html>
