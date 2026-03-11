<?php
    require_once '../includes/Database.php';

    $pdo = new \app\config\Database();
    $pdo->getConnection();

    createWeekUsageReport($pdo, "2019", "11", "31");
    createWeekUsageReport($pdo, "2019", "12", "31");

    createMonthUsageReport($pdo, "2019", "11");
    createMonthUsageReport($pdo, "2019", "12");

    /**
     * Function to check if there are any missing user's monthly records in email usage table and create the missing one based on dayly reports.
     *
     * @param $pdo
     * @param $year
     * @param $month
     */
    function createMonthUsageReport($pdo, $year, $month){

        echo "Starting to create monthly email usage records in db for {$year}-{$month} ... \n\r";
        echo "-------------------------------- \n\r";

        $sql = "SELECT user_id FROM email_usage 
                WHERE type='month' 
                AND YEAR(date(created_at))=:year 
                AND MONTH(date(created_at))=:month";

        $existingMonthEmailUsages = $pdo->query($sql , ["year" => $year, "month" => $month], 2);
        $existingMonthEmailUsageUserIds = [];

        foreach ($existingMonthEmailUsages as $emailUsage){
            array_push($existingMonthEmailUsageUserIds, $emailUsage['user_id']);
        }

        $sql = "SELECT *
                FROM email_usage 
                WHERE type = 'day' 
                AND YEAR(date(created_at))=:year 
                AND MONTH(date(created_at))=:month
                AND sent <> 0";

        if (count($existingMonthEmailUsageUserIds)){
            $sql .= " AND user_id NOT IN (".implode(",", $existingMonthEmailUsageUserIds).")";
        }

        $emailUsages = $pdo->query($sql, ["year" => $year, "month" => $month], 2);

        $emailUsagesByUser = [];

        foreach ($emailUsages as $emailUsage){

            if (isset($emailUsagesByUser[$emailUsage['user_id']])){
                $emailUsagesByUser[$emailUsage['user_id']]['unique_clicks'] += $emailUsage['unique_clicks'];
                $emailUsagesByUser[$emailUsage['user_id']]['clickers'] += $emailUsage['clickers'];
                $emailUsagesByUser[$emailUsage['user_id']]['complaints'] += $emailUsage['complaints'];
                $emailUsagesByUser[$emailUsage['user_id']]['delivered'] += $emailUsage['delivered'];
                $emailUsagesByUser[$emailUsage['user_id']]['sent'] += $emailUsage['sent'];
                $emailUsagesByUser[$emailUsage['user_id']]['soft_bounces'] += $emailUsage['soft_bounces'];
                $emailUsagesByUser[$emailUsage['user_id']]['hard_bounces'] += $emailUsage['hard_bounces'];
                $emailUsagesByUser[$emailUsage['user_id']]['unique_views'] += $emailUsage['unique_views'];
                $emailUsagesByUser[$emailUsage['user_id']]['viewed'] += $emailUsage['viewed'];
                $emailUsagesByUser[$emailUsage['user_id']]['blocked'] += $emailUsage['blocked'];
                $emailUsagesByUser[$emailUsage['user_id']]['invalid'] += $emailUsage['invalid'];
                $emailUsagesByUser[$emailUsage['user_id']]['unsubscribed'] += $emailUsage['unsubscribed'];
            }else{
                $emailUsagesByUser[$emailUsage['user_id']] = [
                    'unique_clicks' => $emailUsage['unique_clicks'],
                    'clickers' => $emailUsage['clickers'],
                    'complaints' => $emailUsage['complaints'],
                    'delivered' => $emailUsage['delivered'],
                    'sent' => $emailUsage['sent'],
                    'soft_bounces' => $emailUsage['soft_bounces'],
                    'hard_bounces' => $emailUsage['hard_bounces'],
                    'unique_views' => $emailUsage['unique_views'],
                    'viewed' => $emailUsage['viewed'],
                    'blocked' => $emailUsage['blocked'],
                    'invalid' => $emailUsage['invalid'],
                    'unsubscribed' => $emailUsage['unsubscribed']
                ];
            }
        }

        if (count($emailUsagesByUser)){
            echo "Inserting >> " . count($emailUsagesByUser) . " montly email usage records in db for {$year}-{$month} ... \n\r";
            echo "-------------------------------- \n\r";

            $sql = "INSERT INTO email_usage (user_id,type,unique_clicks,clickers,complaints,delivered,sent,soft_bounces,hard_bounces,unique_views,viewed,blocked,invalid,unsubscribed,created_at) VALUES ";

            foreach ($emailUsagesByUser as $userId => $emailUsageData){
                $currentSec = date("s");
                $sql .= "(
                        {$userId},
                        'month',
                        {$emailUsageData['unique_clicks']},
                        {$emailUsageData['clickers']},
                        {$emailUsageData['complaints']},
                        {$emailUsageData['delivered']},
                        {$emailUsageData['sent']},
                        {$emailUsageData['soft_bounces']},
                        {$emailUsageData['hard_bounces']},
                        {$emailUsageData['unique_views']},
                        {$emailUsageData['viewed']},
                        {$emailUsageData['blocked']},
                        {$emailUsageData['invalid']},
                        {$emailUsageData['unsubscribed']},
                        '{$year}-{$month}-01 23:01:{$currentSec}'
                        ),";
            }

            $sql = rtrim($sql, ",");

            $pdo->query($sql, []);

            echo "Monthly email usage records in db for {$year}-{$month} were successfully created! <br>";
            echo "\n\r\n\r\n\r\n\r";
        }else {
            echo "There are no missing monthly email usage records in db for {$year}-{$month}! <br>";
            echo "\n\r\n\r\n\r\n\r";
        }
    }

    function createWeekUsageReport($pdo, $year, $month, $daysInMonth){

        echo "Starting to create weekly email usage records in db for {$year}-{$month} ... \n\r";
        echo "-------------------------------- \n\r";

        $startOfMonth = strtotime("{$year}-{$month}-01");
        $endOfMonth = strtotime("{$year}-{$month}-{$daysInMonth}");
        $weeks = array();
        $insertSql = "";

        while ($startOfMonth < $endOfMonth) {
            $weeks[] = date('W', $startOfMonth);
            $startOfMonth += strtotime('+1 week', 0);
        }

        foreach ($weeks as $week){

            $sql = "SELECT user_id FROM email_usage 
                WHERE type='week' 
                AND YEAR(date(created_at))=:year 
                AND WEEK(date(created_at))=:week";

            $existingWeekEmailUsages = $pdo->query($sql , ["year" => $year, "week" => $week], 2);

            $existingWeekEmailUsageUserIds = [];

            foreach ($existingWeekEmailUsages as $emailUsage){
                array_push($existingWeekEmailUsageUserIds, $emailUsage['user_id']);
            }

            $sql = "SELECT *
                FROM email_usage 
                WHERE type = 'day' 
                AND YEAR(date(created_at))=:year 
                AND WEEK(date(created_at))=:week
                AND sent <> 0";

            if (count($existingWeekEmailUsageUserIds)){
                $sql .= " AND user_id NOT IN (".implode(",", $existingWeekEmailUsageUserIds).")";
            }

            $emailUsages = $pdo->query($sql, ["year" => $year, "week" => $week], 2);
            $emailUsagesByUser = [];

            foreach ($emailUsages as $emailUsage){

                if (isset($emailUsagesByUser[$emailUsage['user_id']])){
                    $emailUsagesByUser[$emailUsage['user_id']]['unique_clicks'] += $emailUsage['unique_clicks'];
                    $emailUsagesByUser[$emailUsage['user_id']]['clickers'] += $emailUsage['clickers'];
                    $emailUsagesByUser[$emailUsage['user_id']]['complaints'] += $emailUsage['complaints'];
                    $emailUsagesByUser[$emailUsage['user_id']]['delivered'] += $emailUsage['delivered'];
                    $emailUsagesByUser[$emailUsage['user_id']]['sent'] += $emailUsage['sent'];
                    $emailUsagesByUser[$emailUsage['user_id']]['soft_bounces'] += $emailUsage['soft_bounces'];
                    $emailUsagesByUser[$emailUsage['user_id']]['hard_bounces'] += $emailUsage['hard_bounces'];
                    $emailUsagesByUser[$emailUsage['user_id']]['unique_views'] += $emailUsage['unique_views'];
                    $emailUsagesByUser[$emailUsage['user_id']]['viewed'] += $emailUsage['viewed'];
                    $emailUsagesByUser[$emailUsage['user_id']]['blocked'] += $emailUsage['blocked'];
                    $emailUsagesByUser[$emailUsage['user_id']]['invalid'] += $emailUsage['invalid'];
                    $emailUsagesByUser[$emailUsage['user_id']]['unsubscribed'] += $emailUsage['unsubscribed'];
                }else{
                    $emailUsagesByUser[$emailUsage['user_id']] = [
                        'unique_clicks' => $emailUsage['unique_clicks'],
                        'clickers' => $emailUsage['clickers'],
                        'complaints' => $emailUsage['complaints'],
                        'delivered' => $emailUsage['delivered'],
                        'sent' => $emailUsage['sent'],
                        'soft_bounces' => $emailUsage['soft_bounces'],
                        'hard_bounces' => $emailUsage['hard_bounces'],
                        'unique_views' => $emailUsage['unique_views'],
                        'viewed' => $emailUsage['viewed'],
                        'blocked' => $emailUsage['blocked'],
                        'invalid' => $emailUsage['invalid'],
                        'unsubscribed' => $emailUsage['unsubscribed']
                    ];
                }
            }

            if (count($emailUsagesByUser)){
                foreach ($emailUsagesByUser as $userId => $emailUsageData){
                    $reportCreationDate = date("Y-m-d", strtotime($year."W".($week + 1)));

                    $insertSql .= "(
                        {$userId},
                        'week',
                        {$emailUsageData['unique_clicks']},
                        {$emailUsageData['clickers']},
                        {$emailUsageData['complaints']},
                        {$emailUsageData['delivered']},
                        {$emailUsageData['sent']},
                        {$emailUsageData['soft_bounces']},
                        {$emailUsageData['hard_bounces']},
                        {$emailUsageData['unique_views']},
                        {$emailUsageData['viewed']},
                        {$emailUsageData['blocked']},
                        {$emailUsageData['invalid']},
                        {$emailUsageData['unsubscribed']},
                        '{$reportCreationDate} 04:00:'
                        ),";
                }
            }
        }

        if (strlen($insertSql) > 0){
            echo "Inserting >> weekly email usage records in db for {$year}-{$month} ... \n\r";
            echo "-------------------------------- \n\r";

            $sql = "INSERT INTO email_usage (user_id,type,unique_clicks,clickers,complaints,delivered,sent,soft_bounces,hard_bounces,unique_views,viewed,blocked,invalid,unsubscribed,created_at) VALUES ";

            $sql .= rtrim($insertSql, ",");
            $pdo->query($sql, []);

            echo "Weekly email usage records in db for {$year}-{$month} were successfully created! <br>";
            echo "\n\r\n\r\n\r\n\r";
        }else{
            echo "There are no missing weekly email usage records in db for {$year}-{$month}! <br>";
            echo "\n\r\n\r\n\r\n\r";
        }
    }
