<?php
$db = new mysqli(getenv("GW_DATABASE_HOST"), getenv("GW_DATABASE_USERNAME"), getenv("GW_DATABASE_PWD"), getenv("GW_DATABASE_COUNTER"));
$db->set_charset("utf8");
$domains = explode('.', $_SERVER['HTTP_HOST']);
if (count($domains) < 3) {
    exit();
}

$subdomain = @array_shift((explode('.', $_SERVER['HTTP_HOST'])));
if (isset($_SERVER['HTTP_REFERER']) && strstr($_SERVER['HTTP_REFERER'], $_SERVER['HTTP_HOST'])) {
    $uri = $_SERVER['HTTP_REFERER'];
    
    $vc = explode('deachsword.ga', $uri, 2);
    $urldata = parse_url($uri);

    if (substr($urldata["path"], -1) == '/') {
        $urldata['path'] .= 'index.php';
    }

    $ck = $db->query("select * from `webpage` where subdomain='{$subdomain}' AND path='{$urldata["path"]}'");
    if ($ck->num_rows <= 0) {
        $ck = $db->query("INSERT INTO `webpage` (`subdomain`, `path`) VALUES('{$subdomain}', '{$urldata["path"]}')");
        $ck = $db->query("select * from `webpage` where subdomain='{$subdomain}' AND path='{$urldata["path"]}'");
    }
    $cks = $ck->fetch_assoc();

    $VCDATA = file_get_contents("./ViewCount.json");
    $vcD = json_decode($VCDATA, true);
    $url = $vc[1];
    if (!isset($_GET['blog'])) {
        $url = preg_replace('/\?.*/', '', $vc[1]);
    } else {
        $url = '/blog/v.php?pn=' . $_GET['blog'];
    }
    if ($url != '') {
        $ck = str_replace(".", "_", $url);
        $ck = strtolower($ck);
        if (isset($_GET['blog'])) {
            $ck = 'blogPostId' . $_GET['blog'];
        }
        if (!isset($_COOKIE[$ck])) {
            $cks["viewcount"] += 1;
            $db->query("UPDATE `webpage` SET viewcount='{$cks['viewcount']}', lastupdate='" . date('Y/m/d H:i:s') . "' where subdomain='{$subdomain}' AND path='{$urldata["path"]}'") or error_log('[checkTokenIsValid]' . $db->error);
            setcookie($ck, 1, time() + 3600);
            //echo "document.write('".$test."')";
        }
        $ViewCount = $cks["viewcount"];
    }

    echo "document.write('" . $ViewCount . "');";
    $ctx = stream_context_create(array('http' => array(
        'timeout' => 1,
        'header' => 'Connection: close\r\n',
    ),
    ));
    @file_get_contents("https://www.deachsword.ga/web/counterV2.php?rurl=" . urlencode($_SERVER['HTTP_REFERER']), false, $ctx);
} elseif (isset($_GET['popular'])) {
    $popular_url = strtolower($_GET['popular']);
    $count = isset($_GET['count']) ? (int) $_GET['count'] : 10;
    $popular_urls = [];
    $ck = $db->query("select * from `webpage`");
    $vcD = $ck->fetch_all(MYSQLI_ASSOC);
    file_put_contents('./vcdata.json', json_encode($vcD));
    foreach ($vcD as $v) {
        $TryStrpos = strpos($v['path'], $popular_url);
        if (is_numeric($TryStrpos) && $popular_url != $v['path'] && $v['path'][-1] != '/') {
            //echo $k.' => '.$TryStrpos.'<br>';
            $_data = [
                'title' => "https://deachsword.ga" . $v['path'],
                'url' => "https://{$v['subdomain']}.{$domains[1]}.{$domains[2]}{$v['path']}",
                'path' => "{$v['path']}",
                'view' => $v['viewcount'],
            ];
            if (count($popular_urls) == 0) {
                $popular_urls[] = $_data;
            } else {
                $upR = -1;
                foreach ($popular_urls as $kk => $vv) {
                    if ($_data['view'] > $vv['view'] && ($upR == -1 || $upR > $kk)) {
                        $upR = $kk;
                    }
                }
                if ($upR != -1) {
                    array_splice($popular_urls, $upR, 0, [$_data]);
                } elseif (count($popular_urls) < $count) {
                    array_push($popular_urls, $_data);
                }
            }
        }
    }
    if (count($popular_urls) > $count) {
        $popular_urls = array_slice($popular_urls, 0, $count);
    }
    $ctx = stream_context_create(array('http' => array(
        'timeout' => 5,
        'header' => 'Connection: close\r\n',
    ),
    ));
    foreach ($popular_urls as $k => &$v) {
        $a = microtime(true);
        if (file_exists($_SERVER['DOCUMENT_ROOT'] . $v['path'])) {
            $htmlD = @file_get_contents($_SERVER['DOCUMENT_ROOT'] . $v['path']);
        } else {
            $htmlD = @file_get_contents($v['url'], false, $ctx);
        }
        $b = microtime(true);
        $speed = $b - $a;
        preg_match("/<title>(.*)<\/title>/si", $htmlD, $match);
        $title = isset($match[1]) && !empty($match[1]) ? $match[1] : "https://deachsword.ga" . $v['url'];
        preg_match("/<\?php echo [$](.*?);[ ]?\?>/si", $title, $ckPhpT);
        if (isset($ckPhpT[1])) {
            $matchT = [];
            $title = 'GET';
            preg_match("/$ckPhpT[1] = ['\"](.*?)['\"];/si", $htmlD, $matchT);
            $title = isset($matchT[1]) ? $matchT[1] : "https://deachsword.ga" . $v['url'];
        }
        //$v["title"] = $title.'('.$speed.')';
        $v["title"] = $title;
    }
    echo json_encode($popular_urls);
} else {
    echo "NOT FOUND";
}
