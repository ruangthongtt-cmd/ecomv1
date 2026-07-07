<?php

declare(strict_types=1);

/**
 * Read-side queries for Excel analytics (filters apply to SQL).
 * Swap data source to API/ERP later by replacing implementations.
 */
final class AnalyticsDashboardQueries
{
    /** @return array{from:string,to:string,branch:string,country:string,campaign:string} */
    public static function parseFilters(): array
    {
        $from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
        $to = $_GET['date_to'] ?? date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = date('Y-m-d', strtotime('-30 days'));
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = date('Y-m-d');
        }

        return [
            'from' => $from,
            'to' => $to,
            'branch' => trim((string) ($_GET['branch'] ?? '')),
            'country' => trim((string) ($_GET['country'] ?? '')),
            'campaign' => trim((string) ($_GET['campaign'] ?? '')),
        ];
    }

    public static function tablesExist(PDO $pdo): bool
    {
        try {
            $pdo->query('SELECT 1 FROM sales_data LIMIT 1');
            $pdo->query('SELECT 1 FROM campaign_data LIMIT 1');

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    /** @param array{from:string,to:string,branch:string,country:string,campaign:string} $f */
    public static function salesWhereSql(array $f): array
    {
        $w = ['sale_date >= ?', 'sale_date <= ?'];
        $p = [$f['from'], $f['to']];
        if ($f['branch'] !== '') {
            $w[] = 'branch = ?';
            $p[] = $f['branch'];
        }
        if ($f['country'] !== '') {
            $w[] = 'country = ?';
            $p[] = $f['country'];
        }

        return [implode(' AND ', $w), $p];
    }

    /** @return list<string> */
    public static function distinctBranches(PDO $pdo): array
    {
        try {
            $st = $pdo->query("SELECT DISTINCT branch FROM sales_data WHERE branch IS NOT NULL AND branch != '' ORDER BY branch");

            return $st ? $st->fetchAll(PDO::FETCH_COLUMN) : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /** @return list<string> */
    public static function distinctCountries(PDO $pdo): array
    {
        try {
            $st = $pdo->query("SELECT DISTINCT country FROM sales_data WHERE country IS NOT NULL AND country != '' ORDER BY country");

            return $st ? $st->fetchAll(PDO::FETCH_COLUMN) : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /** @return list<string> */
    public static function distinctCampaigns(PDO $pdo): array
    {
        try {
            $st = $pdo->query("SELECT DISTINCT campaign_name FROM campaign_data WHERE campaign_name IS NOT NULL AND campaign_name != '' ORDER BY campaign_name");

            return $st ? $st->fetchAll(PDO::FETCH_COLUMN) : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * KPI from sales_data.
     *
     * @param array{from:string,to:string,branch:string,country:string,campaign:string} $f
     * @return array{total_sales:float,order_count:int,aov:float,total_discount:float}
     */
    public static function kpiSales(PDO $pdo, array $f): array
    {
        [$where, $params] = self::salesWhereSql($f);
        $sql = "SELECT COALESCE(SUM(total_amount),0) AS ts, COUNT(DISTINCT bill_no) AS cnt, COALESCE(SUM(discount),0) AS disc FROM sales_data WHERE {$where}";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $r = $st->fetch(PDO::FETCH_ASSOC) ?: ['ts' => 0, 'cnt' => 0, 'disc' => 0];
        $cnt = (int) $r['cnt'];
        $ts = (float) $r['ts'];
        $disc = (float) $r['disc'];

        return [
            'total_sales' => $ts,
            'order_count' => $cnt,
            'aov' => $cnt > 0 ? round($ts / $cnt, 2) : 0.0,
            'total_discount' => $disc,
        ];
    }

    /**
     * @return list<array{date:string,total:float}>
     */
    public static function salesTrend(PDO $pdo, array $f): array
    {
        [$where, $params] = self::salesWhereSql($f);
        $sql = "SELECT sale_date AS d, COALESCE(SUM(total_amount),0) AS total FROM sales_data WHERE {$where} GROUP BY sale_date ORDER BY sale_date";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $out = [];
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $out[] = ['date' => $row['d'], 'total' => (float) $row['total']];
        }

        return $out;
    }

    /**
     * @return list<array{branch:string,total:float}>
     */
    public static function salesByBranch(PDO $pdo, array $f): array
    {
        [$where, $params] = self::salesWhereSql($f);
        $sql = "SELECT COALESCE(branch,'(none)') AS b, COALESCE(SUM(total_amount),0) AS total FROM sales_data WHERE {$where} GROUP BY b ORDER BY total DESC LIMIT 20";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $out = [];
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $out[] = ['branch' => $row['b'], 'total' => (float) $row['total']];
        }

        return $out;
    }

    /**
     * @return list<array{country:string,total:float}>
     */
    public static function salesByCountry(PDO $pdo, array $f): array
    {
        [$where, $params] = self::salesWhereSql($f);
        $sql = "SELECT COALESCE(country,'(none)') AS c, COALESCE(SUM(total_amount),0) AS total FROM sales_data WHERE {$where} GROUP BY c ORDER BY total DESC LIMIT 15";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $out = [];
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $out[] = ['country' => $row['c'], 'total' => (float) $row['total']];
        }

        return $out;
    }

    /**
     * Payment split: use payment_method label + cash/transfer/cc columns when method empty.
     *
     * @return array{cash:float,transfer:float,credit_card:float,other:float}
     */
    public static function paymentBreakdown(PDO $pdo, array $f): array
    {
        [$where, $params] = self::salesWhereSql($f);
        $sql = "SELECT COALESCE(SUM(cash),0) AS c, COALESCE(SUM(transfer),0) AS t, COALESCE(SUM(credit_card),0) AS cc FROM sales_data WHERE {$where}";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $r = $st->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'cash' => (float) ($r['c'] ?? 0),
            'transfer' => (float) ($r['t'] ?? 0),
            'credit_card' => (float) ($r['cc'] ?? 0),
            'other' => 0.0,
        ];
    }

    /**
     * Campaign table + top campaign (filtered by name contains / exact optional).
     *
     * @return list<array{name:string,sales:float,discount:float,net:float}>
     */
    public static function campaignAggregates(PDO $pdo, array $f): array
    {
        $w = ['(start_date IS NULL OR start_date <= ?)', '(end_date IS NULL OR end_date >= ?)'];
        $p = [$f['to'], $f['from']];
        if ($f['branch'] !== '') {
            $w[] = 'branch = ?';
            $p[] = $f['branch'];
        }
        if ($f['campaign'] !== '') {
            $w[] = 'campaign_name = ?';
            $p[] = $f['campaign'];
        }
        $where = implode(' AND ', $w);
        $sql = "SELECT campaign_name AS n,
            COALESCE(SUM(total_sales),0) AS s,
            COALESCE(SUM(total_discount),0) AS d,
            COALESCE(SUM(net_sales),0) AS net
            FROM campaign_data WHERE {$where}
            GROUP BY campaign_name ORDER BY net DESC LIMIT 50";
        $st = $pdo->prepare($sql);
        $st->execute($p);
        $out = [];
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $out[] = [
                'name' => (string) $row['n'],
                'sales' => (float) $row['s'],
                'discount' => (float) $row['d'],
                'net' => (float) $row['net'],
            ];
        }

        return $out;
    }

    /**
     * Insight helpers (same filters for sales).
     *
     * @return array{top_branch:?string,top_country:?string,best_campaign:?string,highest_aov_branch:?string}
     */
    public static function insights(PDO $pdo, array $f): array
    {
        $br = self::salesByBranch($pdo, $f);
        $co = self::salesByCountry($pdo, $f);
        $camp = self::campaignAggregates($pdo, $f);
        $bestCamp = $camp[0]['name'] ?? null;

        [$where, $params] = self::salesWhereSql($f);
        $sql = "SELECT branch AS b,
            COALESCE(SUM(total_amount),0) / NULLIF(COUNT(*),0) AS aov
            FROM sales_data WHERE {$where} AND branch IS NOT NULL AND branch != ''
            GROUP BY branch ORDER BY aov DESC LIMIT 1";
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $aovRow = $st->fetch(PDO::FETCH_ASSOC);

        return [
            'top_branch' => $br[0]['branch'] ?? null,
            'top_country' => $co[0]['country'] ?? null,
            'best_campaign' => $bestCamp,
            'highest_aov_branch' => isset($aovRow['b']) ? ($aovRow['b'] . ' (฿' . number_format((float) $aovRow['aov'], 0) . ')') : null,
        ];
    }
}
