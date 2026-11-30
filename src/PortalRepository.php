<?php
declare(strict_types=1);

/**
 * Репозиторий для работы с учётными записями, курсами, заявками и отзывами.
 */
class PortalRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findAccountByLogin(string $login): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM accounts WHERE login_name = :login LIMIT 1');
        $stmt->execute([':login' => $login]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createAccount(string $login, string $plainPassword, string $fio, string $phone, string $email): int
    {
        $hash = password_hash($plainPassword, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare(
            'INSERT INTO accounts (login_name, password_hash, fio, phone_number, email_address, account_role)
             VALUES (:login, :hash, :fio, :phone, :email, :role)'
        );
        $stmt->execute([
            ':login' => $login,
            ':hash' => $hash,
            ':fio' => $fio,
            ':phone' => $phone,
            ':email' => $email,
            ':role' => 'listener',
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function getCatalogCourses(): array
    {
        $stmt = $this->pdo->query('SELECT id, course_title, hours_count, short_desc FROM catalog_courses ORDER BY id ASC');
        return $stmt->fetchAll();
    }

    public function findCourseById(int $courseId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, course_title FROM catalog_courses WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $courseId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createApplication(int $accountId, int $courseId, string $sqlDate, string $payMethod): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO applications (account_id, course_id, start_date, pay_method, app_status)
             VALUES (:acc, :course, :sdate, :pay, :status)'
        );
        $stmt->execute([
            ':acc' => $accountId,
            ':course' => $courseId,
            ':sdate' => $sqlDate,
            ':pay' => $payMethod,
            ':status' => 'Новая',
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function getListenerApplications(int $accountId): array
    {
        $sql = 'SELECT a.id, a.start_date, a.pay_method, a.app_status, a.created_at,
                       c.course_title, c.hours_count,
                       r.id AS review_id, r.review_body, r.created_at AS review_date
                FROM applications a
                INNER JOIN catalog_courses c ON c.id = a.course_id
                LEFT JOIN course_reviews r ON r.application_id = a.id
                WHERE a.account_id = :acc
                ORDER BY a.created_at DESC, a.id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':acc' => $accountId]);
        return $stmt->fetchAll();
    }

    public function saveReview(int $applicationId, int $accountId, string $body): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.id, a.app_status, r.id AS review_id
             FROM applications a
             LEFT JOIN course_reviews r ON r.application_id = a.id
             WHERE a.id = :app_id AND a.account_id = :acc_id
             LIMIT 1'
        );
        $stmt->execute([':app_id' => $applicationId, ':acc_id' => $accountId]);
        $app = $stmt->fetch();

        if (!$app) {
            return ['ok' => false, 'message' => 'Заявка не найдена.'];
        }
        if ($app['app_status'] !== 'Обучение завершено') {
            return ['ok' => false, 'message' => 'Оставить отзыв можно только после завершения курса.'];
        }
        if (!empty($app['review_id'])) {
            return ['ok' => false, 'message' => 'Отзыв по этой заявке уже опубликован.'];
        }

        $insert = $this->pdo->prepare(
            'INSERT INTO course_reviews (application_id, account_id, review_body)
             VALUES (:app_id, :acc_id, :body)'
        );
        $insert->execute([
            ':app_id' => $applicationId,
            ':acc_id' => $accountId,
            ':body' => $body,
        ]);
        return ['ok' => true, 'message' => 'Ваш отзыв успешно сохранён.'];
    }

    public function getStatusCounters(): array
    {
        $counts = [
            'all' => 0,
            'Новая' => 0,
            'Идет обучение' => 0,
            'Обучение завершено' => 0,
        ];
        $stmt = $this->pdo->query('SELECT app_status, COUNT(*) AS cnt FROM applications GROUP BY app_status');
        foreach ($stmt->fetchAll() as $row) {
            $status = $row['app_status'];
            $cnt = (int)$row['cnt'];
            if (isset($counts[$status])) {
                $counts[$status] = $cnt;
            }
            $counts['all'] += $cnt;
        }
        return $counts;
    }

    private function buildAdminFilter(string $status, int $courseId, string $query): array
    {
        $where = [];
        $params = [];

        if (in_array($status, ['Новая', 'Идет обучение', 'Обучение завершено'], true)) {
            $where[] = 'a.app_status = :status';
            $params[':status'] = $status;
        }
        if ($courseId > 0) {
            $where[] = 'a.course_id = :course_id';
            $params[':course_id'] = $courseId;
        }
        if ($query !== '') {
            $where[] = '(u.fio LIKE :q1 OR u.login_name LIKE :q2 OR u.phone_number LIKE :q3 OR u.email_address LIKE :q4 OR c.course_title LIKE :q5)';
            $like = '%' . $query . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }

        $sqlWhere = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        return [$sqlWhere, $params];
    }

    public function countAdminApplications(string $status, int $courseId, string $query): int
    {
        [$sqlWhere, $params] = $this->buildAdminFilter($status, $courseId, $query);
        $sql = "SELECT COUNT(*)
                FROM applications a
                INNER JOIN accounts u ON u.id = a.account_id
                INNER JOIN catalog_courses c ON c.id = a.course_id
                {$sqlWhere}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function getAdminApplications(string $status, int $courseId, string $query, int $limit, int $offset): array
    {
        [$sqlWhere, $params] = $this->buildAdminFilter($status, $courseId, $query);
        $sql = "SELECT a.id, a.start_date, a.pay_method, a.app_status, a.created_at,
                       u.fio, u.login_name, u.phone_number, u.email_address,
                       c.course_title,
                       r.review_body
                FROM applications a
                INNER JOIN accounts u ON u.id = a.account_id
                INNER JOIN catalog_courses c ON c.id = a.course_id
                LEFT JOIN course_reviews r ON r.application_id = a.id
                {$sqlWhere}
                ORDER BY a.id DESC
                LIMIT :lim OFFSET :off";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function updateApplicationStatus(int $applicationId, string $newStatus): bool
    {
        $allowed = ['Новая', 'Идет обучение', 'Обучение завершено'];
        if (!in_array($newStatus, $allowed, true)) {
            return false;
        }
        $stmt = $this->pdo->prepare('UPDATE applications SET app_status = :status WHERE id = :id');
        $stmt->execute([':status' => $newStatus, ':id' => $applicationId]);
        return $stmt->rowCount() >= 0;
    }
}
