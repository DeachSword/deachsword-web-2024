<?php
ini_set("max_execution_time", "180");

$db = new mysqli(getenv("GW_DATABASE_HOST"), getenv("GW_DATABASE_USERNAME"), getenv("GW_DATABASE_PWD"), getenv("GW_DATABASE_COUNTER"));
$db->set_charset("utf8");

if (isset($_GET['rurl'])) {
    $uri = $_GET['rurl'];
    $a = parse_url($uri);
    if (strstr($a["host"], 'deachsword')) {
        $data = json_decode(file_get_contents('ViewCount2'), true);

        $sip = stripos($uri, $a["host"]);
        if ($sip != false) {
            $uri = substr($uri, $sip + strlen($a["host"]));
        }

        $subdomain = @array_shift((explode('.', $_SERVER['HTTP_HOST'])));
        $ck = $db->query("select * from `webpageV2` where subdomain='{$subdomain}' AND path='{$uri}'");
        if ($ck->num_rows <= 0) {
            $ck = $db->query("INSERT INTO `webpageV2` (`subdomain`, `path`) VALUES('{$subdomain}', '{$uri}')");
            $ck = $db->query("select * from `webpageV2` where subdomain='{$subdomain}' AND path='{$uri}'");
        }
        $cks = $ck->fetch_assoc();

        $b = file_get_contents($_GET['rurl']);
        $res = preg_match("/<title>(.*)<\/title>/siU", $b, $title);
        if (!$res) {
            $title = '(???)';
        } else {
            $title = $title[1];
        }

        $miniUpdateTime = strtotime('this week Monday', time());
        $lastUpdateTime = strtotime($cks['lastupdate']);

        if ($lastUpdateTime < $miniUpdateTime) {
            $ck2 = $db->query("select * from `webpageV2`");
            $cks2 = $ck2->fetch_all(MYSQLI_ASSOC);
            foreach ($cks2 as $v) {
                $lastUpdateTime = strtotime($v['lastupdate']);

                if ($lastUpdateTime < $miniUpdateTime) {
                    $db->query("UPDATE `webpageV2` SET viewcount=0, lastupdate='" . date('Y/m/d H:i:s', $miniUpdateTime) . "' where id='{$v['id']}'") or error_log('[countV2]' . $db->error);

                }
            }
        }

        $viewcount = $cks['viewcount'] + 1;
        $viewcountreal = $cks['viewcountreal'] + 1;

        $db->query("UPDATE `webpageV2` SET viewcount='{$viewcount}', viewcountreal='{$viewcountreal}', lastupdate='" . date('Y/m/d H:i:s') . "', title='{$title}' where subdomain='{$subdomain}' AND path='{$uri}'") or error_log('[countV2]' . $db->error);
        echo "YEA!";
    }
} elseif (isset($_GET['v'])) {
    $ck = $db->query("select * from `webpageV2`");
    $data = $ck->fetch_all(MYSQLI_ASSOC);
    $hopList = [];
    $replyHTML = '暫無資料';
    $mincount = isset($_GET['count']) && is_numeric($_GET['count']) ? (int) $_GET['count'] : 15;
    $resType = isset($_GET['type']) ? $_GET['type'] : 'html';
    $dataType = isset($_GET['dt']) ? $_GET['dt'] : 'normal';
    foreach ($data as $v) {
        $url = $v['path'];
        if (strstr($url, $_GET['v'])) {
            $_data = [
                'title' => $v['title'],
                'url' => $url,
                'view' => $v['viewcount'],
            ];
            if ($dataType == 'real') {
                $_data['view'] = $v['viewcountreal'];
            }

            if (count($hopList) == 0) {
                $hopList[] = $_data;
            } else {
                $upR = -1;
                foreach ($hopList as $kk => $vv) {
                    if ($_data['view'] > $vv['view'] && ($upR == -1 || $upR > $kk)) {
                        $upR = $kk;
                    }
                }
                if ($upR != -1) {
                    array_splice($hopList, $upR, 0, [$_data]);
                } elseif (count($hopList) < $mincount) {
                    $hopList[] = $_data;
                }
            }

        }
    }
    if (count($hopList) > 0) {
        if (count($hopList) > $mincount) {
            $hopList = array_slice($hopList, 0, $mincount);
        }
        switch ($resType) {
            case 'json':
                echo json_encode($hopList);
                break;
            default:
                $replyHTML = '<ul>';
                foreach ($hopList as $hop) {
                    $replyHTML .= '<li><a href="' . $hop['url'] . '" target="_blank" title="' . $hop['title'] . '">' . $hop['title'] . '</a></li>';
                }
                $replyHTML .= '</ul>';
                echo "document.write('<h3 class=\"text_head\">相關頁面(" . count($hopList) . ")</h3><div class=\"widget nv\">" . $replyHTML . "</div>');";
                break;
        }
    }
} else {
    echo "OK";
}
