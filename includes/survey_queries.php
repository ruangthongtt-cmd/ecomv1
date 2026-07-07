<?php
/**
 * Survey campaign dashboard queries.
 */

class SurveyQueries {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function tablesExist(): bool {
        try {
            $this->pdo->query("SELECT 1 FROM survey_campaigns LIMIT 1");
            $this->pdo->query("SELECT 1 FROM survey_questions LIMIT 1");
            $this->pdo->query("SELECT 1 FROM survey_sessions LIMIT 1");
            $this->pdo->query("SELECT 1 FROM survey_answers LIMIT 1");
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function parseFilters(): array {
        $campaignId = (int)($_GET['campaign_id'] ?? 0);
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';
        if ($dateFrom && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) $dateFrom = '';
        if ($dateTo && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) $dateTo = '';
        return compact('campaignId', 'dateFrom', 'dateTo');
    }

    private function buildWhere(array $f, string $alias = 's'): array {
        $where = ['1=1'];
        $params = [];
        if (($f['campaignId'] ?? 0) > 0) {
            $where[] = "{$alias}.campaign_id = ?";
            $params[] = (int)$f['campaignId'];
        }
        if (!empty($f['dateFrom'])) {
            $where[] = "{$alias}.started_at >= ?";
            $params[] = $f['dateFrom'] . ' 00:00:00';
        }
        if (!empty($f['dateTo'])) {
            $where[] = "{$alias}.started_at <= ?";
            $params[] = $f['dateTo'] . ' 23:59:59';
        }
        return ['sql' => implode(' AND ', $where), 'params' => $params];
    }

    public function allCampaigns(): array {
        try {
            return $this->pdo->query("SELECT id, slug, name_en, name_th FROM survey_campaigns ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function kpiSummary(array $f): array {
        $w = $this->buildWhere($f);
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS total_started,
                    SUM(is_complete = 1) AS completed,
                    SUM(reward_code IS NOT NULL AND reward_code <> '') AS rewards_generated,
                    SUM(reward_claimed_at IS NOT NULL) AS rewards_claimed,
                    AVG(CASE WHEN completed_at IS NOT NULL THEN TIMESTAMPDIFF(SECOND, started_at, completed_at) END) AS avg_seconds
               FROM survey_sessions s
              WHERE {$w['sql']}"
        );
        $stmt->execute($w['params']);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $started = (int)($row['total_started'] ?? 0);
        $completed = (int)($row['completed'] ?? 0);
        return [
            'total_started' => $started,
            'completed' => $completed,
            'completion_rate' => $started > 0 ? round($completed / $started * 100) : 0,
            'rewards_generated' => (int)($row['rewards_generated'] ?? 0),
            'rewards_claimed' => (int)($row['rewards_claimed'] ?? 0),
            'avg_minutes' => $row['avg_seconds'] ? round(((float)$row['avg_seconds']) / 60, 1) : 0,
        ];
    }

    public function dailyTrend(array $f, int $days = 30): array {
        $w = $this->buildWhere($f);
        $stmt = $this->pdo->prepare(
            "SELECT DATE(started_at) AS d,
                    COUNT(*) AS started,
                    SUM(is_complete = 1) AS completed
               FROM survey_sessions s
              WHERE {$w['sql']} AND started_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
              GROUP BY DATE(started_at)
              ORDER BY d ASC"
        );
        $stmt->execute(array_merge($w['params'], [$days]));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function questionMap(?int $campaignId = null): array {
        $sql = "SELECT id, campaign_id, question_number, question_text_en, question_type FROM survey_questions";
        $params = [];
        if ($campaignId && $campaignId > 0) {
            $sql .= " WHERE campaign_id = ?";
            $params[] = $campaignId;
        }
        $sql .= " ORDER BY question_number ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[(int)$row['question_number']] = $row;
        }
        return $map;
    }

    public function answerBreakdown(array $f, int $questionNumber, int $limit = 12): array {
        $w = $this->buildWhere($f);
        $stmt = $this->pdo->prepare(
            "SELECT a.answer_json
               FROM survey_answers a
               JOIN survey_questions q ON q.id = a.question_id
               JOIN survey_sessions s ON s.id = a.session_id
              WHERE {$w['sql']} AND q.question_number = ?"
        );
        $stmt->execute(array_merge($w['params'], [$questionNumber]));

        $counts = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $json) {
            $value = json_decode((string)$json, true);
            $items = is_array($value) ? $value : [$value];
            foreach ($items as $item) {
                $label = trim((string)$item);
                if ($label === '') continue;
                $counts[$label] = ($counts[$label] ?? 0) + 1;
            }
        }
        arsort($counts);
        $rows = [];
        foreach (array_slice($counts, 0, $limit, true) as $label => $total) {
            $rows[] = ['label' => $label, 'total' => (int)$total];
        }
        return $rows;
    }

    public function textAnswers(array $f, array $questionNumbers = [22, 23], int $limit = 50): array {
        $w = $this->buildWhere($f);
        $in = implode(',', array_fill(0, count($questionNumbers), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT s.started_at, q.question_number, q.question_text_en, a.answer_json, a.followup_text,
                    COALESCE(NULLIF(country.answer_json, ''), JSON_QUOTE(COALESCE(NULLIF(s.country_code,''), 'Unknown'))) AS country_json
               FROM survey_answers a
               JOIN survey_questions q ON q.id = a.question_id
               JOIN survey_sessions s ON s.id = a.session_id
               LEFT JOIN survey_questions cq ON cq.campaign_id = s.campaign_id AND cq.question_number = 1
               LEFT JOIN survey_answers country ON country.session_id = s.id AND country.question_id = cq.id
              WHERE {$w['sql']} AND q.question_number IN ({$in})
              ORDER BY a.answered_at DESC
              LIMIT {$limit}"
        );
        $stmt->execute(array_merge($w['params'], $questionNumbers));
        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['answer_text'] = (string)json_decode((string)$row['answer_json'], true);
            $row['country'] = (string)json_decode((string)$row['country_json'], true);
            $rows[] = $row;
        }
        return $rows;
    }

    public function recentResponses(array $f, int $limit = 25, int $offset = 0): array {
        $w = $this->buildWhere($f);
        $stmt = $this->pdo->prepare(
            "SELECT s.*, c.name_en AS campaign_name_en, c.slug AS campaign_slug,
                    qa.answer_json AS country_answer
               FROM survey_sessions s
               JOIN survey_campaigns c ON c.id = s.campaign_id
               LEFT JOIN survey_questions q ON q.campaign_id = s.campaign_id AND q.question_number = 1
               LEFT JOIN survey_answers qa ON qa.session_id = s.id AND qa.question_id = q.id
              WHERE {$w['sql']}
              ORDER BY s.started_at DESC, s.id DESC
              LIMIT {$limit} OFFSET {$offset}"
        );
        $stmt->execute($w['params']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['country_answer_text'] = $row['country_answer'] ? (string)json_decode((string)$row['country_answer'], true) : ($row['country_code'] ?: 'Unknown');
        }
        return $rows;
    }

    public function responseDetail(int $sessionId): ?array {
        $stmt = $this->pdo->prepare(
            "SELECT s.*, c.name_en AS campaign_name_en, c.name_th AS campaign_name_th
               FROM survey_sessions s
               JOIN survey_campaigns c ON c.id = s.campaign_id
              WHERE s.id = ?
              LIMIT 1"
        );
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$session) return null;

        $stmt2 = $this->pdo->prepare(
            "SELECT q.section_number, q.section_title_en, q.question_number, q.question_text_en,
                    q.question_type, a.answer_json, a.followup_text, a.answered_at
               FROM survey_answers a
               JOIN survey_questions q ON q.id = a.question_id
              WHERE a.session_id = ?
              ORDER BY q.section_number ASC, q.sort_order ASC"
        );
        $stmt2->execute([$sessionId]);
        $answers = [];
        foreach ($stmt2->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['answer_value'] = json_decode((string)$row['answer_json'], true);
            $answers[] = $row;
        }
        $session['answers'] = $answers;
        return $session;
    }

    public function countryInterest(array $f, int $questionNumber, array $positiveLabels, int $limit = 12): array {
        $w = $this->buildWhere($f);
        $stmt = $this->pdo->prepare(
            "SELECT country.answer_json AS country_json, target.answer_json AS target_json
               FROM survey_sessions s
               LEFT JOIN survey_questions cq ON cq.campaign_id = s.campaign_id AND cq.question_number = 1
               LEFT JOIN survey_answers country ON country.session_id = s.id AND country.question_id = cq.id
               JOIN survey_questions tq ON tq.campaign_id = s.campaign_id AND tq.question_number = ?
               JOIN survey_answers target ON target.session_id = s.id AND target.question_id = tq.id
              WHERE {$w['sql']}"
        );
        $stmt->execute(array_merge([$questionNumber], $w['params']));

        $positive = array_flip($positiveLabels);
        $rows = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $country = $row['country_json'] ? (string)json_decode((string)$row['country_json'], true) : 'Unknown';
            $answer = json_decode((string)$row['target_json'], true);
            $answers = is_array($answer) ? $answer : [$answer];
            foreach ($answers as $item) {
                if (isset($positive[(string)$item])) {
                    $rows[$country] = ($rows[$country] ?? 0) + 1;
                    break;
                }
            }
        }
        arsort($rows);
        $out = [];
        foreach (array_slice($rows, 0, $limit, true) as $country => $total) {
            $out[] = ['label' => $country, 'total' => (int)$total];
        }
        return $out;
    }
}
